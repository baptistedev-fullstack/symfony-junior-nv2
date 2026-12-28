# Arborescence du projet

Chaque dossier et fichier du projet, avec son rôle et son origine. La colonne « Origine » indique qui l'a créé : **écrit** veut dire écrit pour ce projet, **recette** veut dire créé par une [recette Flex](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md), **généré** veut dire créé par un outil. Un nom de commande, comme `make:entity`, dit laquelle. **Repris** veut dire copié du niveau précédent.

```text
Junior-Nv2/
├── .github/workflows/    Intégration continue
├── assets/               Scripts et styles, servis par AssetMapper
├── bin/                  Exécutables du projet
├── config/               Configuration de Symfony
├── docs/                 Documentation de formation
├── public/               Seul dossier exposé au web
├── src/                  Code PHP de l'application
├── templates/            Templates Twig
├── tests/                Tests automatisés
├── translations/         Traductions du projet, aucune ici
├── var/                  Cache et couverture (non versionné)
└── vendor/               Dépendances PHP (non versionné)
```

## Racine

| Fichier | Rôle | Origine |
|---|---|---|
| [README.md](../README.md) | Présentation du niveau et démarrage | Écrit |
| [AGENTS.md](../AGENTS.md) | Consignes pour les assistants de code | Recette, puis adapté |
| [LICENSE](../LICENSE) | Licence MIT | Écrit |
| [composer.json](../composer.json) | Les dépendances PHP demandées | Généré, puis complété |
| [composer.lock](../composer.lock) | Les versions exactes installées | Généré par Composer |
| [symfony.lock](../symfony.lock) | Les recettes appliquées | Généré par Flex |
| [importmap.php](../importmap.php) | **Les modules JavaScript et leur version**, voir [la fiche 2](formations/02-assetmapper.md) | Recette |
| [Dockerfile](../Dockerfile) | L'image de développement, voir [docker.md](docker.md) | Repris |
| [compose.yaml](../compose.yaml) | Le lancement des services `app` et `database` | Recette pour `database`, repris puis complété pour `app` |
| [compose.override.yaml](../compose.override.yaml) | Le port de la base, publié sur votre machine seulement | Recette, puis modifié |
| [.dockerignore](../.dockerignore) | Ce qui n'entre pas dans l'image | Repris, puis complété |
| [.env](../.env) | Les variables par défaut, dont `DATABASE_URL`, au port volontairement inutilisé | Recette, puis modifié |
| [.env.dev](../.env.dev) | Les variables de `dev`, dont un `APP_SECRET` public | Recette |
| [.env.test](../.env.test) | Les variables de `test` | Recette |
| [.gitignore](../.gitignore) | Ce que Git ne suit pas | Recette, puis complété |
| [.editorconfig](../.editorconfig) | Le format des fichiers pour les éditeurs | Recette |
| [.symfony.local.yaml](../.symfony.local.yaml) | Les réglages du serveur local de la Symfony CLI | Recette |
| [phpunit.dist.xml](../phpunit.dist.xml) | La configuration de PHPUnit, dont l'extension qui annule les écritures | Recette, puis complété |
| [phpstan.dist.neon](../phpstan.dist.neon) | La configuration de PHPStan, au niveau 8 | Repris |
| [.php-cs-fixer.dist.php](../.php-cs-fixer.dist.php) | Les règles de mise en forme | Recette |

Les fichiers `.env.local`, `.env.local.php` et `.env.*.local` sont personnels : Git les ignore, et le projet n'en a pas besoin.

## `.github/workflows/`

| Fichier | Rôle |
|---|---|
| [ci.yml](../.github/workflows/ci.yml) | La CI GitHub Actions, voir [ci-cd.md](ci-cd.md) |

## `assets/` : les scripts et les styles

| Fichier | Rôle | Origine |
|---|---|---|
| [app.js](../assets/app.js) | Le point d'entrée : charge Stimulus, Turbo et la feuille de style | Recette, puis complété |
| [stimulus_bootstrap.js](../assets/stimulus_bootstrap.js) | Le démarrage de Stimulus | Recette |
| [controllers.json](../assets/controllers.json) | Les contrôleurs fournis par des paquets Symfony, ici ceux de Turbo | Recette |
| [controllers/focus_controller.js](../assets/controllers/focus_controller.js) | Garde le focus et les lignes ouvertes | `make:stimulus-controller`, puis réécrit |
| [controllers/problem_controller.js](../assets/controllers/problem_controller.js) | Signale une action qui a échoué | `make:stimulus-controller`, puis réécrit |
| [styles/app.css](../assets/styles/app.css) | La feuille de style du site | Recette, puis réécrit |

