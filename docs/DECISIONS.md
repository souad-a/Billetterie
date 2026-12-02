# Journal de décisions — Billetterie PFE EMC

## Phase 0 — Initialisation (01/12/2026)

Symfony 7.4, structure `docs/`, `tests/`, `ai-traces/`, `.env.example` sans
secret. Premier commit `658de2e`.

## Phase 1 — Modèle de données (01/12/2026)

8 entités (Venue, Seat, Event, Performance, Tariff, Order, Ticket, SeatHold),
2 migrations, contraintes UNIQUE posées en base. Choix : enums PHP pour tous
les statuts/catégories plutôt que des tables de référence.

## Phase 2 — Fixtures (01/12/2026)

Salle de 400 places (20 rangées A-T × 20), 2 événements, 3 représentations,
3 tarifs, 5 commandes de démo (dont 1 annulée, 1 remboursée), 13 billets,
2 holds (1 actif, 1 expiré). Fixtures = soutenance, pas tests.

## Phase 3 — Back-office (01/12/2026)

EasyAdmin minimal : événements, représentations, tarifs. Accès par token
`ADMIN_TOKEN` (sécurité de sprint, voir README).

## Phase 4 — Règles métier (02/12/2026)

`TicketService` : `holdSeat`, `purchase`, `cancelOrder`, `releaseExpiredHolds`,
exception `SeatAlreadySoldException`, commande `app:release-expired-holds`.

## Phase 5 — Tests (02/12/2026)

3 tests PHPUnit sur SQLite en mémoire (`tests/Service/TicketServiceTest.php`),
indépendants, sans fixtures : R1 unicité, R2 purge des holds expirés,
R3 annulation sans suppression. Suite verte (3 tests, 13 assertions).

## Phase 6 — Documentation (02/12/2026)

`docs/MODELE.md`, `docs/DECISIONS.md`, README mis à jour.

---

# Les 5 questions à trancher

## 1. Prix figé ou prix dynamique ? → **PRIX FIGÉ (R4)**

`Ticket.unit_price_cents` reçoit `Tariff.priceCents` au moment exact de
`purchase()`. Justification : un billet vendu ne doit pas changer de valeur si
l'administrateur modifie un tarif ensuite (revente, remboursement, comptabilité).
`Order.total_cents` est figé de la même façon. Le lien `ticket.tariff_id` reste
pour l'affichage du *nom* du tarif, pas du prix.

## 2. Une configuration de salle différente ? → **NON, salle unique fixe**

Le sprint modélise **une** salle (« Le Grand Théâtre », 400 places) : `Venue` est
simple (nom + adresse), `Seat` porte rangée/numéro/catégorie. Pas de plan
dynamique, pas de salles multiples, pas de zones tarifaires par salle.
Justification : le budget (~10h) et le niveau visé ; `Venue` est déjà en
ManyToOne pour rester extensible sans refonte.

## 3. Paiement non abouti ? → **STATUT `pending`, PAS de paiement réel**

Aucun prestataire de paiement (hors périmètre). Une commande créée est
`pending` ; `purchase()` écrit le billet en `pending` tant que la commande
n'est pas `paid`. Seul le canal (`online` / `box_office`) est modélisé.
Justification : le niveau 2 porte sur les **règles de vente** (unicité, tenue,
annulation), pas sur l'intégration bancaire. Le passage `pending → paid` est
prévu par le modèle (`OrderStatus`) mais non branché à une vraie transaction.

## 4. Représentation annulée ? → **STATUT `cancelled`, AUCUNE SUPPRESSION**

`Performance.status = cancelled` (`PerformanceStatus`). On ne supprime jamais
une représentation : les billets vendus restent, l'historique est conservé,
l'annulation est un fait métier daté (`starts_at` inchangé). Justification :
cohérent avec R3 (pas de suppression) et avec la réalité d'une salle qui
annule une date — les billets émis doivent rester traçables.

## 5. Qui vend à quel tarif ? → **TARIF CHOISI À LA VENTE, NON DÉRIVÉ DE LA PLACE**

Le tarif est un **paramètre de vente** (`Tariff` indépendant de `Seat`) :
`purchase(Performance, Seat, Tariff, Order)` prend le tarif en argument. La
catégorie de place (`SeatCategory`) **ne détermine pas** le prix ; c'est
l'opérateur/le client qui applique le bon tarif (plein, réduit, groupe).
Justification : le même siège peut être vendu plein tarif ou tarif groupe
selon l'acheteur — lier prix et catégorie rendrait les tarifs réduits/groupe
impossibles. Les 3 tarifs de démo (250 / 180 / 150 MAD) illustrent le cas.

---

## Écarts documentés avec le cahier des charges

- `SeatCategory` contient 5 cas (`orchestra`, `balcony`, `box`, `stalls`,
  `gallery`) ; les fixtures n'utilisent que orchestra/balcony/gallery.
- `SeatHold` possède un champ `order_id` nullable (migration
  `Version20261202184439`), nécessaire au « hold de la même commande ».
- `purchase()` ne supprime un hold existant que s'il appartient à la même
  commande ; un hold d'un *autre* client lève `SeatAlreadySoldException`.
