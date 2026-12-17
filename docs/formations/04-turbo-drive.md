# 4. Turbo Drive

## Ce que c'est

**Turbo** est une bibliothèque JavaScript qui accélère un site fait de pages HTML ordinaires. Elle a trois parties :

| Partie | Ce qu'elle remplace |
|---|---|
| **Turbo Drive** | La page entière, sans rechargement |
| **Turbo Frames** | Une zone de la page |
| **Turbo Streams** | Plusieurs endroits à la fois |

Cette fiche parle de la première. [La fiche 5](05-turbo-frames-et-streams.md) traite les deux autres.

## Pourquoi ça existe

Quand on clique sur un lien, le navigateur jette tout : la page, les styles, les scripts. Puis il recommence avec la page suivante, souvent presque identique.

Turbo Drive intercepte le clic. Il demande la page avec `fetch()`, la fonction du navigateur qui envoie une requête depuis un script. Puis il remplace le contenu de `<body>`. Les scripts et les styles restent en place. Le serveur, lui, répond la même page HTML que d'habitude.

## Où le voir dans ce projet

- [assets/app.js](../../assets/app.js) : importer Turbo suffit à activer Drive.
- [templates/base.html.twig](../../templates/base.html.twig) : deux réglages, dans des balises `<meta>`.
- [templates/task/_list.html.twig](../../templates/task/_list.html.twig) : les filtres et les tris, que Drive suit.
- [src/Controller/TaskController.php](../../src/Controller/TaskController.php) : les statuts 303, 422 et 404.

## Comment lire ce code

### Aucun code pour les filtres

Les filtres sont des liens ordinaires :

```twig
<a href="{{ path('app_task_index', view.query|merge({etat: filter.value})) }}"
```

Drive les suit sans autre réglage. L'adresse change dans la barre du navigateur : un filtre peut donc être mis en favori ou partagé.

Une autre solution serait de placer la liste dans une zone remplacée seule. Elle a été essayée. Le formulaire « Ajouter », resté hors de la zone, gardait l'ancien filtre. Et le bouton « Précédent » montrait un ancien compteur. De simples liens évitent les deux défauts.

### Pourquoi 303 et 422

Turbo lit le statut de la réponse à un formulaire pour savoir quoi faire :

| Réponse | Sens | Ce que fait Turbo |
|---|---|---|
| **303** | C'est fait, allez voir cette adresse | Il suit la redirection et affiche la page |
| **422** | La saisie est refusée | Il affiche la page reçue, avec ses erreurs |
| 200 avec une page HTML | Ambigu | Il refuse : « Form responses must redirect to another location » |
| 200 avec un flux Turbo | Voici les morceaux à remplacer | Il les applique |

Pourquoi refuser le 200 ? Sans Turbo, une page affichée en réponse à un `POST` pose déjà un problème : la recharger renvoie le formulaire. Le 303 l'évite.

Dans ce projet, `changed()` envoie le 303 au navigateur sans JavaScript, et un flux à Turbo. Le 422 sert aux deux. Vous ne le trouverez pas dans le contrôleur : `render()` le choisit seul quand on lui passe un formulaire envoyé et invalide.

### Le bouton « Précédent »

Turbo garde une copie des pages quittées pour les remontrer vite. Ici, cette copie serait fausse : après un ajout, elle afficherait l'ancien compteur. Cette ligne demande de ne pas la garder :

```twig
<meta name="turbo-cache-control" content="no-cache">
```

« Précédent » redemande alors la page au serveur. Le compteur est juste, au prix d'une requête.

### Pas de chargement au survol

Par défaut, Turbo charge une page dès que la souris passe sur son lien. `<meta name="turbo-prefetch" content="false">` l'interdit. Sinon, un simple survol enverrait une requête, et effacerait l'alerte affichée après une panne.

### Hors ligne, un lien reste un lien

Si le réseau est coupé quand on clique sur un filtre, la page d'erreur du navigateur s'affiche, comme sans Turbo. Le projet n'ajoute rien pour ce cas. L'alerte « Action impossible pour le moment » ne concerne que les formulaires et les frames, voir [la fiche 6](06-stimulus.md#problem--dire-quune-action-a-échoué).

### Ce que Drive ne fait pas

Après un filtre ou un tri, le focus repart en haut de la page, comme après un chargement ordinaire. Au clavier, il faut traverser de nouveau le formulaire. C'est une limite de ce projet.

C'est aussi une nouvelle liste : une ligne ouverte avec « Modifier » se ferme, et le texte non enregistré est perdu. Les lignes ouvertes ne sont gardées qu'après une action sur une tâche, voir [la fiche 6](06-stimulus.md#focus--garder-le-focus-et-les-brouillons).

## À essayer

1. Ouvrez la console du navigateur et posez un témoin :

   ```js
   window.temoin = 'encore là'
   ```

   Cliquez sur **À faire**, puis tapez `window.temoin`. La valeur est là : la page n'a pas été rechargée. Appuyez sur F5 : elle a disparu.

2. Dans l'onglet **Réseau**, cliquez sur un filtre. La requête est de type `fetch`, et sa réponse est une page HTML complète.
3. Cliquez sur **À faire**, ajoutez une tâche, puis revenez en arrière. Le compteur est à jour, et une nouvelle requête est partie.
4. Envoyez trois espaces dans « Nouvelle tâche ». L'onglet Réseau montre le statut 422, et la page affiche « Écrivez une tâche. ».

## Commandes officielles utilisées

```bash
composer require symfony/ux-turbo
```

Elle ajoute Turbo à `importmap.php` et l'intégration de Symfony.

Documentation officielle : [Turbo Drive](https://turbo.hotwired.dev/handbook/drive) et [UX Turbo](https://symfony.com/bundles/ux-turbo/current/index.html).

## À retenir

- Turbo Drive remplace le contenu de la page au lieu de tout recharger. Le serveur ne change pas.
- Formulaire accepté : 303. Formulaire refusé : 422.
- Une copie gardée pour « Précédent » peut être fausse : on peut l'interdire.
- Un lien ordinaire garde l'adresse, l'historique et les favoris.
