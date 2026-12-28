# Docker

## L'essentiel

**Docker** fait tourner une application dans un **conteneur**, un environnement isolé qui contient tout ce qu'il lui faut. Ce projet en lance deux : `app`, avec PHP et le serveur web, et `database`, avec PostgreSQL.

| Terme | Sens |
|---|---|
| Image | Un modèle figé, construit à partir d'un `Dockerfile` ou téléchargé |
| Conteneur | Une image en cours d'exécution |
| Service | Un conteneur décrit dans `compose.yaml`, avec son nom |
| Montage | Un dossier de votre machine rendu visible dans le conteneur |
| Volume nommé | Un espace de stockage qui a un nom et survit au conteneur, comme `database_data` |
| Volume anonyme | Le même, sans nom, comme `/app/vendor` |

## Ce qui a changé depuis Junior-Nv1

| Fichier | Changement | Pourquoi |
|---|---|---|
| [compose.yaml](../compose.yaml) | Un volume anonyme `/app/assets/vendor` | Garder les modules JavaScript de l'image, voir [plus bas](#le-montage-du-projet-et-les-volumes-anonymes) |
| [.dockerignore](../.dockerignore) | `assets/vendor` et `public/assets` | Ne pas copier dans l'image des fichiers qu'elle refait elle-même |
| [Dockerfile](../Dockerfile), [compose.override.yaml](../compose.override.yaml), [.env](../.env) | Inchangés | |

`composer install`, lancé pendant la construction de l'image, télécharge aussi Turbo et Stimulus. Le reste est expliqué dans [le document du niveau précédent](https://github.com/baptistedev-fullstack/symfony-junior-nv1/blob/main/docs/docker.md).

## Usage

```bash
docker compose up -d --build --wait
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console doctrine:fixtures:load
```

La première ligne construit l'image si besoin et démarre les deux services. `-d` rend la main, `--build` reconstruit l'image, `--wait` attend que les services soient prêts. La deuxième crée la table. La troisième **vide la base**, puis charge les tâches de démonstration. Le site répond ensuite sur <http://localhost:8080>.

```bash
docker compose ps
docker compose logs app
docker compose exec database psql -U app -d app
docker compose down
docker compose down -v
```

Dans l'ordre : voir les conteneurs, lire le journal du site, ouvrir `psql` dans la base, tout arrêter, tout arrêter en supprimant aussi les volumes, **base de données comprise**.

## Le montage du projet et les volumes anonymes

```yaml
    volumes:
      - .:/app
      - /app/vendor
      # …
      - /app/assets/vendor
      # …
```

La première ligne rend votre dossier visible dans le conteneur : une modification se voit tout de suite. Elle rend aussi lisibles, dans ce conteneur de développement, vos fichiers locaux, `.env.local` et clés de déchiffrement compris ; ils ne sont pas dans l'image, car [.dockerignore](../.dockerignore) les exclut.

Ce montage pose un problème : il **masque** tout ce que l'image avait dans `/app`. Sur un dépôt fraîchement cloné, votre dossier n'a ni `vendor/` ni `assets/vendor/`, car Git les ignore. Sans les deux autres lignes, le site ne trouverait plus ses paquets. L'essai a été fait sans la troisième : l'accueil répond 500.

Ces deux lignes créent des volumes anonymes, remplis à partir de l'image.

### Après un changement d'`importmap.php`

Un volume anonyme se remplit **une seule fois**, à sa création. Tant que le conteneur `app` existe, même arrêté, Docker garde ce volume quand il remplace le conteneur, y compris après une reconstruction de l'image.

Conséquence : `importmap.php` change sur votre machine, par un `git pull` ou par `importmap:update`. Le conteneur existe encore, et vous lancez `docker compose up -d --build`. La nouvelle image contient les nouveaux modules, mais le conteneur garde les anciens. **Aucun message ne le dit.** L'essai a été fait en changeant la version de Turbo : le site servait toujours l'ancienne.

Le remède est `-V`, ou `--renew-anon-volumes`. Cette option recrée les volumes anonymes :

```bash
docker compose up -d --build --wait -V
```

Après un `docker compose down`, le conteneur n'existe plus : le suivant reçoit des volumes neufs, et `-V` n'est pas nécessaire. Il ne gêne pas non plus : dans le doute, ajoutez-le.

Dans les deux cas, les anciens volumes anonymes restent sur le disque, inutilisés : ils prennent de la place, mais ne gênent pas le site.

La base n'est pas touchée : `database_data` est un volume **nommé**. Les tâches étaient toujours là après l'essai.

La même commande règle le même problème pour `vendor/`, après un changement de `composer.lock`.

Autre solution, sans reconstruire : lancer la commande dans le conteneur. Elle écrit directement dans son volume :

