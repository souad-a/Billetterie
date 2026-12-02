# Traces d'usage de l'IA

Archive des interactions avec l'IA (opencode, modèle `opencode/mimo-v2.6-flash-free`)
durant le challenge PFE « Billetterie d'une salle de spectacle ».

## Outils utilisés

| Outil | Rôle |
|---|---|
| **opencode** (CLI) | assistant principal : lecture du dépôt, génération de code, tests, commits |
| **Lecture de fichiers / recherche** | diagnostic obligatoire avant chaque phase (entités, signatures, `git log`) |
| **Terminal** | exécution de `composer`, `bin/console`, `php bin/phpunit`, `git` |
| **PHPUnit 13.4** | vérification automatique des règles R1-R3 |

Modèle : `opencode/mimo-v2.6-flash-free`. Aucun autre outil (pas de Docker,
pas de service externe).

## Contenu de l'archive

```
ai-traces/
├── LISEZMOI.md          # ce fichier
└── prompts/
    ├── 01-phase5-diagnostic.md   # prompt de diagnostic + GO phase 5 (tests)
    ├── 02-phase6-docs.md         # prompt phase 6 (modèle, décisions, README)
    └── 03-phase7-8-note.md       # prompt phases 7-8 (note, vérif, TECHNIQUE)
```

Les prompts des **phases 0 à 4** (initialisation, entités, fixtures,
back-office, TicketService) ont été produits hors de cette archive — à recopier
manuellement dans `prompts/` si le jury les demande (voir ci-dessous).

## 3 enseignements

### 1. Gain de temps

Le plus gros gain vient du **diagnostic imposé avant chaque phase** : demander
à l'IA d'ouvrir les fichiers réels (signatures, champs, `git log`, état de
PHPUnit) avant de proposer quoi que ce soit a éliminé les propositions fondées
sur des suppositions. Exemple concret : la phase 5 a révélé que
`phpunit/dist.xml` existait déjà et que `SeatHold` avait un champ `order_id`
absent du cahier des charges — sans ce diagnostic, l'IA aurait réécrit un modèle
déjà en place. Résultat : les phases 5 à 8 ont tenu en quelques minutes chacune.

### 2. Erreur de l'IA

En phase 5, l'IA a proposé d'installer `symfony/test-pack` ; le paquet a bien
été installé puis **désinstallé automatiquement par Flex** (unpacking), si bien
que `composer.json` est resté inchangé — l'IA a ensuite installé
`symfony/phpunit-bridge` séparément. Autre erreur : la recette a ajouté une
extension PHPUnit qui a fait échouer la suite (`failOnDeprecation`) à cause
d'une déprecation Doctrine ORM sur `SchemaTool`.

### 3. Comment l'erreur a été repérée

Toujours par **exécution réelle, jamais par lecture seule** : `php bin/phpunit`
retournait `exit=1` avec « OK, but there were issues! » alors que les 3 tests
passaient. La sortie complète a été lue, la déprecation identifiée
(`SchemaTool.php:96`), et corrigée par `use_schema_editor_api: true` en
`when@test` (`config/packages/doctrine.yaml`) — sans toucher au code de
production ni au test. Règle appliquée ensuite : un test qui échoue ne se
corrige jamais en modifiant le test, mais en comprenant la cause.

## Recopie manuelle des prompts des phases 0-4

Si nécessaire, créez `prompts/00-phase0-4.md` et collez-y les prompts initiaux
(initialisation Symfony, génération des entités, fixtures, back-office,
`TicketService`). Ceux des phases 5 à 7 sont conservés ci-dessus.
