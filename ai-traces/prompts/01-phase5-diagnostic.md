# Prompt — Phase 5 : diagnostic puis tests automatisés

Prompt réel soumis à l'IA (copié manuellement). Deux parties : diagnostic
obligatoire, puis GO pour l'écriture des tests.

---

Tu reprends un projet en cours. Lis d'abord les faits ci-dessous, puis
inspecte le code réel du dépôt AVANT de proposer quoi que ce soit.
Ne suppose rien : ouvre les fichiers, vérifie les noms, les types,
les signatures, les migrations et l'état de git.

CONTEXTE PROJET
- Challenge PFE EMC. Sujet : "Billetterie d'une salle de spectacle".
- Stack imposée : Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM + migrations. Twig pour le front.
- Budget temps : ~10h au total, deadline très proche. Objectif : Niveau 1 complet + Niveau 2 sur les règles principales + tests + docs + Git propre + note conceptuelle + traces IA.
- HORS PÉRIMÈTRE (ne pas proposer) : Google Sheets, Docker, rôles avancés, QR code, tableau de bord.

ÉTAT ACTUEL (phases 0 à 4 terminées, phase 5 = tests en cours)
- Phase 0 : Symfony 7.4 initialisé, .env.example, docs/, tests/, ai-traces/, premier commit fait.
- Phase 1 : entités créées + migrations + contraintes UNIQUE : Venue, Seat, Event, Performance, Tariff, Order, Ticket, SeatHold.
- Phase 2 : fixtures (salle 400 places, événements, représentations, tarifs, commandes de démo, holds de démo).
- Phase 3 : back-office minimal (Event, Performance, Tariff).
- Phase 4 : src/Service/TicketService.php avec holdSeat, purchase, cancelOrder, releaseExpiredHolds + exception métier + commande app:release-expired-holds.

DÉCISIONS DÉJÀ ARBITRÉES (ne pas les remettre en cause)
1. SeatCategory est un enum PHP avec les cas Box et Stalls... PAS de orchestre/balcon/poulailler. Ne pas renommer.
2. SeatHold n'a PAS de champ order_id...
3. purchase(...) : a) vérifier qu'aucun Ticket actif n'existe ; b) SUPPRIMER tout SeatHold existant... ; c) insérer le Ticket avec unit_price_cents figé ; d) transaction + rollback.
4. cancelOrder passe Order.status = cancelled et Ticket.status = cancelled. Aucune suppression.
5. Fixtures de démo : 2 holds actifs et 1 hold expiré...

CE QUE JE VEUX MAINTENANT
Phase 5 : tests automatisés (3 tests ciblés sur les règles R1-R3).

AVANT DE CODER, FAIS CE DIAGNOSTIC ET AFFICHE-LE
1. Liste les fichiers présents dans src/Entity/, src/Service/, src/Command/, src/Exception/, tests/, migrations/.
2. Affiche la signature exacte des méthodes publiques de TicketService.
3. Affiche les noms et types des champs de SeatHold, Ticket, Order, Tariff.
4. Affiche le résultat de `git log --oneline` (les 15 derniers).
5. Affiche le résultat de `php bin/phpunit` (ou dis-moi s'il n'est pas encore configuré).
6. Indique si phpunit-bridge / symfony/test-pack est déjà installé.

Ne propose AUCUN changement avant d'avoir affiché ce diagnostic.
Ensuite, tu me proposeras un plan de phase 5 en 5 lignes max, et tu attendras mon GO.

Phase 5 — GO. Objectif : 3 tests automatisés ciblant les règles.
... (instructions détaillées : création de tests/Service/TicketServiceTest.php,
testCannotSellSameSeatTwice, testExpiredHoldDoesNotBlockSale,
testCancelOrderChangesStatus, base de test dédiée ou SQLite, KernelTestCase,
pas de sleep(), pas de fixtures, exécution php bin/phpunit, commit
"test: unicité de place, expiration des holds et annulation",
section Tests dans docs/TECHNIQUE.md. Si un test échoue à cause du code de
production, NE MODIFIE PAS le test pour le faire passer.)

On enchaîne sur la phase 5 (branche feature/tests-regles : tests automatisés
PHPUnit de R1, R2, R3 sur billetterie_test)
