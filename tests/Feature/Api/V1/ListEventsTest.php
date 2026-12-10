<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

it('liste uniquement les événements publiés et à venir', function () {
    Event::factory()->published()->upcoming()->count(3)->create();
    Event::factory()->draft()->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('respecte la structure du contrat', function () {
    Event::factory()->published()->upcoming()->count(2)->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'category', 'starts_at', 'venue' => ['id', 'name', 'city']]],
            'links',
            'meta',
        ]);
});

it('trie les événements par date de début croissante', function () {
    Event::factory()->published()->upcoming()->count(5)->create();

    $dates = collect(getJson('/api/v1/events')->json('data'))->pluck('starts_at');

    expect($dates->all())->toBe($dates->sort()->values()->all());
});

it('pagine par 15 par défaut', function () {
    Event::factory()->published()->upcoming()->count(20)->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.per_page', 15);
});

it('accepte per_page entre 1 et 100', function () {
    Event::factory()->published()->upcoming()->count(5)->create();

    getJson('/api/v1/events?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('refuse un per_page invalide avec une 422', function (string $value) {
    getJson("/api/v1/events?per_page={$value}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('per_page');
})->with(['0', '101', 'abc']);

it('a un nombre de requêtes SQL indépendant du nombre d\'événements', function () {
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        getJson('/api/v1/events?per_page=100')->assertOk();

        return count(DB::getQueryLog());
    };

    Event::factory()->published()->upcoming()->count(3)->create();
    $withThree = $countQueries();

    Event::factory()->published()->upcoming()->count(30)->create();
    $withThirtyThree = $countQueries();

    expect($withThirtyThree)->toBe($withThree);
});
