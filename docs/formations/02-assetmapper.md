# 2. AssetMapper

## Ce que c'est

Un **asset** est un fichier que le navigateur télécharge en plus de la page : script, feuille de style, image. **AssetMapper** est le composant de Symfony qui les sert. Il donne à chacun une adresse unique et relie les scripts entre eux, sans outil Node.

## Pourquoi ça existe

Un navigateur sait lire du JavaScript découpé en **modules**, des fichiers qui s'importent les uns les autres. Deux problèmes restent :

- `import * as Turbo from '@hotwired/turbo'` ne dit pas où se trouve le fichier.
- Le navigateur garde les fichiers en mémoire. Après une correction, il peut servir l'ancienne version.

AssetMapper répond au premier par une **importmap**, et au second par une **empreinte** dans le nom du fichier.

## Où le voir dans ce projet

- [importmap.php](../../importmap.php) : les modules, et la version de ceux qui viennent d'ailleurs.
- [assets/app.js](../../assets/app.js) : le point d'entrée, le premier script lancé.
- [templates/base.html.twig](../../templates/base.html.twig) : `{{ importmap('app') }}`.
- [config/packages/asset_mapper.yaml](../../config/packages/asset_mapper.yaml) : les réglages.
- [tests/Config/AssetConfigTest.php](../../tests/Config/AssetConfigTest.php) : ce que la page annonce vraiment.

## Comment lire ce code

### L'importmap, un carnet d'adresses

`importmap.php` contient quatre lignes utiles :

```php
    '@hotwired/stimulus' => ['version' => '3.2.2'],
    '@hotwired/turbo' => ['version' => '8.0.23'],
    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
    'app' => ['path' => './assets/app.js', 'entrypoint' => true],
```

`version` désigne un paquet à télécharger. `path` désigne un fichier déjà présent. Dans la page, `importmap('app')` écrit un carnet d'adresses que le navigateur sait lire. En voici un extrait :

```json
"imports": {
    "app": "/assets/app-JRhG8oi.js",
    "@hotwired/turbo": "/assets/vendor/@hotwired/turbo/turbo.index-J4AkTcK.js"
}
```

Quand un script importe `@hotwired/turbo`, le navigateur cherche ce nom dans la liste. La même fonction ajoute la feuille de style importée par `app.js`, sous forme de balise `<link>`.

### L'empreinte dans le nom

`JRhG8oi` est calculé à partir du contenu. Si le contenu change, le nom change, et le navigateur télécharge le nouveau fichier. Si rien ne change, il garde sa copie sans risque.

### Les modules téléchargés

`importmap:install` télécharge les paquets dans `assets/vendor/`. Git ignore ce dossier, comme `vendor/`. `composer install` lance la commande pour vous : elle figure dans les `auto-scripts` de [composer.json](../../composer.json). Le navigateur du visiteur, lui, ne reçoit que des fichiers de notre site.

Par défaut, AssetMapper fait aussi charger un script de secours aux anciens navigateurs, depuis `ga.jspm.io`. `importmap_polyfill: false` le retire. Ces navigateurs gardent la version sans JavaScript, qui est complète.

### Développement et production

| | Développement | Production |
|---|---|---|
| Qui sert `/assets/…` | Symfony, à chaque demande | Le serveur web, sans PHP |
| D'où viennent les fichiers | `assets/` et les paquets | `public/assets/`, rempli par `asset-map:compile` |
| Après une modification | Visible tout de suite | Il faut compiler de nouveau |
| Un import introuvable | Erreur | Un simple avertissement, par défaut |

La dernière ligne est un piège : la compilation réussirait avec un script cassé. Le projet change donc ce réglage :

```yaml
when@prod:
    asset_mapper:
        # Un import vers un fichier introuvable fait échouer asset-map:compile, au lieu d'un simple avertissement.
        missing_import_mode: strict
```

