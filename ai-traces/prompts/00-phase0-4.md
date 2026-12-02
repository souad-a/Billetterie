# Prompts des phases 0 à 4

Prompts envoyés à opencode (mimo-v2.6-flash-free) pendant les phases 0 à 4.
Reconstitués à partir de l'historique Git (`git log --oneline`) et des
commits correspondants. Objectif : conserver la trace des instructions de
cadrage, pas une fidélité au mot près (les échanges réels contenaient aussi
des diagnostics et des allers-retours).

---

## Phase 0 — Initialisation (commit 658de2e)

> Tu es un agent de développement senior Symfony/PHP.
>
> Contexte : challenge PFE EMC, sujet « Billetterie d'une salle de
> spectacle ». Stack imposée : Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM
> et migrations. Front libre (Twig ok). Budget : ~10h.
>
> Objectif de cette phase :
> 1. Initialiser Symfony 7.4 dans le dossier courant.
> 2. Créer `.env.example` avec les variables nécessaires, sans aucun secret.
> 3. Créer `docs/`, `tests/`, `ai-traces/`.
> 4. Écrire un `README.md` minimal (titre, sujet, statut « en cours »).
> 5. Initialiser git sur la branche `main`, premier commit :
>    « chore: initialisation Symfony 7.4 et structure du dépôt ».
>
> Contraintes : PSR-12, aucun secret commité, pas de squash. Affiche le
> résultat de `git log --oneline` et `php bin/console --version` avant de
> terminer.

---

## Phase 1 — Entités et migrations (commits 7a392b7, 21f088c, e817195)

> Objectif : modèle de données complet et migrations.
>
> Crée 8 entités avec les champs et contraintes UNIQUE décrits :
> - `Venue` (name, address)
> - `Seat` (venue_id, row_label, number, category enum SeatCategory, active)
>   + UNIQUE (venue_id, row_label, number)
> - `Event` (title, description)
> - `Performance` (event_id, starts_at, status enum PerformanceStatus)
> - `Tariff` (name, price_cents, active)
> - `Order` (reference UNIQUE, created_at, status enum OrderStatus,
>   total_cents, channel enum OrderChannel)
> - `Ticket` (order_id, performance_id, seat_id, tariff_id,
>   unit_price_cents, status enum TicketStatus)
>   + UNIQUE (performance_id, seat_id)
> - `SeatHold` (performance_id, seat_id, expires_at)
>   + UNIQUE (performance_id, seat_id)
>
> Contraintes : enums PHP (pas de table de référence), types stricts,
> PSR-12. Génère les migrations, vérifie `doctrine:schema:validate`, commits
> séparés par lots logiques.
>
> Montre-moi la sortie de `doctrine:schema:validate` et la migration générée
> (extrait des contraintes UNIQUE).

---

## Phase 2 — Fixtures (commit 6c570de)

> Objectif : données de démonstration réalistes pour la soutenance.
>
> Crée des fixtures :
> - 1 salle « Le Grand Théâtre », 400 places (20 rangées A-T × 20),
>   catégories réparties selon `SeatCategory`.
> - 2 événements : « Concert Jazz » et « Le Misanthrope ».
> - 3 représentations au total.
> - 3 tarifs : plein 250 MAD, réduit 180 MAD, groupe 150 MAD.
> - 5 commandes de démo (dont 1 annulée, 1 remboursée), 13 billets.
> - 2 `SeatHold` sur UNE SEULE représentation P1, sur des sièges SANS
>   ticket : 1 actif (`expires_at = now + 2h`), 1 expiré
>   (`expires_at = now - 1h`).
>
> Contraintes : pas de doublon (performance_id, seat_id) dans `SeatHold`,
> pas de siège avec ticket ET hold. Affiche les counts SQL après chargement
> pour vérifier. Commit : « feat: fixtures salle 400 places, événements et
> ventes de démonstration ».

---

## Phase 3 — Back-office (commit 7967ef8)

> Objectif : back-office minimal pour Event, Performance, Tariff.
>
> Utilise EasyAdmin si déjà présent ; sinon, contrôleurs Symfony + Twig
> minimalistes. Routes : `/admin/events`, `/admin/performances`,
> `/admin/tariffs` (CRUD suffisant pour démontrer). Sécurité provisoire par
> `ADMIN_TOKEN` en query/header — **marquer « TODO sécurité » dans le
> README**, ce n'est pas la version finale. Commit : « feat: back-office
> minimal événements, représentations et tarifs ».

---

## Phase 4 — Règles métier (commit d23227c)

> Objectif : services métier et règles R1-R4.
>
> Crée `src/Service/TicketService.php` avec :
> - `holdSeat(Performance, Seat, int $ttlMinutes = 10, ?Order $order = null): SeatHold`
> - `purchase(Performance, Seat, Tariff, Order): Ticket`
> - `cancelOrder(Order): void`
> - `releaseExpiredHolds(): int`
>
> Règles :
> - R1 : `purchase` refuse si un `Ticket` actif existe sur
>   (performance, seat). Lève `SeatAlreadySoldException`.
> - R2 : `purchase` purge tout `SeatHold` expiré sur ce couple avant de
>   vendre. Un hold actif d'un *autre* client bloque l'achat (exception).
>   Un hold du même client (via `order_id`) est consommé.
> - R3 : `cancelOrder` passe `Order.status` et tous ses `Ticket.status` en
>   `cancelled`. Aucune suppression.
> - R4 : `Ticket.unit_price_cents = Tariff.price_cents` au moment exact de
>   la vente. Prix figé.
>
> `purchase` s'exécute dans une transaction Doctrine ; en cas de violation
> `UniqueConstraintViolationException`, rollback et re-levée en
> `SeatAlreadySoldException` (filet de concurrence).
>
> Ajoute `src/Command/ReleaseExpiredHoldsCommand.php`
> (`app:release-expired-holds`) qui appelle `releaseExpiredHolds()`.
>
> Commit : « feat: réservation temporaire, achat transactionnel et
> annulation ». Montre-moi le service complet et un test manuel via
> `php bin/console` ou un petit script.

---