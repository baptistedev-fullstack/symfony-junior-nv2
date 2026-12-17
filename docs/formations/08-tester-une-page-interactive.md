# 8. Tester une page interactive

## Ce que c'est

Une page interactive a deux moitiés. Le serveur reçoit des requêtes et répond du HTML : PHPUnit sait le tester. Le navigateur applique ces réponses, déplace le focus et lance les scripts : PHPUnit ne le voit pas. Ici, cette seconde moitié est contrôlée **à la main**.

## Pourquoi ça existe

Le client de test de Symfony ressemble à un navigateur, mais il n'exécute aucun JavaScript. C'est un avantage pour nous : il teste exactement la version sans script. Pour la version avec Turbo, il suffit d'envoyer le même en-tête que lui et de lire la réponse.

Des outils comme Panther pilotent un vrai navigateur. Ils arrivent à Junior++Nv1.

## Où le voir dans ce projet

- [tests/Controller/TaskActionsTest.php](../../tests/Controller/TaskActionsTest.php) : les actions sans JavaScript.
- [tests/Controller/TaskStreamTest.php](../../tests/Controller/TaskStreamTest.php) : les mêmes, comme Turbo les envoie.
- [tests/Controller/TaskListTest.php](../../tests/Controller/TaskListTest.php) : la page, ses filtres et ses liens.
- [tests/Config/AssetConfigTest.php](../../tests/Config/AssetConfigTest.php) : les scripts annoncés dans la page.
- [src/Controller/TaskController.php](../../src/Controller/TaskController.php) : `denyForgedRequest()`.

## Comment lire ce code

### Une action, deux réponses

Sans Turbo, le test attend un 303, suit la redirection et lit le message :

```php
        $this->assertResponseRedirects('/'.self::VIEW, 303);
        $this->client->followRedirect();
```

Avec Turbo, il ajoute cet en-tête à l'envoi :

```php
    private const TURBO = ['HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html, application/xhtml+xml'];
```

Puis il lit le flux comme une page, avec des sélecteurs CSS :

```php
        $this->assertSame('replace', $crawler->filter('turbo-stream[target=tasks]')->attr('action'));
```

`testStreamShowsTheTitleAsText()` essaie un titre piégé, `</template><b>`. Sans échappement, il fermerait la balise du flux. Twig l'écrit comme du texte.

### Le piège de `#[IsCsrfTokenValid]`

Symfony propose un attribut pour vérifier un jeton CSRF. Il tient en une ligne, et le projet ne l'utilise pas. La raison est écrite au-dessus de `denyForgedRequest()` :

```php
     * Ne pas remplacer par l'attribut #[IsCsrfTokenValid] : il vient de symfony/security-http.
     * Sans SecurityBundle, PHP l'ignore en silence et toutes les requêtes passent.
```

Ce projet n'a pas de connexion, donc pas SecurityBundle. Or PHP ne vérifie pas qu'un attribut existe. La page marcherait, les tests ordinaires passeraient, et un autre site pourrait supprimer nos tâches.

Deux contrôles l'attrapent ici : PHPStan, qui signale une classe absente, et les tests de requête forgée. Retenez la méthode : pour chaque protection, écrivez un test qui **attaque**.

### Simuler une attaque, sans se tromper

```php
    private const FORGED = ['HTTP_SEC_FETCH_SITE' => 'cross-site'];
```

`Sec-Fetch-Site` est l'en-tête par lequel le navigateur dit d'où vient la requête. On pourrait croire qu'une fausse `Origin` suffit. Mais le client de test envoie aussi un `Referer`, l'adresse de la page précédente, qui est la bonne. Symfony s'en contente, la requête passe, et le test ne prouve rien.

### Voir les requêtes de Turbo

Un clic ne recharge plus la page : la barre de debug, en bas, reste celle du premier chargement. Son bloc **Ajax** liste les requêtes envoyées depuis, avec la méthode, le type `fetch`, le statut et la durée. Chaque ligne a un lien vers son profil complet.

