# 3. Des dépendances JavaScript plus sûres

## Ce que c'est

Turbo et Stimulus sont écrits par d'autres. Leur code s'exécute pourtant dans la page de nos visiteurs, avec les mêmes pouvoirs que le nôtre. Ce projet pose trois contrôles :

| Contrôle | Question |
|---|---|
| `importmap:audit` | Cette version a-t-elle une faille connue ? |
| Un délai d'une semaine | Cette version est-elle trop récente pour qu'on s'y fie ? |
| Une empreinte d'intégrité | Le navigateur a-t-il reçu exactement le fichier prévu ? |

## Pourquoi ça existe

Il arrive qu'un pirate vole le compte d'un auteur et publie une version piégée d'un paquet connu. Elle est souvent repérée et retirée en quelques jours. Les projets qui se mettent à jour dans l'heure sont les premiers touchés.

Composer ne connaît pas ces paquets : `composer audit` n'en dit rien. Il faut un contrôle à part.

## Où le voir dans ce projet

- [config/packages/asset_mapper.yaml](../../config/packages/asset_mapper.yaml) : le délai et les empreintes.
- [importmap.php](../../importmap.php) : une version exacte par paquet.
- [.github/workflows/ci.yml](../../.github/workflows/ci.yml) : l'audit à chaque changement.
- [tests/Config/AssetConfigTest.php](../../tests/Config/AssetConfigTest.php) : les empreintes, le délai, et aucun script venu d'un autre site.
- [tests/verifier-postgresql.sh](../../tests/verifier-postgresql.sh) : chaque fichier servi correspond à son empreinte.

## Comment lire ce code

### Chercher les failles connues

```bash
docker compose exec app php bin/console importmap:audit
```

La commande compare `importmap.php` à une base publique de failles. Elle échoue si elle en trouve une, et la CI échoue avec elle. Avec Turbo 8.0.10, elle signale une faille : des réponses pouvaient remettre en place un ancien cookie de session. Elle est corrigée depuis la version 8.0.21.

### Attendre une semaine

```yaml
    # Une semaine, en secondes : une version piégée est souvent repérée et retirée avant.
    minimum_release_age: 604800
```

`importmap:outdated` et `importmap:update` ne proposent alors que des versions publiées depuis au moins une semaine. `importmap:outdated` montre les plus récentes à part, dans la colonne `Withheld` (« retenue »).

**Le délai ne protège que ces deux commandes.** `importmap:require` installe la dernière version, même publiée il y a une heure. Regardez sa date avant d'ajouter un paquet.

Ce délai retarde aussi une vraie correction. Si l'audit signale une faille grave et que le correctif est tout neuf, demandez la version voulue : `importmap:require "@hotwired/turbo@8.0.23"`, par exemple.

### Vérifier le fichier reçu

```yaml
    importmap_integrity_algorithms: [sha384]
```

AssetMapper calcule une **empreinte** de chaque script, une courte valeur qui change si un seul caractère change. Il l'écrit dans la page. Le navigateur la recalcule sur le fichier reçu. Si les deux diffèrent, il bloque le fichier.

L'empreinte du nom de fichier sert au cache. Celle-ci sert à la sécurité. Les deux viennent du contenu.

L'essai a été fait avec un fichier Turbo modifié : il est bloqué, et la page continue de marcher sans JavaScript. C'est [l'amélioration progressive](01-amelioration-progressive.md) qui le permet.

### Ce que cela bloque, et ne bloque pas

| Situation | Bloquée ? |
|---|---|
| Un fichier modifié sur le serveur après la compilation, ou en route | Oui, par l'empreinte |
| Une version avec une faille publiée | Oui en CI, par l'audit |
| Une mise à jour vers une version piégée d'hier | Oui, par le délai |
| Une version piégée que personne n'a encore signalée, vieille de plus d'une semaine | **Non** |
| Un paquet déjà piégé quand on le télécharge | **Non** : l'empreinte est calculée sur le fichier reçu, piégé ou non |
| Une page HTML modifiée en route | **Non** : l'empreinte est écrite dans la page. C'est HTTPS qui protège la page |

## À essayer

1. Dans [importmap.php](../../importmap.php), remplacez `8.0.23` par `8.0.10`. Lancez `importmap:audit` : la commande affiche la faille et la version qui la corrige. Lancez `importmap:outdated` : elle propose 8.0.23 ou plus. Remettez `8.0.23`.
2. Faites bloquer un fichier. Compilez les assets :

   ```bash
   docker compose exec -e APP_ENV=prod -e APP_DEBUG=0 app php bin/console cache:clear
   docker compose exec -e APP_ENV=prod -e APP_DEBUG=0 app php bin/console asset-map:compile
   ```

   Ouvrez le fichier `turbo.index-….js` dans `public/assets/vendor/@hotwired/turbo/`. Ajoutez `// modifié` sur une nouvelle ligne, à la fin. Ouvrez la console du navigateur, puis rechargez le site **sans le cache** : Ctrl+Maj+R, ou Cmd+Maj+R sur macOS. Un rechargement ordinaire ne montrerait rien. Le nom du fichier n'a pas changé, et Symfony a dit au navigateur de garder sa copie une semaine sans la redemander (`max-age=604800, immutable`). La console dit « Failed to find a valid digest in the 'integrity' attribute ». Ajoutez une tâche : cela marche encore, avec un rechargement complet.

   Supprimez ensuite les fichiers compilés :

   ```bash
   docker compose exec app rm -r public/assets var/assets
   ```

## Commandes officielles utilisées

```bash
php bin/console importmap:audit
php bin/console importmap:outdated
php bin/console importmap:update
```

La troisième modifie `importmap.php`. Relisez le changement et relancez les tests avant de le garder.

Documentation officielle : [AssetMapper](https://symfony.com/doc/8.2/frontend/asset_mapper.html). À lire aussi : [l'intégrité des sous-ressources, sur MDN](https://developer.mozilla.org/fr/docs/Web/Security/Subresource_Integrity).

## À retenir

- Un script tiers a tous les pouvoirs de la page : il mérite les mêmes contrôles qu'un paquet PHP.
- L'audit ne trouve que les failles déjà publiées.
- Le délai vaut pour les mises à jour, pas pour `importmap:require`.
- L'empreinte prouve que le fichier n'a pas changé depuis son calcul. Elle ne prouve pas qu'il était sain.
