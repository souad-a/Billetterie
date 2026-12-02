# Modèle de données — Billetterie

## Diagramme entité-relation

```mermaid
erDiagram
    Venue ||--o{ Seat : "contient"
    Event ||--o{ Performance : "programme"
    Performance ||--o{ Ticket : "concerne"
    Performance ||--o{ SeatHold : "retient"
    Seat ||--o{ Ticket : "occupe"
    Seat ||--o{ SeatHold : "retient"
    Order ||--o{ Ticket : "possède"
    Order ||--o{ SeatHold : "peut être propriétaire"
    Tariff ||--o{ Ticket : "tarif appliqué"

    Venue {
        int id PK
        string name
        string address
    }
    Seat {
        int id PK
        int venue_id FK
        string row_label
        int number
        string category "enum SeatCategory"
        bool active
    }
    Event {
        int id PK
        string title
        text description "nullable"
    }
    Performance {
        int id PK
        int event_id FK
        datetime starts_at
        string status "enum PerformanceStatus"
    }
    Tariff {
        int id PK
        string name
        int price_cents
        bool active
    }
    Order {
        int id PK
        string reference "UNIQUE"
        datetime created_at
        string status "enum OrderStatus"
        int total_cents
        string channel "enum OrderChannel"
    }
    Ticket {
        int id PK
        int order_id FK
        int performance_id FK
        int seat_id FK
        int tariff_id FK
        int unit_price_cents
        string status "enum TicketStatus"
    }
    SeatHold {
        int id PK
        int performance_id FK
        int seat_id FK
        datetime expires_at
        int order_id FK "nullable"
    }
```

## Contraintes d'unicité (R1)

| Contrainte | Colonnes | Empêche |
|---|---|---|
| `uniq_seat_venue_row_number` | `venue_id, row_label, number` | deux places au même numéro de rangée dans une salle |
| `uniq_ticket_performance_seat` | `performance_id, seat_id` | **vendre deux fois la même place pour une représentation** |
| `uniq_seat_hold_performance_seat` | `performance_id, seat_id` | **tenir la même place par deux clients en même temps** |
| `UNIQ_..._reference` | `reference` | deux commandes portant la même référence |

L'unicité billet est le **filet de base** contre la concurrence : les vérifications
applicatives de `TicketService::purchase()` donnent un message clair, la
contrainte UNIQUE tranche si deux ventes arrivent simultanément (transaction +
rollback).

## Prix figé (R4)

`Tariff.price_cents` est le **prix courant** d'un tarif, modifiable à tout moment
depuis le back-office. `Ticket.unit_price_cents` est une **copie figée au moment
de la vente** : modifier un tarif après coup ne réécrit pas l'historique des
billets vendus. Le total de commande `Order.total_cents` est figé de la même
façon.

## Statuts (jamais de suppression)

| Entité | Enum | Cas |
|---|---|---|
| `Order.status` | `OrderStatus` | `pending`, `paid`, `cancelled`, `refunded` |
| `Ticket.status` | `TicketStatus` | `pending`, `paid`, `cancelled`, `refunded` |
| `Performance.status` | `PerformanceStatus` | `scheduled`, `cancelled` |

R3 : annuler = **changer le statut**, jamais `DELETE`. L'historique comptable et
les traces de vente sont conservés. Un billet « actif » = `pending` ou `paid` ;
`cancelled`/`refunded` ne bloquent plus la place côté applicatif (l'UNIQUE, lui,
reste en place — voir `docs/DECISIONS.md`).

## Réservations temporaires (SeatHold, R2)

Un `SeatHold` = « un client est en train de choisir cette place ».

- `expires_at` : fin de validité. Un hold **expiré ne bloque plus** :
  `TicketService::purchase()` le purge avant de vendre, et la commande
  `app:release-expired-holds` (cron) supprime tous les holds expirés.
- `order_id` **nullable** : permet d'identifier « le hold de la même commande »
  lors de l'achat (le hold est alors consommé, pas laissé orphelin). `null` =
  hold anonyme.
- Au plus **un hold par (représentation, place)** grâce à l'UNIQUE.

## Énumérations

- `SeatCategory` : `orchestra`, `balcony`, `box`, `stalls`, `gallery`
  (identifiants anglais, libellés français via `label()`).
- `OrderChannel` : `online`, `box_office`.
