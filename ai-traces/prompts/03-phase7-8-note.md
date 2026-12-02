# Prompts — Phases 7 et 8 : note conceptuelle, traces IA, vérification, document technique

Prompts réels soumis à l'IA (copiés manuellement).

---

## Phase 7

Phase 7. Objectif : note conceptuelle et traces IA.

Actions :
1. docs/NOTE-CONCEPTUELLE.md : 1 page max, structure imposée (pourquoi ce sujet,
   découpage du besoin, choix de conception, ordre d'avancement, place de l'IA,
   ce que je ferais avec une semaine de plus).
2. ai-traces/LISEZMOI.md : outils utilisés, contenu de l'archive, 3 enseignements
   (gain de temps, erreur de l'IA, comment repérée).
3. Crée ai-traces/prompts/ avec les prompts utilisés (copiés manuellement par moi si besoin).
4. Commit : "docs: note conceptuelle et traces d'usage de l'IA".

Rappelle-moi de générer le PDF de la note conceptuelle (je le ferai moi-même).

---

## Phase 8

Phase 8. Objectif : vérifier que tout fonctionne depuis zéro.

Actions :
1. Simule une installation propre : `composer install`,
   `php bin/console doctrine:database:drop --force --if-exists`,
   `doctrine:database:create`, `doctrine:migrations:migrate -n`,
   `doctrine:fixtures:load -n`, `php bin/phpunit`.
2. Vérifie `git status` propre, `git log --oneline` complet.
3. Vérifie que .env.example ne contient aucun secret.
4. Commit final si besoin : "chore: vérification installation complète et tests verts".

Montre-moi la sortie complète et le `git log --oneline`.

---

## Document technique (TECHNIQUE.md)

Objectif : produire docs/TECHNIQUE.md, document technique destiné au jury,
expliquant la méthode suivie et le code.

Contraintes : Français, Markdown, 4 à 6 pages, pas plus. Pas de blabla :
chaque section renvoie à un fichier ou un commit réel du dépôt. Aucune donnée
inventée. Si une fonctionnalité n'existe pas, le dire.

Plan imposé : 1. Contexte et objectif (5 lignes). 2. Méthode suivie (ordre des
phases 0-8 avec justification ; pourquoi Niveau 1 + Niveau 2 seulement (10h) ;
rôle de l'IA ; gestion Git). 3. Modèle de données (renvoi MODELE.md ; 3 choix
structurants). 4. Explication du code (Entity, TicketService, commande,
exceptions, tests). 5. Règles métier R1-R4 avec référence au test. 6. Réponses
aux questions à trancher (renvoi DECISIONS.md). 7. Limites et évolutions.
8. Annexes (git log, commandes).

Génère le fichier, affiche-le, puis commit : "docs: document technique — méthode et code".
