# Billetterie — salle de spectacle

## Sujet

Projet PFE EMC : billetterie d’une salle de spectacle (Symfony 7.4, MySQL 8, Doctrine ORM).

## Statut

**En cours** — phases 0 à 3 terminées (initialisation, modèle de données, fixtures, back-office).

## Back-office

Routes : `/admin/events`, `/admin/performances`, `/admin/tariffs` (+ dashboard `/admin`).

Accès protégé par le token `ADMIN_TOKEN` (dans `.env.local`, jamais commité) :

```bash
# ouvrir dans le navigateur (le token reste mémorisé en session)
open "http://127.0.0.1:8000/admin/events?token=VOTRE_TOKEN"
# ou via en-tête HTTP
curl -H "X-Admin-Token: VOTRE_TOKEN" http://127.0.0.1:8000/admin/events
```

Sans token valide → **403**. Sans `ADMIN_TOKEN` configuré → 403 aussi (sûr par défaut).

> **TODO sécurité** : protection grossière de sprint (token en clair en query/header).
> Avant mise en production : brancher `symfony/security` avec authentification réelle
> (identifiants, rôles, HTTPS, CSRF sur les formulaires). Voir
> `src/EventSubscriber/AdminTokenSubscriber.php`.
