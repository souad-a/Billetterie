# Document technique — Méthode et code

## 1. Contexte et objectif

Challenge PFE EMC : billetterie d'une salle de spectacle, en ~10h.
Stack imposée : Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM + migrations, Twig.
Objectif : **Niveau 1 complet** (modèle, migrations, fixtures, back-office) +
**Niveau 2 sur les règles principales** (R1-R4, avec tests).
Hors périmètre assumé : Google Sheets, Docker, rôles avancés, QR code, tableau de bord.

## 2. Méthode suivie

### Ordre des phases (0 à 8) et justification

| Phase | Contenu | Commit |
|---|---|---|
| 0 | Initialisation Symfony 7.4, `.env.example`, arborescence | `658de2e` |
| 1 | 8 entités + 2 migrations + contraintes UNIQUE | `7a392b7`, `21f088c`, `e817195` |
| 2 | Fixtures : salle 400 places, ventes et holds de démo | `6c570de` |
| 3 | Back-office EasyAdmin (Event, Performance, Tariff) | `7967ef8` |
| 4 | `TicketService` : hold, achat, annulation, purge | `d23227c` |
| 5 | 3 tests PHPUnit R1-R3 | `3654567` |
| 6 | `docs/MODELE.md`, `docs/DECISIONS.md`, README | `a46ab1c` |
| 7 | Note conceptuelle, traces IA | `e6da0c8` |
| 8 | Vérification installation complète depuis zéro | (arbre propre, voir §8) |

Chaque phase ne dépend que des précédentes : pas de tests sans entités, pas de
règles métier sans schéma, pas de documentation sans code. C'est l'ordre
naturel du logiciel, et il permet un commit par phase (voir §8).

### Pourquoi Niveau 1 + Niveau 2 seulement

Le budget est de **~10h**. Le Niveau 1 (modèle + migrations + fixtures +
back-office) et le Niveau 2 sur les règles principales (R1-R4) représentent la
valeur métier réelle du sujet. Les niveaux supérieurs (rôles avancés, QR code,
tableau de bord) ajoutent du volume sans ajouter de difficulté conceptuelle —
ils ont été écartés dès le cahier des charges pour ne pas grignoter le temps
des tests et de la documentation. Voir `docs/DECISIONS.md`.

### Rôle de l'IA

L'IA (opencode) a servi d'assistant de **production et de relecture**, jamais de
décideur :

- **Prompts de phase** : un par phase, conservés dans `ai-traces/prompts/`
  (phases 5 à 7 ; phases 0-4 à recopier manuellement, cf. `ai-traces/LISEZMOI.md`).
- **Diagnostic avant action** : à chaque phase, l'IA devait ouvrir les fichiers
  réels (signatures, champs, `git log`, état de PHPUnit) avant de proposer
  quoi que ce soit — ce qui a évité les suppositions (ex. : `SeatHold` a bien un
  champ `order_id`, contrairement au cahier des charges).
- **Vérifications** : exécution réelle de `php bin/phpunit` après chaque
  changement, jamais une lecture seule.
- **Corrections** : ex. déprecation Doctrine ORM sur `SchemaTool` (phase 5),
  corrigée par `use_schema_editor_api: true` en `when@test`
  (`config/packages/doctrine.yaml`) sans toucher au code de production ni au test.

Les 5 arbitrages conceptuels sont tranchés et justifiés par l'auteur dans
`docs/DECISIONS.md`, pas par l'IA. Détail des enseignements (gain de temps,
erreur de l'IA, comment repérée) : `ai-traces/LISEZMOI.md`.

### Gestion Git

- **Un commit par phase**, message au format `type: description` en français
  (`feat`, `test`, `docs`, `chore`) — 11 commits, listés en §8.
- **Pas de réécriture** : l'historique est linéaire, aucun `rebase`, aucun
  `amend` sur un commit poussé.
- **Branche** `feature/tests-regles` créée en phase 5, fusionnée dans
  l'historique de `main` par avance-fast-forward (pas de merge commit).