Les recettes créent aussi `csrf_protection_controller.js` et un exemple, `hello_controller.js`. Les deux ont été retirés.

## `bin/`

| Fichier | Rôle | Origine |
|---|---|---|
| [console](../bin/console) | Point d'entrée des commandes Symfony | Recette |
| [phpunit](../bin/phpunit) | Lanceur des tests | Recette |

## `config/`

| Fichier | Rôle | Origine |
|---|---|---|
| [bundles.php](../config/bundles.php) | Les bundles actifs par environnement | Flex, puis complété |
| [routes.yaml](../config/routes.yaml) | Le chargement des routes par attributs | Recette |
| [routes/framework.yaml](../config/routes/framework.yaml) | La route d'aperçu des erreurs, en `dev` | Recette |
| [routes/web_profiler.yaml](../config/routes/web_profiler.yaml) | Les routes du Profiler, en `dev` | Recette |
| [services.yaml](../config/services.yaml) | La déclaration des classes de `src/` comme services, et le client HTTP d'AssetMapper | Recette, puis adapté |
| [preload.php](../config/preload.php) | Une optimisation de `prod`, inutilisée ici | Recette |
| [reference.php](../config/reference.php) et [schema.json](../config/schema.json) | La description de toutes les options, à ne pas modifier | Généré |
| [packages/asset_mapper.yaml](../config/packages/asset_mapper.yaml) | **Les réglages des scripts** : délai, empreintes, compilation stricte | Recette, puis complété |
| [packages/csrf_protection.yaml](../config/packages/csrf_protection.yaml) | Les jetons CSRF sans état, dont `task`, ajouté ici | Recette, puis modifié |
| [packages/framework.yaml](../config/packages/framework.yaml) | Le secret, la langue française, la session et le mode test | Recette, puis complété |
| [packages/doctrine.yaml](../config/packages/doctrine.yaml) | La connexion, les entités et le suffixe `_test` | Recette |
| [packages/doctrine_migrations.yaml](../config/packages/doctrine_migrations.yaml) | Le dossier des migrations | Recette |
| [packages/form.yaml](../config/packages/form.yaml) | Le jeton CSRF des formulaires | Recette |
| [packages/twig.yaml](../config/packages/twig.yaml) | Les réglages de Twig, dont le thème de formulaire | Recette, puis complété |
| [packages/http_client.yaml](../config/packages/http_client.yaml) | Le jeton de la CI pour `importmap:audit` | Écrit |
| [packages/translation.yaml](../config/packages/translation.yaml) | Le dossier des traductions | Recette |
| [packages/cache.yaml](../config/packages/cache.yaml), [packages/routing.yaml](../config/packages/routing.yaml), [packages/validator.yaml](../config/packages/validator.yaml), [packages/web_profiler.yaml](../config/packages/web_profiler.yaml) | Les réglages du cache, du routeur, de la validation et du Profiler | Recette |

## `docs/`

| Fichier | Rôle |
|---|---|
| [arborescence.md](arborescence.md) | Ce document |
| [versions.md](versions.md) | Les versions et les paquets |
| [base-de-donnees.md](base-de-donnees.md) | La table des tâches et les commandes pour l'inspecter |
| [docker.md](docker.md) | Docker, les volumes et les limites de l'image |
| [ci-cd.md](ci-cd.md) | La CI expliquée étape par étape |
| [formations/index.md](formations/index.md) | L'ordre de lecture et le parcours du code |
| [formations/01-amelioration-progressive.md](formations/01-amelioration-progressive.md) | La page qui marche sans script |
| [formations/02-assetmapper.md](formations/02-assetmapper.md) | Les modules, l'importmap et la compilation |
| [formations/03-dependances-javascript-sures.md](formations/03-dependances-javascript-sures.md) | L'audit, le délai et les empreintes |
| [formations/04-turbo-drive.md](formations/04-turbo-drive.md) | La navigation sans rechargement |
| [formations/05-turbo-frames-et-streams.md](formations/05-turbo-frames-et-streams.md) | Les morceaux de page |
| [formations/06-stimulus.md](formations/06-stimulus.md) | Les deux contrôleurs |
| [formations/07-accessibilite.md](formations/07-accessibilite.md) | Le focus, les annonces et le clavier |
| [formations/08-tester-une-page-interactive.md](formations/08-tester-une-page-interactive.md) | Les tests et le parcours manuel |

