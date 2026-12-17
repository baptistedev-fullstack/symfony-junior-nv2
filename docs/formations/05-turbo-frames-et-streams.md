# 5. Turbo Frames et Turbo Streams

## Ce que c'est

Une **frame** est une zone de la page, entourée par `<turbo-frame id="…">`. Un lien cliqué dedans ne change que cette zone.

Un **stream**, ou flux, est une réponse du serveur qui contient des ordres : « remplace ceci », « écris cela ». Il peut toucher plusieurs endroits.

## Pourquoi ça existe

Cocher une tâche change trois choses : la ligne, le compteur et le message. Recharger toute la page marche, mais ferme les autres lignes ouvertes et efface une saisie en cours.

L'autre solution courante est une API en JSON, avec un script qui construit le HTML. Il faut alors écrire l'affichage deux fois, une fois en Twig et une fois en JavaScript. Avec Turbo, le serveur envoie du HTML, fait par les mêmes gabarits.

## Où le voir dans ce projet

- [templates/task/_task.html.twig](../../templates/task/_task.html.twig) : une frame par tâche.
- [templates/task/edit.html.twig](../../templates/task/edit.html.twig) : la même frame, avec le formulaire.
- [templates/task/changed.stream.html.twig](../../templates/task/changed.stream.html.twig) : le flux envoyé après une action.
- [src/Controller/TaskController.php](../../src/Controller/TaskController.php) : `changed()` choisit entre flux et redirection.
- [tests/Controller/TaskStreamTest.php](../../tests/Controller/TaskStreamTest.php) : les flux, testés sans navigateur.

## Comment lire ce code

### « Modifier » : une frame

Dans la liste, chaque ligne contient une frame :

```twig
<li id="task-{{ task.id }}">
    <turbo-frame id="task-{{ task.id }}-frame" class="task">
```

Le lien « Modifier » mène à `/taches/{id}/modifier`, une page complète. Cette page contient une frame **avec le même `id`**, autour du formulaire. Turbo demande la page, y cherche cette frame, et jette le reste.

« Annuler » marche de la même façon : il mène à la liste, où la frame contient la ligne normale. Sans JavaScript, les deux liens ouvrent simplement une page.

La frame est dans le `<li>`, et non autour : une liste `<ul>` ne peut contenir que des `<li>`.

### `data-turbo="false"` sur la page de modification

La page `/taches/{id}/modifier` peut aussi être ouverte seule, dans un nouvel onglet. Elle n'a alors pas de liste à mettre à jour : un flux n'aurait aucun effet visible. Sa frame porte donc `data-turbo="false"`, et les envois y restent ordinaires. Dans la liste, Turbo ne prend que le **contenu** de cette frame, sans son attribut.

### Après une action : un flux

```twig
<turbo-stream action="replace" target="tasks">
    <template>{{ include('task/_list.html.twig') }}</template>
</turbo-stream>
<turbo-stream action="update" target="status">
    <template><p class="flash">{{ message }}</p></template>
</turbo-stream>
```