La CI compile à chaque changement, voir [ci-cd.md](../ci-cd.md#la-compilation-des-assets).

### Compiler sur sa machine

On n'en a pas besoin pour développer. Si vous essayez, sachez trois choses :

- En mode debug, Symfony 8.2 ignore le résultat de la compilation et repart des sources. Vos modifications restent donc visibles.
- Le serveur web, lui, sert un fichier de `public/assets/` s'il porte exactement le nom demandé. Supprimez `public/assets/` et `var/assets/` après l'essai.
- En production, Symfony garde chaque asset en cache sans vérifier s'il a changé. Lancez `cache:clear` avant de compiler, sinon une seconde compilation peut reprendre un ancien résultat.

### Dans Docker, les anciens modules peuvent rester

Le conteneur garde ses modules dans un volume à part. Si `importmap.php` change alors que ce conteneur existe encore, par exemple après un `git pull`, `docker compose up -d --build` **garde les anciens modules, sans message**. Il faut ajouter `-V` :

```bash
docker compose up -d --build --wait -V
```

La raison est dans [docker.md](../docker.md#après-un-changement-dimportmapphp).

### Et un bundler ?

Un **bundler**, comme Vite ou Webpack, rassemble les scripts en quelques gros fichiers. Il demande Node.

| | AssetMapper | Bundler |
|---|---|---|
| Outils à installer | Aucun | Node et ses paquets |
| Étape de construction en développement | Aucune | Oui |
| Fichiers envoyés | Un par module | Quelques-uns, regroupés |
| TypeScript, JSX, fichiers `.vue` | Pas directement | Oui |
| Suppression du code inutilisé | Non | Oui |

Dix petits fichiers JavaScript suffisent ici. Un grand projet en React ou en Vue choisirait un bundler.

## À essayer

1. Affichez le code source de <http://localhost:8080>. Cherchez `importmap`, puis les deux parties `imports` et `integrity`.
2. Listez les fichiers connus :

   ```bash
   docker compose exec app php bin/console debug:asset-map
   ```

3. Changez une couleur dans [app.css](../../assets/styles/app.css) et rechargez le code source. Le nom `app-….css` a changé. Annulez votre modification : l'ancien nom revient.
4. Ajoutez un paquet, regardez la ligne apparue dans `importmap.php`, puis retirez-le :

   ```bash
   docker compose exec app php bin/console importmap:require canvas-confetti
   docker compose exec app php bin/console importmap:remove canvas-confetti
   ```

5. Compilez comme en production, regardez `public/assets/`, puis nettoyez :

   ```bash
   docker compose exec -e APP_ENV=prod -e APP_DEBUG=0 app php bin/console cache:clear
   docker compose exec -e APP_ENV=prod -e APP_DEBUG=0 app php bin/console asset-map:compile
   docker compose exec app rm -r public/assets var/assets
   ```

## Commandes officielles utilisées

```bash
composer require symfony/asset-mapper symfony/stimulus-bundle symfony/ux-turbo
php bin/console importmap:install
php bin/console debug:asset-map
```

La première crée `importmap.php`, le dossier `assets/` et la configuration. Elle ajoute aussi `importmap('app')` dans `base.html.twig`. Les deux autres n'utilisent pas la base : elles s'écrivent sans `symfony` devant.

Documentation officielle : [AssetMapper](https://symfony.com/doc/8.2/frontend/asset_mapper.html). À lire aussi : [l'importmap, sur MDN](https://developer.mozilla.org/fr/docs/Web/HTML/Reference/Elements/script/type/importmap).

## À retenir

- L'importmap relie un nom de module à une adresse.
- L'empreinte dans le nom évite de servir une ancienne version.
- En développement, rien à compiler. En production, `asset-map:compile`.
- `missing_import_mode: strict` fait échouer la compilation au lieu de publier un script cassé.
- Après un changement d'`importmap.php`, Docker a besoin de `-V`.
