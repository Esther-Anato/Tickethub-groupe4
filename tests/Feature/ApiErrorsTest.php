<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    // Routes temporaires, qui n'existent que pendant les tests
    Route::middleware('api')->prefix('api/test')->group(function () {
        Route::get('ok', fn () => ['ok' => true]);
        Route::post('validation', fn (Request $request) => $request->validate(['name' => 'required']));
        Route::get('crash', fn () => throw new RuntimeException('secret interne'));
    });
});

it('renvoie une 404 au format du contrat', function () {
    get('/api/v1/route-inconnue')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail'])
        ->assertJsonPath('status', 404);
});

it('renvoie une 405 au format du contrat', function () {
    post('/api/test/ok')
        ->assertMethodNotAllowed()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 405);
});

it('détaille les champs fautifs dans une 422', function () {
    post('/api/test/validation')
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonStructure(['errors' => ['name']]);
});

it('ne divulgue rien dans une 500 quand le debug est désactivé', function () {
    config(['app.debug' => false]);

    get('/api/test/crash')
        ->assertInternalServerError()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 500)
        ->assertJsonMissingPath('trace')
        ->assertDontSee('secret interne');
});
