# Note conceptuelle — Billetterie d'une salle de spectacle

## Pourquoi ce sujet

Une salle de spectacle a un besoin concret : revendre des places sans jamais en
vendre deux à la même personne pour la même date. Le sujet concentre les
problèmes classiques du commerce en ligne — unicité du stock, réservation
temporaire, annulation, prix qui évolue — sur un périmètre suffisamment
restreint pour être mené en ~10h et suffisamment réaliste pour se défendre
devant un jury.

## Découpage du besoin

Le besoin est découpé en 4 règles métier testables, pas en couches
techniques :

- **R1** — une place ne se vend qu'une fois par représentation ;
- **R2** — une place choisie est tenue temporairement (hold avec expiration) ;
- **R3** — annuler une commande change les statuts, jamais de suppression ;
- **R4** — le prix est figé dans le billet au moment de la vente.

Chaque règle a : une contrainte en base ou en code (`src/Service/TicketService.php`),
un cas de test (`tests/Service/TicketServiceTest.php`) et une section dans
`docs/DECISIONS.md`.

## Choix de conception

Trois choix structurent le modèle (détail : `docs/MODELE.md`) :

1. **Unicité en base** — `UNIQUE (performance_id, seat_id)` sur `ticket` et sur
   `seat_hold`. Les vérifications applicatives donnent un message clair, la
   contrainte tranche la concurrence dans une transaction.
2. **`SeatHold` avec expiration** — une table dédiée plutôt qu'un champ sur le
   billet : retenir une place n'est pas la vendre. Au plus un hold par couple
   (représentation, place).
3. **Prix figé** — `Ticket.unit_price_cents` copie `Tariff.priceCents` à la
   vente ; modifier un tarif ne réécrit pas l'historique.

Les statuts (`OrderStatus`, `TicketStatus`, `PerformanceStatus`) rendent tout
remplacement d'entité inutile : on change un champ, on ne supprime rien.

## Ordre d'avancement

Phases 0 → 8, dans l'ordre naturel du logiciel : initialisation, modèle,
migrations, fixtures, back-office, règles métier, tests, documentation,
vérification. Justification : chaque phase ne dépend que des précédentes
(les tests auraient été inutiles sans entités, les fixtures sans schéma).
Les commits correspondent aux phases (`git log --oneline`, annexe de
`docs/TECHNIQUE.md`).

## Place de l'IA

L'IA a été utilisée en **assistant de production et de relecture** : génération
d'entités et de migrations, rédaction des tests, diagnostic avant chaque phase
(l'inspecter le dépôt réel avant de proposer), corrections de déprecations
Doctrine. Elle n'a jamais écrit de décision : les 5 arbitrages sont tranchés et
justifiés dans `docs/DECISIONS.md`. Prompts et enseignements : `ai-traces/`.

## Avec une semaine de plus

Front public de vente (choix de place sur plan, panier, checkout), passage
réel `pending → paid` avec un prestataire de paiement simulé, sécurité
`symfony/security` remplacant le token en clair, purge cron des holds, et des
tests de concurrence (deux ventes simultanées sur la même place).