`target` donne l'`id` de l'élément visé. `replace` remplace l'élément entier. `update` ne change que son contenu : `#status` doit rester en place pour être lu par un lecteur d'écran, voir [la fiche 7](07-accessibilite.md#annoncer-un-message).

Après un ajout, un troisième ordre remplace le formulaire par un formulaire vide. Les autres actions n'y touchent pas : elles n'effacent donc pas un titre en cours de saisie.

La liste entière est remplacée, pas une seule ligne. C'est plus simple et toujours juste : le filtre, le tri et le compteur sont recalculés par le serveur.

Turbo propose aussi `method="morph"`, qui ne modifie que les différences. Il a été essayé : un formulaire ouvert dans une frame restait ouvert après « Enregistrer ». Le remplacement simple convient ici.

### Le choix se fait par l'en-tête `Accept`

`Accept` est l'en-tête par lequel un navigateur dit quels formats il comprend. C'est la **négociation de contenu**. Quand Turbo envoie un formulaire, il ajoute le sien :

```text
Accept: text/vnd.turbo-stream.html, text/html, application/xhtml+xml
```

`getPreferredFormat()` lit cet en-tête. Le premier format est un flux : `changed()` en envoie un. Sans Turbo, l'en-tête commence par `text/html`, et la réponse est une redirection.

L'appel à `setRequestFormat()` règle l'en-tête `Content-Type` de la réponse. Sans lui, Turbo prendrait le flux pour une page.

Cet en-tête n'est pas une preuve : n'importe qui peut l'écrire. Les contrôles de sécurité ont donc lieu avant, et valent pour les deux réponses. `testForgedRequestIsRefused()` le vérifie.

### Frame ou flux ?

| Question | Frame | Flux |
|---|---|---|
| Combien d'endroits changent ? | Un seul | Un ou plusieurs |
| Qui choisit l'endroit ? | La page, par l'`id` de la frame | Le serveur, par `target` |
| Que renvoie le serveur ? | Une page ordinaire | Une réponse spéciale |
| Ici | Ouvrir et fermer un formulaire | Ajouter, cocher, enregistrer, supprimer |

Commencez par une frame. Prenez un flux quand un second endroit doit changer.

### La tâche n'existe plus

Léa supprime une tâche dans un onglet. Dans l'autre, la ligne est encore là, et elle la coche. Le serveur répond un flux en **404** : la liste à jour et « Cette tâche n'existe plus. ». Turbo applique un flux quel que soit son statut. Le 404 reste juste pour les journaux et les outils.

Si elle clique sur « Modifier », la réponse est une page 404 : celle du site en production, la page d'exception de Symfony en développement. La frame attendue n'y est pas. Le projet affiche alors cette page en entier, voir [la fiche 6](06-stimulus.md#problem--dire-quune-action-a-échoué).

### Quand deux réponses se croisent

Chaque réponse contient la liste telle que le serveur la voyait à ce moment. Quatre situations peuvent donc surprendre, surtout sur un réseau lent :

- Deux réponses arrivent dans le désordre, ou une réponse lente arrive après un changement de filtre. La liste affichée peut être fausse jusqu'à l'action suivante. **La base, elle, est juste.**
- **Changer de filtre pendant un ajout lent fait perdre sa réponse** : ni message ni alerte. La tâche a pu être ajoutée ou non : vérifiez la liste avant de recommencer.
- On tape dans « Ajouter » pendant que l'ajout précédent attend sa réponse. Cette frappe est effacée avec l'ancien formulaire.
- On clique sur « Modifier » et la liste est remplacée au même moment. La ligne reste fermée : il faut cliquer de nouveau.

Ces limites sont acceptées à ce niveau. Les corriger demanderait de numéroter les réponses ou de bloquer la page.

## À essayer

1. Dans l'onglet **Réseau**, cliquez sur « Modifier ». La requête porte l'en-tête `Turbo-Frame`, et la réponse est une page entière. L'adresse du navigateur n'a pas changé.
2. Cochez une tâche et lisez la réponse : vous y voyez les deux `<turbo-stream>`.
3. Demandez les deux réponses vous-même. Remplacez `12` par un vrai numéro, visible dans le code source (`id="toggle-12"`) :

   ```bash
   curl -i -H 'Origin: http://localhost:8080' -d 'done=1&_csrf_token=csrf-token' http://localhost:8080/taches/12/etat
   curl -i -H 'Accept: text/vnd.turbo-stream.html' -H 'Origin: http://localhost:8080' -d 'done=1&_csrf_token=csrf-token' http://localhost:8080/taches/12/etat
   ```

   La première répond 303, la seconde 200 avec un flux. `csrf-token` n'est pas un secret : c'est une valeur fixe, et c'est l'origine qui compte.

4. Ouvrez la liste dans deux onglets. Supprimez une tâche dans l'un, cochez-la dans l'autre.

## Commandes officielles utilisées

```bash
symfony php bin/phpunit tests/Controller/TaskStreamTest.php
```

Documentation officielle : [Turbo Frames](https://turbo.hotwired.dev/handbook/frames), [Turbo Streams](https://turbo.hotwired.dev/handbook/streams) et [UX Turbo](https://symfony.com/bundles/ux-turbo/current/index.html).

## À retenir

- Une frame remplace une zone. Un flux en remplace plusieurs.
- Le serveur envoie du HTML fait par les mêmes gabarits que la page.
- `Accept` choisit la forme de la réponse, jamais les droits.
- Une frame est retrouvée par son `id` : il doit être le même dans les deux pages.
