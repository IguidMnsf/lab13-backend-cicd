# LAB 13 — Pipeline CI/CD pour les API backend

Ce dépôt rassemble les API Spring Boot, Express.js et Laravel du LAB 11 et
automatise leurs tests avec GitHub Actions. Un quatrième workflow construit les
images Docker et les publie sur GitHub Container Registry (GHCR) uniquement
après le succès des trois pipelines de tests sur `main`.

## 1. Contenu et versions

| Application | Dossier | Runtime | Vérification CI |
|---|---|---|---|
| Spring Boot | `spring-api/` | Java 21, Maven | `mvn -B verify`, tests JUnit avec H2 |
| Express.js | `express-api/` | Node.js 20.19+ | `npm ci`, ESLint, `npm test` avec Node Test Runner |
| Laravel | `laravel-api/` | PHP 8.4, Composer | `composer install`, PHPUnit avec SQLite en mémoire |

Les workflows réutilisables sont dans `.github/workflows/`. Les sources et les
tests proviennent du LAB 11 ; les fichiers `.env`, dépendances locales et
résultats de build ne sont pas versionnés. Laravel requiert PHP 8.3 ou plus :
le projet fourni utilise Laravel 13 et PHP `^8.3`, donc le pipeline choisit
PHP 8.4 plutôt que la version 8.2 de l'exemple générique du sujet.

## 2. Exécuter les tests localement

```powershell
Set-Location spring-api
mvn -B verify
Set-Location ..\express-api
npm ci
npm run lint
npm test
Set-Location ..\laravel-api
Copy-Item .env.example .env
composer install
php artisan test
```

Les tests actuels sont isolés de MySQL : Spring utilise H2, Laravel utilise
SQLite en mémoire, et les tests Express remplacent les appels au dépôt MySQL
par des mocks. Le service MySQL de l'exemple de cours ne serait pas consommé par
ces tests et n'est donc pas lancé inutilement. Le LAB 11 dispose séparément
d'un test d'intégration Docker Compose/Newman qui utilise MySQL.

## 3. Pipelines d'intégration continue

- `spring-ci.yml` lance Maven `verify`, puis conserve les rapports
  `spring-api/target/surefire-reports/`.
- `express-ci.yml` installe les dépendances reproductibles avec `npm ci`,
  exécute l'analyse statique ESLint avec `npm run lint`, puis lance les tests
  avec le test runner intégré à Node.js (`node --test` via `npm test`), pas Jest.
- `laravel-ci.yml` configure PHP 8.4 et SQLite, installe Composer, exécute
  PHPUnit et conserve son rapport JUnit.

Chaque workflow s'exécute sur les pull requests, les pushes vers `main`, à la
demande depuis l'onglet **Actions**, et peut aussi être appelé comme workflow
réutilisable. Les rapports sont téléchargeables dans les artefacts de chaque
exécution, y compris lorsque les tests échouent.

## 4. Build et publication GHCR

`docker-publish.yml` appelle d'abord les trois workflows de test. Le job de
publication dépend de leur réussite : les pull requests construisent les
images sans les publier, tandis qu'un push réussi vers `main` les envoie sur
GHCR au moyen du `GITHUB_TOKEN` de GitHub Actions.

Le workflow publie :

| Image | Dockerfile / cible |
|---|---|
| `ghcr.io/iguidmnsf/lab13-spring-api` | `spring-api/Dockerfile` |
| `ghcr.io/iguidmnsf/lab13-express-api` | `express-api/Dockerfile` |
| `ghcr.io/iguidmnsf/lab13-laravel-php` | `laravel-api/Dockerfile`, cible `php` |
| `ghcr.io/iguidmnsf/lab13-laravel-nginx` | `laravel-api/Dockerfile`, cible `nginx` |

Les images sont étiquetées `latest` et avec le SHA du commit. Laravel emploie
deux conteneurs (PHP-FPM et Nginx) dans le Dockerfile fourni ; les deux images
sont publiées séparément. Le workflow utilise les permissions minimales
`contents: read` et `packages: write`. Aucun secret de déploiement n'est requis
pour les tests ou la publication.

Pour télécharger une image après un build réussi :

```powershell
docker login ghcr.io -u VOTRE_NOM_GITHUB
docker pull ghcr.io/iguidmnsf/lab13-spring-api:latest
docker pull ghcr.io/iguidmnsf/lab13-express-api:latest
docker pull ghcr.io/iguidmnsf/lab13-laravel-php:latest
docker pull ghcr.io/iguidmnsf/lab13-laravel-nginx:latest
```

`docker login` demandera un jeton GitHub avec accès `read:packages` pour un
terminal local. Ne mettez pas ce jeton dans ce dépôt. Selon la visibilité
initiale du package, il peut être nécessaire de rendre le package public dans
les paramètres **Packages** de GitHub pour permettre les téléchargements sans
authentification.

## 5. Livraison continue et secrets

Le laboratoire prépare et publie des images conteneurisées, mais ne les déploie
pas vers Fly.io, Render ou un VPS : aucun environnement de démonstration ni
secret de déploiement n'a été fourni. Pour ajouter un déploiement réel, créer
d'abord l'environnement cible, stocker ses identifiants dans **Settings >
Secrets and variables > Actions**, puis ajouter un job dépendant de
`publish-images` et limiter son exécution à `main`. Ne jamais afficher ni
committer de secrets.

Après une publication réussie sur `main`, `docker-publish.yml` propose un
contrôle HTTP facultatif de l'API Express. Pour l'activer, définir la variable
de dépôt `EXPRESS_SMOKE_URL` dans **Settings > Secrets and variables > Actions >
Variables** avec l'URL de l'API Express déjà déployée (par exemple sa route
racine qui répond en HTTP 2xx). Aucune URL de production n'est présumée. Si la
variable n'est pas définie, le job affiche un avis et passe le contrôle.

Pour recevoir une notification Slack après un échec du workflow, ajouter
`SLACK_WEBHOOK_URL` comme secret de dépôt dans **Settings > Secrets and
variables > Actions > Secrets**. Sans ce secret, une notice indique que la
notification est désactivée. Une erreur de livraison Slack n'aggrave pas le
résultat du pipeline; le secret n'est jamais écrit dans les logs ou le dépôt.

## 6. Résultats attendus et diagnostic

Dans l'onglet **Actions**, vérifier que les trois workflows de test passent
avant le workflow de publication. Consulter les artefacts `spring-test-results`
et `laravel-test-results` pour les rapports JUnit. En cas d'échec, ouvrir
l'étape rouge et le journal associé ; un artefact absent doit être diagnostiqué
à partir de l'étape d'installation ou de test, pas remplacé par un résultat
inventé.

Les tailles d'images varient selon les plateformes et les versions. Les
résultats de ce dépôt doivent être relevés avec `docker image ls` après un build
local ou consultés dans GHCR ; aucune valeur de taille n'est présupposée.

## 7. Exercices d'approfondissement

1. Ajouter Trivy pour analyser les images avant leur publication.
2. Déployer une image dans un environnement de démonstration protégé.
3. Ajouter une vraie suite d'intégration MySQL et démarrer le service MySQL
   uniquement pour le job qui l'utilise.