- **Aucun secret commité** : `.env.local` et `.env.*.local` sont gitignorés,
  `.env.example` ne contient que des placeholders (vérifié en phase 8).

## 3. Modèle de données

Diagramme ER complet, contraintes et énumérations : **[`docs/MODELE.md`](MODELE.md)**.
Résumé des 3 choix structurants :

1. **Unicité en base** — `UNIQUE (performance_id, seat_id)` sur `ticket`
   (`uniq_ticket_performance_seat`) et sur `seat_hold`
   (`uniq_seat_hold_performance_seat`), plus `uniq_seat_venue_row_number` sur
   `seat`. Les vérifications applicatives donnent un message clair ; la
   contrainte tranche la concurrence dans une transaction (migrations
   `Version20261201214448`).
2. **`SeatHold` dédié** — retenir une place n'est pas la vendre : table
   séparée avec `expires_at`, au plus un hold par couple (représentation,
   place) grâce à l'UNIQUE, `order_id` nullable pour identifier le hold de la
   même commande (migration `Version20261202184439`).
3. **Prix figé** — `Ticket.unit_price_cents` copie `Tariff.priceCents` au
   moment de `purchase()` ; `Order.total_cents` est figé de la même façon.
   Modifier un tarif après coup ne réécrit jamais l'historique.

## 4. Explication du code

### `src/Entity/` — 8 entités

| Fichier | Rôle | Contrainte notable |
|---|---|---|
| `Venue.php` | Salle (nom + adresse) | — |
| `Seat.php` | Place physique (rangée, numéro, catégorie, active) | `uniq_seat_venue_row_number` |
| `Event.php` | Spectacle (titre, description) | — |
| `Performance.php` | Représentation (date + statut `scheduled`/`cancelled`) | — |
| `Tariff.php` | Tarif (nom, `price_cents`, `active`) | — |
| `Order.php` | Commande (table `orders`, mot réservé SQL) | `reference` UNIQUE |
| `Ticket.php` | Billet vendu, prix figé | `uniq_ticket_performance_seat` |
| `SeatHold.php` | Réservation temporaire, `expires_at` | `uniq_seat_hold_performance_seat` |

Tous les statuts et catégories sont des **enums PHP** (`src/Enum/`) : pas de
table de référence, pas de valeur libre en base.

### `src/Service/TicketService.php` (315 lignes)

```php
public function holdSeat(Performance $performance, Seat $seat, int $ttlMinutes = 10, ?Order $order = null): SeatHold
public function purchase(Performance $performance, Seat $seat, Tariff $tariff, Order $order): Ticket
public function cancelOrder(Order $order): void
public function releaseExpiredHolds(): int
```

**Invariants** (docblock de la classe, lignes 20-30) : R1 unicité, R2 holds avec
expiration, R3 statuts sans suppression, R4 prix figé.

**`purchase()` — le cœur transactionnel** (lignes 106-167) :
1. purge des holds expirés pour ce couple (R2) ;
2. vérifications applicatives *avant* transaction : billet actif présent →
   `SeatAlreadySoldException` ; hold d'un *autre* client → même exception ;
3. `wrapInTransaction()` : consommation du hold de la même commande,
   création du `Ticket` avec `unit_price_cents` figé depuis le `Tariff` (R4),
   statut déduit de la commande (`paid` → `paid`, sinon `pending`) ;
4. filet : `UniqueConstraintViolationException` attrapée → re-levée en
   `SeatAlreadySoldException` (message « course »), l'UNIQUE de la base tranche
   si deux ventes simultanées passent les vérifications.

**`cancelOrder()`** (lignes 173-185) : passe `Order.status` et tous
`Ticket.status` en `cancelled`, puis `flush()`. Aucune ligne supprimée.