## `public/`

| Fichier | Rôle | Origine |
|---|---|---|
| [index.php](../public/index.php) | Le contrôleur frontal | Recette |

Au niveau précédent, la feuille de style et un script étaient ici. Ils sont maintenant dans `assets/`, ou remplacés par Turbo.

## `src/`

| Fichier | Rôle | Origine |
|---|---|---|
| [Kernel.php](../src/Kernel.php) | Le cœur de l'application. Fixe le fuseau de PHP à UTC | Recette, puis complété |
| [Controller/TaskController.php](../src/Controller/TaskController.php) | **Toutes les pages et les actions**, et le choix entre flux et redirection | `make:controller`, puis réécrit |
| [Entity/Task.php](../src/Entity/Task.php) | Une tâche | `make:entity`, puis complété |
| [Repository/TaskRepository.php](../src/Repository/TaskRepository.php) | La liste filtrée et triée, et le compteur | `make:entity`, puis complété |
| [Task/TaskData.php](../src/Task/TaskData.php) | La saisie d'un titre et ses règles | Écrit |
| [Task/ListView.php](../src/Task/ListView.php) | Ce que la page montre : tâches, compteur, filtre et tri | Écrit |
| [Task/TaskFilter.php](../src/Task/TaskFilter.php) et [Task/TaskSort.php](../src/Task/TaskSort.php) | Les valeurs permises pour le filtre et le tri | Écrit |
| [Form/TaskType.php](../src/Form/TaskType.php) | Le formulaire, partagé par l'ajout et la modification | `make:form`, puis réécrit |
| [Form/PlainTextTransformer.php](../src/Form/PlainTextTransformer.php) et [Form/Extension/PlainTextExtension.php](../src/Form/Extension/PlainTextExtension.php) | Le refus des caractères de contrôle dans tous les champs texte | Repris, puis adapté |
| [DataFixtures/AppFixtures.php](../src/DataFixtures/AppFixtures.php) | Les douze tâches de démonstration | Recette, puis réécrit |
| [Migrations/Version20261217133257.php](../src/Migrations/Version20261217133257.php) | La création de la table | `make:migration`, puis complété |

Les fichiers `.gitignore` de `src/Controller/`, `src/Entity/`, `src/Migrations/`, `src/Repository/` et `translations/` sont vides. Les recettes les créent pour que Git garde ces dossiers.

## `templates/`

| Fichier | Rôle | Origine |
|---|---|---|
| [base.html.twig](../templates/base.html.twig) | Le squelette, les réglages de Turbo et l'importmap | Recette, puis réécrit |
| [task/index.html.twig](../templates/task/index.html.twig) | La page : formulaire, messages et liste | `make:controller`, puis réécrit |
| [task/_new.html.twig](../templates/task/_new.html.twig) | Le formulaire d'ajout | Écrit |
| [task/_list.html.twig](../templates/task/_list.html.twig) | Le compteur, les filtres, les tris et les tâches | Écrit |
| [task/_task.html.twig](../templates/task/_task.html.twig) | Une ligne, dans sa frame | Écrit |
| [task/edit.html.twig](../templates/task/edit.html.twig) | La page de modification, dont Turbo ne prend que la frame | Écrit |
| [task/changed.stream.html.twig](../templates/task/changed.stream.html.twig) | Le flux envoyé à Turbo après une action | Écrit |
| [form/theme.html.twig](../templates/form/theme.html.twig) | Le thème des formulaires | Repris, puis adapté |
| [bundles/TwigBundle/Exception/error404.html.twig](../templates/bundles/TwigBundle/Exception/error404.html.twig) | La page 404 | Repris, puis adapté |
| [bundles/TwigBundle/Exception/error.html.twig](../templates/bundles/TwigBundle/Exception/error.html.twig) | Les autres erreurs | Repris, puis adapté |

