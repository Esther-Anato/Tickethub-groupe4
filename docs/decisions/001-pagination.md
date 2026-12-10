# 001 : Stratégie de pagination

## Contexte
Mesures sur la table `tickets`, base `full` (environ 500 000 billets), 15 éléments par page,
tri par `id`. Temps des requêtes mesuré avec Tinker (médiane de 5 exécutions).

## Mesures

| Stratégie        | Page 1  | Page 20 000 |
|------------------|---------|-------------|
| `paginate()`       | ____ ms | ____ ms     |
| `cursorPaginate()` | ____ ms | ____ ms     |

## Décision

**Catalogue public : `paginate()`.** Le volume d'événements à venir reste limité, et
l'application peut afficher le nombre total de pages et sauter à une page précise.

**Export de billets : `cursorPaginate()`.** Il faut parcourir toute la table. Le curseur
reprend après le dernier `id` lu au lieu de sauter des lignes avec `OFFSET`, et les
insertions pendant l'export ne décalent pas les pages.

## Conséquences
- `paginate()` exécute un `COUNT(*)` à chaque page et ralentit sur les pages lointaines.
- `cursorPaginate()` ne donne ni total ni accès direct à une page, et exige un tri
  sur une colonne unique (ou une combinaison unique).