**`holdSeat()`** (lignes 46-98) : purge préalable des holds expirés (sinon
l'UNIQUE bloquerait), refus si billet actif ou hold d'autrui, idempotence si la
même commande re-tient déjà sa place.

### `src/Command/ReleaseExpiredHoldsCommand.php` (43 lignes)

Commande `app:release-expired-holds` : appelle `releaseExpiredHolds()` qui
supprime en DQL tous les `SeatHold` dont `expires_at <= now`, détache les
entités concernées (ORM 3 n'accepte plus `clear($entity)`), retourne le
compteur affiché. À planifier en cron — **le planificateur lui-même n'est pas
branché** (voir §7).

### `src/Exception/`

Une seule exception métier, `SeatAlreadySoldException` (14 lignes), étend
`RuntimeException` : place déjà vendue, déjà réservée par autrui, ou conflit
détecté par l'UNIQUE en base. Utilisée par `holdSeat()` et `purchase()`.

### `tests/` — `tests/Service/TicketServiceTest.php` (232 lignes, 3 tests)

Base **SQLite en mémoire** (`.env.test`), schéma régénéré dans `setUp()` par
`SchemaTool::createSchema()` à partir des métadonnées — aucune dépendance aux
fixtures, chaque test crée ses propres entités et peut tourner seul
(`--filter`). Choix détaillé : [section Tests ci-dessous](#tests).

| Test | Ce qu'il prouve |
|---|---|
| `testCannotSellSameSeatTwice` | 2e `purchase()` sur le même couple → `SeatAlreadySoldException` ; base : **1 seul** billet actif. |
| `testExpiredHoldDoesNotBlockSale` | Hold `expires_at = now - 1min` (manipulé en base, sans `sleep()`) → vente OK **et** hold supprimé. |
| `testCancelOrderChangesStatus` | Après `cancelOrder()` + `clear()` : commande et billets en `cancelled`, **count inchangé** (aucune suppression). |

## 5. Règles métier implémentées (R1-R4)

| Règle | Implémentation | Test qui la couvre |
|---|---|---|
| **R1** — une place ne se vend qu'une fois | `TicketService::purchase()` + `uniq_ticket_performance_seat` | `testCannotSellSameSeatTwice` |
| **R2** — tenue temporaire, expiration qui libère | `holdSeat()`, purge dans `purchase()`, `releaseExpiredHolds()` + `uniq_seat_hold_performance_seat` | `testExpiredHoldDoesNotBlockSale` (purge à l'achat) |
| **R3** — annuler = changer les statuts | `cancelOrder()` : `Order.status` + `Ticket.status` → `cancelled` | `testCancelOrderChangesStatus` |
| **R4** — prix figé à la vente | `purchase()` ligne 144 : `setUnitPriceCents($tariff->getPriceCents())` | **Aucun test dédié** — non couvert par la phase 5 (3 tests ciblés R1-R3) |

**Ce qui n'est pas testé** (dit explicitement) : R4 n'a pas de test unitaire ;
`holdSeat()` en lui-même n'est pas testé (seul son effet de purge l'est, via
`purchase()`) ; `releaseExpiredHolds()` n'a pas de test (la commande console
n'est pas non plus testée). Ces 3 points sont des limites assumées, §7.

## 6. Réponses aux questions à trancher

Les 5 questions (prix figé, configuration de salle, paiement non abouti,
représentation annulée, qui vend à quel tarif) sont tranchées et justifiées
dans **[`docs/DECISIONS.md`](DECISIONS.md)** — « Les 5 questions à trancher ».
Résumé : prix figé (R4) · salle unique fixe · paiement hors périmètre (statut
`pending` sans transaction réelle) · annulation par statut, jamais de
suppression · tarif choisi à la vente, non dérivé de la catégorie de place.

## 7. Limites et évolutions

### Ce qui n'est pas fait

- **Niveaux 3 à 5** : rôles avancés, QR code, tableau de bord — hors périmètre
  déclaré (README, tableau « Niveaux atteints »).
- **Google Sheets, Docker** : exclus dès le cahier des charges.
- **Front public de vente** : aucune page de choix de place / panier /
  checkout. Seul le back-office existe (`src/Controller/Admin/`).
- **Paiement réel** : `OrderStatus::Paid` existe mais rien ne le pose — pas de
  prestataire, pas de webhook.
- **Sécurité back-office** : token en clair en query/header
  (`src/EventSubscriber/AdminTokenSubscriber.php`), pas `symfony/security`.
  Marqué « TODO sécurité » dans le README.
- **Cron des holds** : la commande `app:release-expired-holds` existe, aucun
  planificateur (cron/systemd) ne l'appelle.
- **Tests manquants** : R4, `holdSeat()`, `releaseExpiredHolds()` (voir §5).

### Une semaine de plus

1. Front de vente (plan de salle, panier, checkout) + passage `pending → paid`
   simulé — c'est le vrai Niveau 2 complet.
2. Tests de concurrence réels (deux processus, même place) pour valider le
   filet UNIQUE, plus des tests de R4 et de `releaseExpiredHolds()`.
3. `symfony/security` (rôles admin/client, CSRF) remplaçant le token en clair.
4. Cron pour la purge des holds, et suppression du champ `order_id` devenue
   inutile si le modèle de hold change.
5. Passer la base de test sur MySQL `billetterie_test` pour coller
   exactement à la prod (aujourd'hui : SQLite en mémoire, cf. annexe).

## 8. Annexes

### Liste des commits (`git log --oneline`)

```
e6da0c8 docs: note conceptuelle et traces d'usage de l'IA
a46ab1c docs: modèle de données, décisions et README
3654567 test: unicité de place, expiration des holds et annulation
d23227c feat: réservation temporaire, achat transactionnel et annulation
7967ef8 feat: back-office minimal événements, représentations et tarifs
6c570de feat: fixtures salle 400 places, événements et ventes de démonstration
e817195 feat: migrations et contraintes d'unicite
8dac8c6 chore: ajout de symfony/maker-bundle pour generer les migrations
21f088c feat: entités Tariff, Order, Ticket, SeatHold
7a392b7 feat: entités Venue, Seat, Event, Performance
658de2e chore: initialisation Symfony 7.4 et structure du dépôt
```

(11 commits au moment de l'écriture, + celui de ce document.)

### Commandes de lancement

```bash
composer install
cp .env.example .env.local          # renseigner DATABASE_URL et ADMIN_TOKEN
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n          # démo, optionnel
php -S 127.0.0.1:8000 -t public                    # /admin/events?token=...
php bin/console app:release-expired-holds          # purge des holds expirés
php bin/phpunit                                    # 3 tests R1-R3
```

Vérification phase 8 : les 6 premières commandes relancées sur base vierge —
2 migrations, 400 sièges / 3 représentations / 5 commandes / 13 billets /
2 holds, suite PHPUnit verte (`OK (3 tests, 13 assertions)`), `git status`
propre, `.env.example` sans secret.

### Tests

#### Base de test : SQLite en mémoire

- **`DATABASE_URL="sqlite:///:memory:"`** dans `.env.test` — chaque boot du
  kernel crée une base neuve, chaque test démarre sur un schéma vierge.
- **Zéro dépendance aux fixtures** : schéma généré dans
  `TicketServiceTest::setUp()` par `SchemaTool::createSchema()` à partir des
  métadonnées (contraintes UNIQUE comprises).
- Chaque test crée ses propres `Venue`, `Seat`, `Event`, `Performance`,
  `Tariff`, `Order` : exécution isolée possible (`--filter`).
- Alternatives écartées : MySQL `billetterie_test` (création + migrations à
  chaque exécution, dépendance au serveur local), fixtures (réservées à la
  soutenance).

`config/packages/doctrine.yaml` active `use_schema_editor_api: true` en
`when@test` : sans cela, `SchemaTool` déclenche une déprecation Doctrine ORM
qui fait échouer la suite (`failOnDeprecation="true"` dans
`phpunit.dist.xml`).

#### Exécution

```bash
php bin/phpunit                                        # suite complète
php bin/phpunit tests/Service/TicketServiceTest.php    # fichier ciblé
php bin/phpunit tests/Service/TicketServiceTest.php --filter testCancelOrderChangesStatus
```

PHPUnit **13.4**, avec `symfony/phpunit-bridge` et `symfony/test-pack` en
`require-dev`. Configuration : `phpunit.dist.xml` (bootstrap
`tests/bootstrap.php`, `APP_ENV=test` forcé).