Un nom qui commence par `_` désigne un morceau de page, inclus par d'autres gabarits.

## `tests/`

| Fichier | Rôle |
|---|---|
| [bootstrap.php](../tests/bootstrap.php) | Le démarrage des tests (recette) |
| [TrustedHostsTest.php](../tests/TrustedHostsTest.php) | Un hôte inconnu est refusé, les deux noms locaux sont acceptés |
| [object-manager.php](../tests/object-manager.php) | Ce que PHPStan lance pour connaître les types de Doctrine |
| [TaskTrait.php](../tests/TaskTrait.php) | La création et la relecture d'une tâche |
| [verifier-postgresql.sh](../tests/verifier-postgresql.sh) | Les contrôles du site en marche. PHPUnit ne le lance pas |
| [verifier-couverture.php](../tests/verifier-couverture.php) | Le seuil de couverture. PHPUnit ne le lance pas |
| [KernelTest.php](../tests/KernelTest.php) | Les dates relues en UTC |
| [Config/AssetConfigTest.php](../tests/Config/AssetConfigTest.php) | Les empreintes, le délai, et aucun script venu d'ailleurs |
| [Config/AssetMapperTokenTest.php](../tests/Config/AssetMapperTokenTest.php) | Le jeton de la CI : envoyé à GitHub pour l'audit, et à personne d'autre |
| [Support/RecordingHttpClient.php](../tests/Support/RecordingHttpClient.php) | Le client HTTP des tests, qui note les requêtes d'AssetMapper au lieu de les envoyer |
| [Config/DatabaseConfigTest.php](../tests/Config/DatabaseConfigTest.php) | Le garde-fou : PostgreSQL, et la base `app_test` |
| [Entity/TaskTest.php](../tests/Entity/TaskTest.php) | L'état, le titre et la date d'une tâche |
| [Repository/TaskRepositoryTest.php](../tests/Repository/TaskRepositoryTest.php) | Les filtres, les tris et l'ordre français |
| [DataFixtures/AppFixturesTest.php](../tests/DataFixtures/AppFixturesTest.php) | Les tâches de démonstration |
| [Form/PlainTextTransformerTest.php](../tests/Form/PlainTextTransformerTest.php) et [Form/ThemeTest.php](../tests/Form/ThemeTest.php) | Les caractères refusés, et l'affichage des erreurs |
| [Controller/TaskListTest.php](../tests/Controller/TaskListTest.php) | La page, les filtres, et le fait que rien ne dépend d'un script |
| [Controller/TaskActionsTest.php](../tests/Controller/TaskActionsTest.php) | Les actions sans JavaScript |
| [Controller/TaskStreamTest.php](../tests/Controller/TaskStreamTest.php) | Les mêmes actions, comme Turbo les envoie |
| [Controller/ErrorPageTest.php](../tests/Controller/ErrorPageTest.php) | Les pages d'erreur |
| [Docs/DocsConsistencyTest.php](../tests/Docs/DocsConsistencyTest.php) | La cohérence de cette documentation avec le code |

## Dossiers générés

Ces dossiers n'existent pas sur GitHub : ils sont recréés sur chaque machine et ignorés par Git.

| Dossier ou fichier | Contenu | Recréé par |
|---|---|---|
| `vendor/` | Le code des dépendances PHP | `composer install` |
| `assets/vendor/` | Turbo et Stimulus | `importmap:install`, lancé par `composer install` |
| `public/bundles/` | Les fichiers publics des bundles, s'ils en ont | `assets:install`, lancé par `composer install` |
| `public/assets/`, `var/assets/` | Les assets compilés, à supprimer après un essai | `asset-map:compile` |
| `var/cache/` | La configuration compilée, par environnement | Symfony |
| `var/coverage/` | Le rapport de couverture | `bin/phpunit --coverage-clover` |
| `.phpunit.cache/` et `.php-cs-fixer.cache` | Les caches de ces deux outils | Les outils |

Les données de PostgreSQL vivent dans le volume Docker `database_data`, voir [docker.md](docker.md).