### Ce que PHPUnit ne voit pas

- Le focus, et les lignes ouvertes gardées par `focus_controller.js`.
- L'alerte de `problem_controller.js`.
- Le double clic, le bouton « Précédent », le réseau coupé.
- Le blocage d'un fichier par son empreinte.
- Ce qu'un lecteur d'écran dit vraiment.

La couverture ne le montre pas : elle ne compte que les lignes de PHP. On pourrait vider les deux contrôleurs Stimulus sans faire échouer un seul test.

### Le parcours manuel

À refaire après tout changement dans `assets/` ou dans un gabarit de `templates/task/`, en petite largeur (375 pixels) puis en grande (1280) :

| Geste | Résultat attendu |
|---|---|
| Ajouter deux tâches au clavier | Champ vidé, focus dans le champ, message affiché |
| Cocher avec Espace | Focus sur la case, compteur à jour |
| Cocher dans « À faire » | La ligne part, focus sur le titre « Tâches » |
| Modifier, puis Annuler | Focus dans le champ, puis sur « Modifier » |
| Enregistrer trois espaces | Erreur dans la ligne, les autres lignes restent |
| Ajouter trois espaces | Erreur affichée, focus dans le champ |
| Ouvrir une ligne, taper, puis cocher une autre tâche | La ligne reste ouverte avec son texte |
| Filtrer, ajouter, « Précédent », « Suivant » | Filtre gardé, compteur juste |
| Double clic sur « Ajouter » | Une seule tâche |
| Réseau coupé, cocher, puis réseau rétabli | Alerte, puis l'action marche et l'alerte part |
| Réseau coupé, cliquer sur un filtre | Page hors ligne du navigateur |
| Tâche supprimée dans un autre onglet, puis cochée | Liste à jour, « Cette tâche n'existe plus. » |
| JavaScript coupé : les six actions | Même résultat |

Un titre vide est arrêté par le navigateur, avec son propre message : d'où les trois espaces.

Ce parcours a été fait dans Chromium seulement.

## À essayer

1. Lancez les tests des deux réponses :

   ```bash
   docker compose exec app php bin/phpunit tests/Controller
   ```

2. Essayez le piège. Dans `TaskController`, mettez en commentaire la ligne `$this->denyForgedRequest($request);` de `delete()`. Ajoutez ceci au-dessus de son `#[Route]` :

   ```php
   #[\Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid('task')]
   ```

   Supprimez une tâche dans le site : tout semble normal. Lancez ensuite :

   ```bash
   docker compose exec app php bin/phpunit --filter Forged
   docker compose exec app vendor/bin/phpstan analyse
   ```

   Les tests échouent, car la requête forgée est acceptée. PHPStan signale que la classe de l'attribut n'existe pas. Remettez le code d'origine.

3. Cochez une tâche, puis survolez le bloc **Ajax** de la barre de debug. Cliquez sur le lien de la ligne `POST` : le profil de cette requête s'ouvre.
4. Dans l'onglet **Réseau**, choisissez une connexion lente. Cochez deux tâches l'une après l'autre, et regardez les réponses arriver.

## Commandes officielles utilisées

```bash
symfony php bin/phpunit
symfony php bin/phpunit --filter Forged
```

Documentation officielle : [les tests](https://symfony.com/doc/8.2/testing.html), [le Profiler](https://symfony.com/doc/8.2/profiler.html) et [la protection CSRF](https://symfony.com/doc/8.2/security/csrf.html).

## À retenir

- Testez les deux réponses de chaque action : la redirection et le flux.
- Un attribut PHP inconnu est ignoré. Une protection se prouve par un test qui attaque.
- PHPUnit ne voit ni le focus ni les scripts : écrivez le parcours manuel, et refaites-le.
- Une bonne couverture ne dit rien du JavaScript.
