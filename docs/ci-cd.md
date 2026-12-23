# CI/CD

## L'essentiel

L'**intégration continue**, ou CI, vérifie automatiquement chaque changement sur une machine propre. Le **déploiement continu**, ou CD, publie ensuite le résultat : ce niveau n'en a pas.

**GitHub Actions** exécute un **workflow** décrit dans [.github/workflows/ci.yml](../.github/workflows/ci.yml). Il contient deux **jobs**, des groupes d'étapes qui tournent en parallèle, chacun sur sa machine : `quality` et `docker`.

Le déclenchement, le service PostgreSQL et le seuil de couverture n'ont pas changé. Ils sont expliqués dans [le document du niveau précédent](https://github.com/baptistedev-fullstack/symfony-junior-nv1/blob/main/docs/ci-cd.md).

## Ce qui a changé depuis Junior-Nv1

| Job | Changement | Pourquoi |
|---|---|---|
| `quality` | `importmap:audit` | `composer audit` ne connaît pas les paquets JavaScript |
| `quality` | `asset-map:compile`, comme en production | Un import cassé doit se voir avant la mise en ligne |
| `docker` | Le script contrôle la liste, les deux réponses et les scripts servis | C'est le sujet de ce niveau |

## Le job `quality`

Il vérifie le code directement sur un **runner**, la machine temporaire prêtée par GitHub.

| Étape | Ce qu'elle fait | Si elle échoue |
|---|---|---|
| Installer PHP | PHP 8.5, `intl`, `pdo_pgsql`, Composer et `pcov` | Version ou extension indisponible |
| Repérer, puis restaurer le cache Composer | Réutilise les paquets déjà téléchargés | Composer n'est pas utilisable |
| Valider composer.json | `composer validate --strict` | Fichier invalide, ou `composer.lock` pas à jour |
| Installer les dépendances | `composer install`, qui télécharge aussi les modules JavaScript | Paquet introuvable |
| Linter la configuration YAML | `lint:yaml config` | Erreur de syntaxe dans `config/` |
| Linter les templates Twig | `lint:twig templates` | Erreur de syntaxe dans un template |
| Linter le conteneur | `lint:container` | Une valeur injectée n'a pas le bon type |
| Vérifier le style du code | PHP-CS-Fixer, sans rien modifier | Un fichier est mal mis en forme |
| Chauffer le cache | `cache:warmup` | La configuration est invalide |
| Analyser le code avec PHPStan | PHPStan au niveau 8 | Une erreur de type, sans lancer le code |
| Créer la base de test | `doctrine:database:create --env=test` | PostgreSQL ne répond pas |
| Appliquer les migrations | `doctrine:migrations:migrate --env=test` | SQL refusé par PostgreSQL |
| Valider le schéma contre PostgreSQL | `doctrine:schema:validate --env=test` | L'entité a changé sans migration |
| Lancer les tests avec la couverture | PHPUnit, avec `pcov` | Un test échoue |
| Vérifier le seuil de couverture | [tests/verifier-couverture.php](../tests/verifier-couverture.php) | Moins de 90 % des lignes de `src/` sont exécutées |
| Auditer les dépendances PHP | `composer audit` | Une faille connue touche un paquet PHP |
| Auditer les dépendances JavaScript | `importmap:audit` | Une faille connue touche Turbo ou Stimulus |
| Compiler les assets comme en production | `asset-map:compile` | Un script importe un fichier introuvable |

