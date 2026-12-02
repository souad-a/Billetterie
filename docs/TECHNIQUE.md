# Technique

## Tests

### Base de test : SQLite en mémoire

Choix retenu pour la phase 5 (tests des règles R1-R3) :

- **`DATABASE_URL="sqlite:///:memory:"`** défini dans `.env.test` — chaque boot du
  kernel crée une base neuve, donc chaque test démarre sur un schéma vierge.
- **Zéro dépendance aux fixtures de démonstration** : le schéma est généré dans
  `TicketServiceTest::setUp()` avec `Doctrine\ORM\Tools\SchemaTool::createSchema()`
  à partir des métadonnées Doctrine (contraintes `UNIQUE` comprises).
- Chaque test crée ses propres `Venue`, `Seat`, `Event`, `Performance`,
  `Tariff` et `Order` via des méthodes privées du test : il peut s'exécuter seul
  (`--filter`), sans ordre de dépendance.
- Alternatives écartées : base MySQL `billetterie_test` (nécessite création +
  migrations à chaque CI, plus lent, dépendance au serveur local), fixtures
  (réservées à la soutenance, non déterministes pour les assertions).

`config/packages/doctrine.yaml` active `use_schema_editor_api: true` en env
`test` : sans cela, `SchemaTool` déclenche une déprecation Doctrine ORM qui fait
échouer la suite (`failOnDeprecation="true"` dans `phpunit.dist.xml`).

### Ce que prouve chaque test

Fichier : `tests/Service/TicketServiceTest.php`

| Test | Règle | Ce qu'il prouve |
|---|---|---|
| `testCannotSellSameSeatTwice` | **R1** | Un 2e `purchase()` sur le même couple `(performance, seat)` lève `SeatAlreadySoldException`, et la base ne contient **qu'un seul** billet actif (statut `pending`) pour ce couple. |
| `testExpiredHoldDoesNotBlockSale` | **R2** | Un `SeatHold` dont `expires_at` est passé (manipulé directement en base, sans `sleep()`) ne bloque **pas** la vente : le billet est créé **et** le hold expiré est supprimé par l'achat. |
| `testCancelOrderChangesStatus` | **R3** | `cancelOrder()` passe la commande **et** ses billets en `cancelled` (relecture en base après `clear()`), et le nombre de lignes de billets est **inchangé** : aucune suppression. |

### Exécution

```bash
# suite complète
php bin/phpunit

# fichier ciblé
php bin/phpunit tests/Service/TicketServiceTest.php

# test isolé
php bin/phpunit tests/Service/TicketServiceTest.php --filter testCancelOrderChangesStatus
```

PHPUnit **13.4** (`phpunit/phpunit`), avec `symfony/phpunit-bridge` et
`symfony/test-pack` installés en `require-dev`. Configuration :
`phpunit.dist.xml` (bootstrap `tests/bootstrap.php`, `APP_ENV=test` forcé).
