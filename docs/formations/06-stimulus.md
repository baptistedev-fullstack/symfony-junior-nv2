# 6. Stimulus

## Ce que c'est

**Stimulus** est une petite bibliothèque JavaScript. Elle relie du code à des éléments HTML, par des attributs. Elle n'affiche rien elle-même.

| Mot | Sens | Exemple ici |
|---|---|---|
| **Contrôleur** | Une classe JavaScript attachée à un élément. Sans rapport avec un contrôleur Symfony | `data-controller="focus"` |
| **Action** | Le lien entre un événement et une méthode | `turbo:frame-load->focus#restore` |

## Pourquoi ça existe

Turbo remplace des morceaux de page. Un script ordinaire, lancé une fois au chargement, ne verrait pas les nouveaux éléments. Stimulus surveille la page : il démarre un contrôleur quand son élément apparaît, et l'arrête quand il disparaît.

## Où le voir dans ce projet

- [assets/controllers/focus_controller.js](../../assets/controllers/focus_controller.js) : garde le focus et les lignes ouvertes.
- [assets/controllers/problem_controller.js](../../assets/controllers/problem_controller.js) : signale une action qui a échoué.
- [templates/task/index.html.twig](../../templates/task/index.html.twig) : les deux `data-controller` et leurs actions.
- [assets/app.js](../../assets/app.js) : un réglage de Turbo.
- [assets/stimulus_bootstrap.js](../../assets/stimulus_bootstrap.js) : le démarrage de Stimulus.

## Comment lire ce code

### Si peu de JavaScript

Le projet a deux contrôleurs et une ligne de réglage. Turbo fait le reste. Ajouter, cocher ou filtrer n'a demandé aucun script : ce sont des formulaires et des liens.

Les deux contrôleurs corrigent ce que Turbo ne peut pas deviner : où remettre le focus, et quoi dire en cas de panne. S'ils manquaient, toutes les actions marcheraient encore.

### Du nom de fichier à l'attribut

`focus_controller.js` devient `data-controller="focus"`. StimulusBundle charge tout ce qui se trouve dans `assets/controllers/` : rien à déclarer.

Une action se lit de gauche à droite :

```text
turbo:before-stream-render@document->focus#keepState
```

Quand l'événement `turbo:before-stream-render` arrive sur `document`, appelle la méthode `keepState` du contrôleur `focus`. Sans `@document`, Stimulus écoute l'élément qui porte l'attribut.

### `focus` : garder le focus et les brouillons

Le **focus** désigne l'élément actif, celui qui reçoit les touches du clavier. Quand un flux remplace la liste, cet élément est détruit. Le focus est parfois retrouvé par Turbo, si un élément du même `id` revient. Sinon, il part sur `<body>`, et l'utilisateur au clavier repart du haut de la page. De même, une ligne ouverte en modification se refermerait, avec le texte déjà tapé.

`keepState()` agit juste avant le remplacement :

1. Elle note l'élément actif et sa ligne.
2. Elle met de côté les lignes ouvertes.
3. Elle laisse Turbo remplacer la liste.
4. Elle remet les lignes ouvertes à leur place.
5. Elle rend le focus : au même élément, sinon au lien « Modifier » de sa ligne, sinon au titre de la liste.

`markSaved()` marque le formulaire qui vient d'être enregistré. Lui peut se fermer. `restore()` s'occupe de « Annuler », qui ne passe pas par un flux.

Trois choix méritent une explication :

- **Pourquoi juste avant le remplacement, et pas à l'envoi ?** Deux actions rapides reçoivent deux réponses. Un état noté à l'envoi serait déjà dépassé à la seconde.
- **Pourquoi pas `data-turbo-permanent` ?** Cet attribut de Turbo garde un élément en place. Mais Turbo le lit avant d'envoyer `turbo:before-stream-render` : le poser à ce moment arrive trop tard.
- **Pourquoi `preventScroll: true` ?** Donner le focus au titre ferait remonter toute la page. Sur un téléphone, on perdrait sa place dans la liste.

