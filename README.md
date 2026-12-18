# Symfony Junior Nv2 : liste de tâches interactive

Septième niveau du parcours de formation Symfony, et deuxième du palier Junior. Le projet est une liste de tâches : on ajoute, on coche, on modifie, on supprime, on filtre et on trie, sans recharger la page.

Le but n'est pas la liste elle-même, mais de comprendre comment rendre une page interactive **sans la rendre fragile**. Coupez JavaScript : tout marche encore. Trois outils servent à cela. **AssetMapper** apporte les scripts dans la page. **Turbo** remplace des morceaux de page avec du HTML venu du serveur. **Stimulus** relie un peu de JavaScript à des éléments HTML. Aucun outil Node n'est nécessaire.

Ce dépôt se lit : le code d'un côté, la documentation de l'autre. Commencez par [le guide de formation](docs/formations/index.md).

## Prérequis

- Avoir suivi le [niveau précédent](https://github.com/baptistedev-fullstack/symfony-junior-nv1), ou connaître les routes, Twig, Doctrine, les formulaires et les tests de Symfony : ils ne sont pas réexpliqués ici.
- Docker avec Docker Compose. C'est tout ce qu'il faut pour la première façon de démarrer.
- Pour la seconde façon : PHP 8.5.12 ou plus avec les extensions `intl` et `pdo_pgsql`, Composer et la [Symfony CLI](https://symfony.com/download). Docker reste nécessaire pour la base.

## Démarrage avec Docker

```bash
docker compose up -d --build --wait
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console doctrine:fixtures:load
```

La première commande construit l'image et démarre deux conteneurs : `app`, le site, et `database`, PostgreSQL 16. `--wait` attend que les deux soient prêts. La deuxième crée la table des tâches. La troisième charge douze tâches de démonstration.

**`doctrine:fixtures:load` vide la base avant de la remplir.** Les deux dernières commandes demandent une confirmation, à laquelle on répond `yes`.

Ouvrez ensuite <http://localhost:8080>. Le site et la base ne sont accessibles que depuis votre machine.

Les tests utilisent une base à part, `app_test`, à créer une fois :

```bash
docker compose exec app php bin/console doctrine:database:create --env=test
docker compose exec app php bin/console doctrine:migrations:migrate --env=test
docker compose exec app php bin/phpunit
```

Pour tout arrêter :

```bash
docker compose down
```

Les tâches sont gardées pour la prochaine fois. `docker compose down -v` supprime aussi les données.

Si `importmap.php` ou `composer.lock` a changé depuis la dernière fois, démarrez avec `docker compose up -d --build --wait -V`. Sans `-V`, les anciens paquets restent, sans message, si les conteneurs existent encore : voir [docker.md](docs/docker.md#après-un-changement-dimportmapphp).

## Démarrage avec la Symfony CLI

Ici, PHP tourne sur votre machine, et Docker ne sert qu'à la base :

```bash
composer install
docker compose up -d --wait database
symfony console doctrine:migrations:migrate
symfony console doctrine:fixtures:load
symfony serve -d
```

`composer install` télécharge aussi Turbo et Stimulus. Le site répond sur <https://127.0.0.1:8000>. Cette adresse est en HTTPS : si votre navigateur se méfie du certificat, suivez [la documentation de la Symfony CLI](https://symfony.com/doc/8.2/setup/symfony_cli.html).

Les tests :

```bash
symfony console doctrine:database:create --env=test --if-not-exists
symfony console doctrine:migrations:migrate --env=test
symfony php bin/phpunit
```

Et pour tout arrêter :

```bash
symfony server:stop
docker compose down
```

Écrivez toujours `symfony console` et `symfony php`, jamais `php bin/console` ni `php bin/phpunit` seuls, dès qu'une commande utilise la base. La Symfony CLI trouve le port que Docker a choisi. Sans elle, l'adresse vient de [.env](.env), dont le port est [volontairement inutilisé](docs/docker.md#le-port-65432-de-env) : la commande échoue. Ne la « réparez » pas en écrivant `5432` : ce port appartient souvent à la base d'un autre projet, et `doctrine:fixtures:load` la viderait.

## Ce que fait le site

| Adresse | Méthode | Résultat |
|---|---|---|
| `/` | `GET` | La liste, avec le formulaire d'ajout |
| `/` | `POST` | Ajouter une tâche |
| `/taches/{id}/etat` | `POST` | Marquer une tâche comme terminée ou à refaire |
| `/taches/{id}/modifier` | `GET`, `POST` | Changer le titre |
| `/taches/{id}/supprimer` | `POST` | Supprimer la tâche |

Toutes acceptent deux paramètres dans l'adresse, gardés d'une action à l'autre :

| Paramètre | Valeurs |
|---|---|
| `etat` | `toutes`, `a-faire`, `terminees` |
| `tri` | `recentes`, `titre` |

Après une action, la réponse a deux formes : une redirection pour un navigateur sans JavaScript, des morceaux de page pour Turbo. Voir [la fiche 5](docs/formations/05-turbo-frames-et-streams.md#le-choix-se-fait-par-len-tête-accept).

## Les contrôles de qualité

```bash
symfony php bin/phpunit
php bin/console cache:warmup
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer check
php bin/console importmap:audit
```

Dans l'ordre : lancer les tests, mettre à jour le cache que PHPStan lit, chercher des erreurs dans le code sans l'exécuter, vérifier la mise en forme, chercher des failles connues dans les paquets JavaScript. Les commandes écrites sans `symfony` n'utilisent pas la base.

La couverture demande l'extension `pcov`, présente dans l'image Docker :

```bash
docker compose exec app php bin/phpunit --coverage-clover var/coverage/clover.xml
docker compose exec app php tests/verifier-couverture.php var/coverage/clover.xml 90
```

Le comportement dans le navigateur se contrôle à la main, avec [ce parcours](docs/formations/08-tester-une-page-interactive.md#le-parcours-manuel).

## Limites connues

Elles sont assumées à ce niveau.

**Ce que le projet ne fait pas :**

- **La liste est commune à tous les visiteurs.** Il n'y a ni compte ni connexion : c'était le sujet de Junior-Nv1.
- **Rien ne se met à jour entre deux navigateurs.** Un changement fait ailleurs apparaît à l'action suivante, ou au rechargement. Les mises à jour en direct arrivent à Junior++Nv4.
- **Pas de pagination** : toutes les tâches sont affichées.

**Avec JavaScript :**

- **Après un filtre ou un tri, le focus repart en haut de la page**, et une ligne ouverte en modification se ferme. Voir [la fiche 4](docs/formations/04-turbo-drive.md#ce-que-drive-ne-fait-pas).
- **Si des réponses arrivent dans le désordre**, ou si une réponse lente arrive après un changement de filtre, la liste affichée peut être fausse jusqu'à l'action suivante. La base reste juste.
- **Changer de filtre pendant un ajout lent fait perdre sa réponse** : ni message ni alerte. La tâche a pu être ajoutée ou non : vérifiez la liste avant de recommencer.
- **Ce qu'on tape dans « Ajouter » pendant une réponse lente est effacé.**
- **Un clic sur « Modifier » est perdu** si la liste est remplacée au même moment. Voir [la fiche 5](docs/formations/05-turbo-frames-et-streams.md#quand-deux-réponses-se-croisent) pour ces quatre cas.
- **Un brouillon est perdu sans message** si la tâche ouverte a disparu de la vue, supprimée ou cochée dans un autre onglet. Voir [la fiche 6](docs/formations/06-stimulus.md#focus--garder-le-focus-et-les-brouillons).

**Sans JavaScript :**

- **Un double clic sur « Ajouter » peut créer deux tâches.**

**Les essais :**

- **Le comportement du JavaScript est contrôlé à la main**, jusqu'à l'arrivée de Panther, un outil qui pilote un vrai navigateur, à Junior++Nv1.
- **Seul Chromium a été essayé, sans vrai lecteur d'écran.** Voir [la fiche 7](docs/formations/07-accessibilite.md#ce-qui-na-pas-été-vérifié).

**L'image Docker de ce dépôt sert uniquement au développement.** Elle ne doit être ni mise en ligne ni publiée : le mode debug est actif, le site tourne avec l'utilisateur `root`, et le mot de passe de la base, `!ChangeMe!`, est une valeur publique. Les raisons sont dans [docs/docker.md](docs/docker.md#une-image-de-développement-uniquement).

## Documentation

| Document | Contenu |
|---|---|
| [docs/formations/index.md](docs/formations/index.md) | L'ordre de lecture et le parcours du code |
| [1. L'amélioration progressive](docs/formations/01-amelioration-progressive.md) | Le HTML d'abord, le script ensuite |
| [2. AssetMapper](docs/formations/02-assetmapper.md) | Servir des modules JavaScript sans Node |
| [3. Des dépendances JavaScript plus sûres](docs/formations/03-dependances-javascript-sures.md) | L'audit, le délai et les empreintes |
| [4. Turbo Drive](docs/formations/04-turbo-drive.md) | Changer de page sans tout recharger |
| [5. Turbo Frames et Turbo Streams](docs/formations/05-turbo-frames-et-streams.md) | Remplacer une zone, ou plusieurs |
| [6. Stimulus](docs/formations/06-stimulus.md) | Les deux contrôleurs du projet |
| [7. L'accessibilité](docs/formations/07-accessibilite.md) | Le focus, les annonces et le clavier |
| [8. Tester une page interactive](docs/formations/08-tester-une-page-interactive.md) | Ce que PHPUnit voit, et le parcours manuel |
| [docs/base-de-donnees.md](docs/base-de-donnees.md) | La table `task`, et le tri français |
| [docs/arborescence.md](docs/arborescence.md) | Chaque dossier et fichier du projet |
| [docs/versions.md](docs/versions.md) | PHP, Symfony, Turbo, Stimulus et chaque paquet |
| [docs/docker.md](docs/docker.md) | Les deux conteneurs et leurs volumes |
| [docs/ci-cd.md](docs/ci-cd.md) | Chaque étape de la CI |

## Navigation dans le parcours

- Niveau précédent : [symfony-junior-nv1](https://github.com/baptistedev-fullstack/symfony-junior-nv1).
- Niveau suivant : [symfony-junior-nv3](https://github.com/baptistedev-fullstack/symfony-junior-nv3) : prise de rendez-vous avec emails en arrière-plan.

## Licence

MIT, voir [LICENSE](LICENSE).