```bash
docker compose exec app php bin/console importmap:install
```

## Une image de développement uniquement

**Cette image ne doit jamais être mise en ligne ni publiée.** Le [Dockerfile](../Dockerfile) le rappelle dans ses premières lignes. Les raisons, une par une :

- **Le mode debug est actif** : `APP_ENV=dev` vient de [.env](../.env). Une erreur affiche du code, et le Profiler montre les requêtes de tout le monde.
- **`APP_SECRET` est public.** Il est écrit dans [.env.dev](../.env.dev), donc sur GitHub. C'est une valeur de développement.
- **Le mot de passe de la base l'est aussi** : `!ChangeMe!` est la valeur de la recette Symfony, connue de tous.
- **Le site tourne avec l'utilisateur `root`**, qui a tous les droits. Vérifiez-le avec `docker compose exec app whoami`.
- **Le site répond en HTTP simple**, sans chiffrement.

Ce qui protège la base n'est pas son mot de passe : personne d'autre ne peut la joindre. [compose.override.yaml](../compose.override.yaml) publie son port sur `127.0.0.1` seulement, votre propre machine :

```yaml
    ports:
      - "127.0.0.1::5432"
```

Entre les deux `:`, il n'y a rien : Docker choisit un port libre. Cette commande le donne :

```bash
docker compose port database 5432
```

## Le port 65432 de `.env`

[.env](../.env) contient une adresse qui ne mène nulle part :

```dotenv
DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:65432/app?serverVersion=16&charset=utf8"
```

La recette écrit `5432`, le port habituel de PostgreSQL. Sur une machine de développement, ce port est souvent pris par la base d'**un autre projet**, avec parfois les mêmes identifiants. Un `php bin/console doctrine:fixtures:load` lancé par habitude pourrait la **vider**. Avec `65432`, la commande s'arrête tout de suite :

```text
connection to server at "127.0.0.1", port 65432 failed: Connection refused
```

Les usages normaux ne lisent pas cette adresse :

| Usage | D'où vient l'adresse |
|---|---|
| Le site et les commandes dans le conteneur | `DATABASE_URL` de [compose.yaml](../compose.yaml), avec `database:5432` |
| `symfony console` et `symfony php` sur votre machine | La Symfony CLI, qui demande à Docker le port publié |
| La CI | `DATABASE_URL` de [ci.yml](../.github/workflows/ci.yml) |

Dans `database:5432`, le port est celui du réseau privé des conteneurs. Il ne désigne pas celui de votre machine.

## L'hôte est contrôlé

Le site n'écoute que sur votre machine (`127.0.0.1`). Cela ne suffit pas : votre navigateur est aussi sur votre machine, et il ouvre des pages venues d'ailleurs.

Une page piégée, sur `pirate.example`, peut changer l'adresse de son propre nom pour `127.0.0.1`. Le navigateur croit rester sur `pirate.example`, mais il parle maintenant à votre site, et la page peut lire ses réponses. Cette attaque s'appelle le **DNS rebinding**.

La défense est simple. Le navigateur écrit dans l'en-tête `Host` le nom qu'il croit visiter. Le fichier [.env](../.env) donne la liste des noms acceptés, et Symfony répond par une erreur 400 à tous les autres :

```dotenv
SYMFONY_TRUSTED_HOSTS='^localhost$,^127\.0\.0\.1$'
```

Chaque nom est une expression régulière : `^` marque le début, `$` la fin, et `\.` un vrai point. Sans `^` ni `$`, `localhost.pirate.example` serait accepté. [TrustedHostsTest](../tests/TrustedHostsTest.php) l'essaie.

Pour voir la différence, quand le site tourne :

```bash
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8080/
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: pirate.example' http://127.0.0.1:8080/
```

La seconde commande affiche 400. Pour servir le site sous un autre nom, ajoutez ce nom à la variable.

## Pannes fréquentes

| Symptôme | Cause probable | Solution |
|---|---|---|
| `port is already allocated` | Le port 8080 est déjà pris | Arrêter l'autre programme |
| `relation "task" does not exist` | La migration n'a pas été jouée | `docker compose exec app php bin/console doctrine:migrations:migrate` |
| `database "app_test" does not exist` pendant les tests | La base de test n'est pas créée | Les deux commandes de [base-de-donnees.md](base-de-donnees.md#deux-bases-dans-le-même-postgresql) |
| `Connection refused` sur le port 65432 | `php bin/console` lancé sur votre machine | `symfony console`, ou la commande dans le conteneur |
| Une ancienne version de Turbo, ou une classe introuvable, après une mise à jour | Un volume anonyme périmé | `docker compose up -d --build --wait -V` |
