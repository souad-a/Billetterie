# Billetterie — salle de spectacle

## Sujet

Challenge PFE EMC — « Billetterie d'une salle de spectacle ».
Stack : **Symfony 7.4 · PHP 8.2+ · MySQL 8 · Doctrine ORM + migrations · Twig**.

Règles métier couvertes :

- **R1** — une place ne se vend qu'une fois par représentation (UNIQUE + transaction).
- **R2** — une place choisie est tenue temporairement (`SeatHold.expires_at`).
- **R3** — annuler une commande change les statuts, jamais de suppression.
- **R4** — le prix est figé dans le billet au moment de la vente.

## Niveaux atteints

| Niveau | Statut |
|---|---|
| **Niveau 1** — modèle, migrations, fixtures, règles de base | ✅ complet |
| **Niveau 2 — règles principales** (R1 unicité, R2 holds, R3 annulation, R4 prix figé) | ✅ complet, avec tests |
| Rôles avancés / QR code / tableau de bord / Google Sheets / Docker | ❌ hors périmètre |

## Ce qui marche

- Modèle de données 8 entités + contraintes UNIQUE (2 migrations).
- `TicketService` : `holdSeat`, `purchase`, `cancelOrder`, `releaseExpiredHolds`,
  exception `SeatAlreadySoldException`.
- Commande cron : `php bin/console app:release-expired-holds`.
- Back-office EasyAdmin : `/admin/events`, `/admin/performances`, `/admin/tariffs`
  (protégé par `ADMIN_TOKEN`).
- Fixtures de démonstration : salle 400 places, 3 représentations, 5 commandes,
  13 billets, 2 holds (1 actif, 1 expiré).
- **3 tests automatisés** R1/R2/R3 — `php bin/phpunit` → verts.

## Ce qui reste

- Front public de vente (choix de place, panier, checkout) — non requis au niveau 1.
- Passage réel `pending → paid` (paiement hors périmètre).
- Sécurité back-office réelle (`symfony/security` au lieu du token en clair).
- Purge automatique des holds par cron (la commande existe, le planificateur non).

Voir `docs/MODELE.md`, `docs/DECISIONS.md`, `docs/TECHNIQUE.md`.

## Comment lancer

```bash
# 1. Dépendances
composer install

# 2. Configuration (aucun secret commité)
cp .env.example .env.local
#   → renseigner DATABASE_URL (MySQL 8) et ADMIN_TOKEN

# 3. Base de données
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n

# 4. Données de démonstration (optionnel, pour la soutenance)
php bin/console doctrine:fixtures:load -n

# 5. Serveur
php -S 127.0.0.1:8000 -t public
# back-office : http://127.0.0.1:8000/admin/events?token=VOTRE_TOKEN

# 6. Tests (SQLite en mémoire, aucune dépendance à la base dev)
php bin/phpunit
```

### Commandes utiles

```bash
php bin/console app:release-expired-holds                  # libère les holds expirés (R2)
php bin/phpunit tests/Service/TicketServiceTest.php        # tests R1-R3
```

> **TODO sécurité** : protection par token en clair (query/header), sprint only.
> Avant mise en production : `symfony/security` (identifiants, rôles, HTTPS, CSRF).
> Voir `src/EventSubscriber/AdminTokenSubscriber.php`.