La couverture ne compte que le PHP. Elle ne dit rien des deux contrôleurs Stimulus, voir [la fiche 8](formations/08-tester-une-page-interactive.md#ce-que-phpunit-ne-voit-pas).

### La compilation des assets

```yaml
        run: APP_ENV=prod APP_DEBUG=0 php bin/console asset-map:compile
```

Cette commande écrit tous les scripts et les styles dans `public/assets/`, comme avant une mise en ligne. Ici, rien n'est publié : seul le succès compte.

Elle n'échoue sur un import cassé que grâce à `missing_import_mode: strict`, dans [asset_mapper.yaml](../config/packages/asset_mapper.yaml). Par défaut, en production, Symfony se contente d'un avertissement. L'essai a été fait avec un import vers un fichier absent : sans ce réglage, la commande réussit ; avec lui, elle échoue.

L'étape est la dernière, car elle laisse des fichiers dont les autres n'ont pas besoin.

## Le job `docker`

Il vérifie que le site marche dans les conteneurs décrits par [Dockerfile](../Dockerfile) et [compose.yaml](../compose.yaml).

| Étape | Ce qu'elle fait | Si elle échoue |
|---|---|---|
| Démarrer les conteneurs | Construit l'image, attend que les deux services soient prêts | Erreur dans le `Dockerfile`, ou base qui ne démarre pas |
| Appliquer les migrations | Crée la table dans la base `app` | SQL refusé |
| Vérifier le schéma contre PostgreSQL | `doctrine:schema:validate`, puis `doctrine:migrations:up-to-date` | Une migration manque |
| Charger les fixtures dans PostgreSQL | **Vide la base**, puis crée les tâches de démonstration | Une donnée refusée |
| Vérifier le site contre PostgreSQL | [tests/verifier-postgresql.sh](../tests/verifier-postgresql.sh) | Le site ne donne pas la réponse attendue |
| Préparer la base de test dans le conteneur | Crée `app_test` et sa table | La base ne répond pas |
| Lancer les tests dans le conteneur | Les mêmes tests, dans l'image | Différence entre l'image et le runner |
| Vérifier que les tests n'ont pas touché la base de l'application | Compte douze tâches dans `app` | Les tests ont écrit au mauvais endroit |
| Afficher les journaux en cas d'échec | Seulement si une étape a échoué | Sans effet sur le code |
| Arrêter les conteneurs | Toujours, avec les volumes | Sans effet sur le code |

### Le contrôle du site

```bash
bash tests/verifier-postgresql.sh http://localhost:8080
```

Ce script parle au site avec `curl`, comme un vrai client :

| Partie | Ce qui est exigé |
|---|---|
| Accueil et tri | Douze tâches, et l'ordre français du tri par titre |
| Ajout | Sans Turbo, un 303 vers la liste. Avec Turbo, un 200 et un flux |
| Requêtes refusées | 403 sans jeton ou depuis un autre site. 422 pour un titre illisible |
| Importmap | Chaque script répond 200, et son contenu correspond à l'empreinte annoncée |

Il s'arrête au premier écart, avec la valeur attendue et la valeur reçue. Il ajoute deux tâches, puis les supprime. Il suppose que la base contient **exactement** les douze tâches de démonstration : rechargez-les avant de le lancer chez vous.

**Ce qu'il ne prouve pas** : que la page marche dans un navigateur. `curl` n'exécute aucun script. Cela reste [un contrôle à la main](formations/08-tester-une-page-interactive.md#le-parcours-manuel).

## Lire un échec

1. Sur GitHub, ouvrez l'onglet **Actions**, ou le lien **Details** de la pull request.
2. Ouvrez le job en rouge, puis l'étape en rouge : c'est la première qui a échoué.
3. Lisez la fin de son journal, puis remontez jusqu'à la première erreur.
4. Reproduisez la commande sur votre machine.

| Étape en échec | Commande à relancer en local |
|---|---|
| Valider composer.json | `composer validate --strict` |
| Linter la configuration YAML, les templates, le conteneur | `php bin/console lint:yaml config`, `php bin/console lint:twig templates`, `php bin/console lint:container` |
| Vérifier le style du code | `vendor/bin/php-cs-fixer check --diff`, puis `vendor/bin/php-cs-fixer fix` pour corriger |
| Analyser le code avec PHPStan | `php bin/console cache:warmup`, puis `vendor/bin/phpstan analyse` |
| Valider le schéma contre PostgreSQL | `symfony console doctrine:schema:validate --env=test` |
| Lancer les tests | `symfony php bin/phpunit`, ou `docker compose exec app php bin/phpunit` |
| Vérifier le seuil de couverture | Les deux commandes de couverture [du README](../README.md#les-contrôles-de-qualité) |
| Auditer les dépendances | `composer audit`, `php bin/console importmap:audit` |
| Compiler les assets comme en production | Les trois commandes de [la fiche 2](formations/02-assetmapper.md#à-essayer), avec le nettoyage |
| Vérifier le site contre PostgreSQL | `bash tests/verifier-postgresql.sh http://localhost:8080` |

`importmap:audit` interroge GitHub, qui limite les requêtes anonymes par adresse IP. Les machines de la CI partagent la leur, et la première CI de ce projet a échoué ainsi, sur une erreur 403. La commande s'identifie donc avec `GITHUB_TOKEN`, un jeton en lecture seule que GitHub crée pour chaque job. [http_client.yaml](../config/packages/http_client.yaml) ne l'envoie qu'à cette adresse, et [AssetMapperTokenTest](../tests/Config/AssetMapperTokenTest.php) le vérifie sans réseau. Sur votre machine, la variable est absente et la requête reste anonyme.

Un audit peut échouer sans changement de votre part : une faille vient d'être publiée. Voir [la fiche 3](formations/03-dependances-javascript-sures.md#attendre-une-semaine).

## Ce qui viendra plus tard

Ce niveau vérifie le code, sans rien publier. La publication d'une image arrive au palier Junior++.
