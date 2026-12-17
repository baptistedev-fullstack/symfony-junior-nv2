# Guide de formation : Junior Nv2

Ce guide accompagne la lecture du code. Vous n'avez rien à écrire : ouvrez chaque fiche à côté des fichiers qu'elle cite et suivez les liens. Chaque fiche propose quelques essais à faire soi-même.

## Ce que vous saurez expliquer à la fin

- Pourquoi construire d'abord une page qui marche sans JavaScript.
- Comment un navigateur retrouve un module, et à quoi sert l'empreinte dans un nom de fichier.
- Ce qu'un audit, un délai et une empreinte protègent, et ce qu'ils laissent passer.
- Pourquoi un formulaire accepté répond 303, et un formulaire refusé 422.
- Quand remplacer une seule zone de la page, et quand en remplacer plusieurs.
- Comment garder une page interactive utilisable au clavier.
- Ce que les tests PHP voient d'une page interactive, et ce qu'il faut essayer à la main.

## Ordre de lecture

Chaque fiche suit le même plan : ce que c'est, pourquoi ça existe, où le voir dans ce projet, comment lire ce code, à essayer, les commandes officielles utilisées, à retenir.

| Ordre | Fiche | Question à laquelle elle répond |
|---|---|---|
| 1 | [L'amélioration progressive](01-amelioration-progressive.md) | Que reste-t-il si le script manque ? |
| 2 | [AssetMapper](02-assetmapper.md) | Comment les scripts arrivent-ils dans la page ? |
| 3 | [Des dépendances JavaScript plus sûres](03-dependances-javascript-sures.md) | Peut-on faire confiance au code des autres ? |
| 4 | [Turbo Drive](04-turbo-drive.md) | Comment changer de page sans tout recharger ? |
| 5 | [Turbo Frames et Turbo Streams](05-turbo-frames-et-streams.md) | Comment ne changer qu'un morceau de page ? |
| 6 | [Stimulus](06-stimulus.md) | Où mettre le peu de JavaScript qui reste ? |
| 7 | [L'accessibilité](07-accessibilite.md) | La page marche-t-elle au clavier, et sans la voir ? |
| 8 | [Tester une page interactive](08-tester-une-page-interactive.md) | Que peut-on vérifier sans navigateur ? |

Commencez par la fiche 1 : les autres s'appuient sur elle. Lisez ensuite les fiches 4, 5 et 6 dans l'ordre. Les fiches 2 et 3 vont ensemble et peuvent se lire plus tard.

Puis trois documents de référence, à lire une fois et à rouvrir au besoin :

- [La base de données](../base-de-donnees.md) : la table des tâches, et le tri français.
- [Docker](../docker.md) : les deux conteneurs, et le piège des modules JavaScript.
- [CI/CD](../ci-cd.md) : ce que GitHub vérifie à chaque changement.

Deux autres servent de carte : [l'arborescence](../arborescence.md) et [les versions](../versions.md).

## Parcours du code conseillé

Suivez une tâche que l'on coche, d'abord avec JavaScript, puis sans. Les deux parcours ne se séparent qu'au début et à la fin.

### `POST /taches/{id}/etat` avec JavaScript

| Étape | Fichier | Ce qu'il faut y regarder |
|---|---|---|
| 1 | [templates/task/_task.html.twig](../../templates/task/_task.html.twig) | Le bouton `toggle-…` envoie son formulaire, avec `done` et `_csrf_token` |
| 2 | [assets/app.js](../../assets/app.js) | Turbo intercepte l'envoi. Le bouton passe en `aria-disabled` : il garde le focus |
| 3 | [assets/controllers/problem_controller.js](../../assets/controllers/problem_controller.js) | `clear()` efface une ancienne alerte, `start()` note l'envoi |
| 4 | [src/Controller/TaskController.php](../../src/Controller/TaskController.php) | `state()` reçoit la requête. `denyForgedRequest()` d'abord, puis la valeur de `done` |
| 5 | [src/Repository/TaskRepository.php](../../src/Repository/TaskRepository.php) | `find()` cherche la tâche. Absente : la suite est la même, avec un autre message et un statut 404 |
| 6 | [src/Entity/Task.php](../../src/Entity/Task.php) | `markAs()` fixe l'état, sans l'inverser. `flush()` l'enregistre |
| 7 | [src/Task/ListView.php](../../src/Task/ListView.php) | La nouvelle liste, le compteur, le filtre et le tri |
| 8 | [src/Controller/TaskController.php](../../src/Controller/TaskController.php) | `changed()` lit l'en-tête `Accept` : Turbo demande un flux |
| 9 | [templates/task/changed.stream.html.twig](../../templates/task/changed.stream.html.twig) | Deux ordres : remplacer `#tasks`, changer le contenu de `#status` |
| 10 | [assets/controllers/focus_controller.js](../../assets/controllers/focus_controller.js) | `keepState()` garde les lignes ouvertes et rend le focus à la case, ou au titre si la ligne a disparu |

### `POST /taches/{id}/etat` sans JavaScript

| Étape | Fichier | Ce qu'il faut y regarder |
|---|---|---|
| 1 | [templates/task/_task.html.twig](../../templates/task/_task.html.twig) | Le même formulaire. Le navigateur l'envoie lui-même |
| 2 à 5 | [src/Controller/TaskController.php](../../src/Controller/TaskController.php) | Les étapes 4 à 7 ci-dessus, sans aucune différence |
| 6 | [src/Controller/TaskController.php](../../src/Controller/TaskController.php) | `changed()` ne trouve pas de demande de flux. Elle garde le message dans la session et répond 303, vers la même vue |
| 7 | [templates/task/index.html.twig](../../templates/task/index.html.twig) | Le navigateur charge la page entière. `app.flashes('notice')` affiche le message, une seule fois |

Sans JavaScript, une tâche disparue donne aussi un 303, avec « Cette tâche n'existe plus. » sur la page suivante.

Les deux parcours sont rejoués par [TaskStreamTest](../../tests/Controller/TaskStreamTest.php) et [TaskActionsTest](../../tests/Controller/TaskActionsTest.php).

## Déjà vu aux niveaux précédents

Ces sujets ne sont pas réexpliqués ici. Rouvrez la fiche correspondante si un point vous échappe.

| Sujet | Fiche | Ce qui sert dans ce niveau |
|---|---|---|
| HTTP et la requête | [Nv1 : 01-http-et-requete.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/01-http-et-requete.md) | Les méthodes `GET` et `POST`, les statuts 303, 403, 404 et 422, les en-têtes |
| Composer et Flex | [Nv1 : 02-composer-et-flex.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md) | Les recettes et `composer.lock` |
| Le routage | [Nv1 : 03-routage.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/03-routage.md) | `#[Route]`, et l'exigence sur `{id}` |
| Les contrôleurs | [Nv1 : 04-controleurs.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/04-controleurs.md) | `AbstractController`, `render()`, les redirections |
| Twig | [Nv1 : 05-twig.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/05-twig.md) | L'héritage, `include()` et l'échappement |
| Configuration et environnements | [Nv1 : 06-configuration-et-environnements.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/06-configuration-et-environnements.md) | Les blocs `when@prod`, les fichiers `.env` |
| Les tests fonctionnels | [Nv1 : 07-tests.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/07-tests.md) | `WebTestCase`, les fournisseurs de données |
| Git | [Nv1 : 08-git.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/08-git.md) | Les commits, les branches et leur nommage |
| Les services et l'injection | [Nv2 : 02-injection-de-dependances.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/02-injection-de-dependances.md) | Les services reçus par `TaskController` |
| Exceptions et erreurs | [Nv2 : 06-exceptions-et-erreurs.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/06-exceptions-et-erreurs.md) | Choisir le bon statut |
| L'ORM et les entités | [Nv3 : 01-orm-et-entites.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/01-orm-et-entites.md) | Les attributs `#[ORM\...]` de `Task` |
| La connexion à la base | [Nv3 : 02-connexion-et-postgresql.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md) | `DATABASE_URL`, et pourquoi utiliser `symfony console` |
| Les migrations | [Nv3 : 03-migrations.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md) | La création de la table `task` |
| L'EntityManager et le dépôt | [Nv3 : 04-entity-manager-et-repository.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/04-entity-manager-et-repository.md) | `persist()`, `flush()` et le QueryBuilder |
| Redirection et messages flash | [Nv3 : 05-crud-genere.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/05-crud-genere.md) | Le 303, et « Tâche ajoutée. » |
| Validation, CSRF et échappement | [Nv3 : 06-validation-et-csrf.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md) | Le 422, et le jeton sans état |
| Objet de saisie et entité | [Nv4 : 03-objet-de-saisie-et-entite.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/03-objet-de-saisie-et-entite.md) | `TaskData` et `Task` |
| La validation | [Nv4 : 04-validation.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/04-validation.md) | `Sequentially`, pour un seul message à la fois |
| Transformateurs | [Nv4 : 05-transformateurs-et-types-sur-mesure.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/05-transformateurs-et-types-sur-mesure.md) | `PlainTextExtension` |
| La concurrence | [Nv4 : 07-concurrence-et-donnees-personnelles.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/07-concurrence-et-donnees-personnelles.md) | `single-submit.js`, remplacé ici par Turbo |
| Les fixtures | [Nv5 : 02-fixtures.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv5/blob/main/docs/formations/02-fixtures.md) | Les douze tâches de démonstration, et la base vidée |
| Les pages d'erreur | [Nv5 : 07-pages-derreur.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv5/blob/main/docs/formations/07-pages-derreur.md) | Les pages 404 et 403 |
| Les attaques d'un formulaire | [Junior Nv1 : 03-connexion-et-attaques.md](https://github.com/baptistedev-fullstack/symfony-junior-nv1/blob/main/docs/formations/03-connexion-et-attaques.md) | La protection CSRF |
| Les tests sur PostgreSQL | [Junior Nv1 : 08-tests-sur-postgresql.md](https://github.com/baptistedev-fullstack/symfony-junior-nv1/blob/main/docs/formations/08-tests-sur-postgresql.md) | La base `app_test`, et la transaction annulée après chaque test |
| Analyse statique et couverture | [Junior Nv1 : 09-analyse-statique-et-couverture.md](https://github.com/baptistedev-fullstack/symfony-junior-nv1/blob/main/docs/formations/09-analyse-statique-et-couverture.md) | PHPStan, PHP-CS-Fixer et le seuil de 90 % |

## Pour essayer

Voir le site tourner aide à lire le code. Démarrez-le comme l'explique [le README](../../README.md#démarrage-avec-docker), puis suivez la partie « À essayer » de chaque fiche.

Après un essai qui modifie un fichier du projet, `git status` et `git diff` montrent ce qu'il reste à remettre en place.

Quand vous avez fini, arrêtez tout. `down -v` supprime aussi la base, donc vos tâches :

```bash
docker compose down -v
```