**Une limite** : si la tâche ouverte a disparu de la vue, parce qu'un autre onglet l'a supprimée ou cochée, sa ligne n'a plus de place dans la liste. Le brouillon est perdu, sans message.

### `problem` : dire qu'une action a échoué

Sans ce contrôleur, une coupure de réseau ne montrerait rien. Une erreur 500 remplacerait la page, saisie comprise.

| Méthode | Quand | Effet |
|---|---|---|
| `checkRequest` | Le réseau est coupé | Affiche l'alerte |
| `checkResponse` | Le serveur répond 500 ou plus | Affiche l'alerte, garde la page |
| `leave` | La réponse ne contient pas la frame attendue | Affiche la page reçue, comme la page 404 |
| `clear` | Une nouvelle requête part | Efface l'alerte |
| `start`, `end` | Un envoi commence, puis finit | Tiennent la liste des envois en cours |

La ligne et la saisie restent en place : on peut réessayer.

Le contrôleur ne s'occupe que des **formulaires et des frames**. Pour un lien ordinaire, comme un filtre, il laisse faire le navigateur.

Pourquoi une liste des envois en cours ? Si une autre réponse a remplacé la liste entre-temps, le formulaire n'est plus dans la page. Turbo envoie alors son événement à `<html>`, et on ne sait plus d'où il vient. La liste permet de le reconnaître. Elle est déclarée en haut du fichier, hors de la classe : un changement de filtre remplace la page, donc le contrôleur, et une liste rangée dans le contrôleur serait perdue avec lui.

### Une ligne de réglage

```js
Turbo.config.forms.submitter = 'aria-disabled';
```

Pendant un envoi, Turbo désactive le bouton, et un bouton désactivé perd le focus. Avec `aria-disabled`, il reste actif pour le navigateur, mais Turbo ignore les clics suivants. Le focus est gardé, et un double clic n'ajoute qu'une tâche. Sans JavaScript, cette protection n'existe pas : un double clic **peut** ajouter deux tâches.

## À essayer

1. Ouvrez la console et cochez une tâche. En développement, Stimulus écrit chaque appel : `problem #clear`, `focus #keepState`…
2. Dans [index.html.twig](../../templates/task/index.html.twig), remplacez `data-controller="focus"` par `data-controller="rien"`. Filtrez sur « À faire », ouvrez une ligne avec « Modifier », tapez un texte, puis cochez une autre tâche. Le brouillon disparaît. Tapez `document.activeElement` dans la console : le focus est sur `<body>`. Remettez `focus` et recommencez.
3. Dans [app.js](../../assets/app.js), mettez la dernière ligne en commentaire. Cochez une tâche avec la touche Espace : le focus est perdu. Remettez la ligne.
4. Arrêtez la base, puis cochez une tâche. L'alerte s'affiche et la liste reste :

   ```bash
   docker compose stop database
   docker compose start database
   ```

   Après la seconde commande, attendez quelques secondes et réessayez : l'alerte disparaît.

## Commandes officielles utilisées

```bash
php bin/console make:stimulus-controller focus
```

Elle pose quelques questions et crée le fichier dans `assets/controllers/`. Ne lui ajoutez pas `--no-interaction` : elle échoue. Le résultat a été réécrit.

Documentation officielle : [Stimulus](https://stimulus.hotwired.dev/handbook/introduction), [ses actions](https://stimulus.hotwired.dev/reference/actions), [les événements de Turbo](https://turbo.hotwired.dev/reference/events) et [StimulusBundle](https://symfony.com/bundles/StimulusBundle/current/index.html).

## À retenir

- Un contrôleur Stimulus s'attache à un élément par `data-controller`.
- Une action se lit « événement, puis contrôleur, puis méthode ».
- Le script complète la page. Il ne porte aucune fonction à lui seul.
- Une panne doit se voir, et laisser la saisie en place.
