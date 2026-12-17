# 7. L'accessibilité

## Ce que c'est

Une page **accessible** peut être utilisée par tout le monde, y compris au clavier seul ou avec un **lecteur d'écran**, un logiciel qui lit la page à voix haute.

**ARIA** est un ensemble d'attributs HTML, comme `role` et `aria-checked`. Ils décrivent la page à ces outils. Ils ne changent ni l'apparence ni le comportement.

## Pourquoi ça existe

Un chargement de page ordinaire prévient tout le monde : le lecteur d'écran lit le nouveau titre, et le focus repart du haut.

Quand un script change un morceau de page, rien de tel. Une personne qui voit l'écran remarque la tâche barrée. Une personne aveugle n'entend rien. Une page interactive doit donc faire elle-même deux choses : **dire ce qui a changé** et **garder le focus à un endroit utile**.

## Où le voir dans ce projet

- [templates/task/index.html.twig](../../templates/task/index.html.twig) : les deux zones de message.
- [templates/task/_task.html.twig](../../templates/task/_task.html.twig) : la case et les noms des boutons.
- [templates/task/_list.html.twig](../../templates/task/_list.html.twig) : le titre et le filtre actif.
- [templates/form/theme.html.twig](../../templates/form/theme.html.twig) : les erreurs reliées à leur champ.
- [assets/controllers/focus_controller.js](../../assets/controllers/focus_controller.js) : le focus après une action.
- [assets/styles/app.css](../../assets/styles/app.css) : le contour de l'élément actif.

## Comment lire ce code

### Annoncer un message

```twig
<div class="problem" role="alert" …></div>

<div id="status" role="status">
```

| Rôle | Quand le lecteur d'écran parle | Ici |
|---|---|---|
| `role="status"` | Quand il a fini sa phrase | « Tâche ajoutée. » |
| `role="alert"` | Tout de suite | « Action impossible pour le moment… » |

Ces deux zones sont **toujours présentes, même vides**. Un lecteur d'écran annonce ce qui change dans une zone qu'il connaît déjà. Une zone ajoutée avec son texte risque de rester muette. C'est pourquoi le flux utilise `update` sur `#status`, et non `replace`.

### Garder le focus

| Action | Où va le focus |
|---|---|
| Ajouter | Dans le champ, vide, prêt pour la tâche suivante |
| Cocher | Reste sur la case |
| Cocher dans « À faire » : la ligne disparaît | Sur le titre « Tâches » |
| Supprimer | Sur le titre « Tâches » |
| Modifier | Dans le champ du titre |
| Enregistrer ou Annuler | Sur le lien « Modifier » de la même ligne |
| Saisie refusée | Dans le champ à corriger |
| Filtrer ou trier | En haut de la page : une limite de ce projet |

Un titre ne reçoit pas le focus d'habitude. `tabindex="-1"` permet à un script de l'y placer, sans en faire une étape de plus pour la touche Tab.

### Une case faite avec un bouton

`role="checkbox"` annonce le bouton comme une case à cocher, et `aria-checked` donne son état. Le texte du bouton est le titre de la tâche. Un bouton réagit déjà à la touche Espace, celle qu'on attend pour une case.

ARIA est une promesse : écrire `role="checkbox"` sur un `<div>` ne le rendrait ni actif au clavier, ni cliquable. Partir d'un vrai bouton donne tout cela sans script.

### Des noms qui se comprennent seuls

Une personne aveugle peut parcourir la liste des boutons, hors de leur contexte. Douze fois « Supprimer » ne l'aiderait pas. Le nom complet est donc présent, mais caché à l'écran :

```twig
Supprimer<span class="visually-hidden"> la tâche « {{ task.title }} »</span>
```

Le filtre actif porte `aria-current="true"`. Il est aussi en gras et souligné : l'information ne dépend pas d'une couleur.

### Des erreurs reliées au bon champ

Symfony relie le champ à son message d'erreur avec `aria-describedby`, et le signale par `aria-invalid`. Chaque message commence par « Erreur : ».

Plusieurs lignes peuvent être ouvertes à la fois. Un `id` doit être unique dans la page. Le champ s'appelle donc `edit_title_12`, avec le numéro de la tâche. Avec un `id` commun, cliquer sur le second libellé activait le premier champ.

### Ce qui n'a pas été vérifié

Les essais ont eu lieu dans Chromium, à 375 et 1280 pixels de large. **Aucun vrai lecteur d'écran n'a été utilisé.** On sait que le texte des deux zones change, et que les rôles sont présents. On ne sait pas comment VoiceOver ou NVDA les lisent ici. Firefox, Safari et un vrai téléphone restent aussi à essayer.

## À essayer

Posez la souris, et gardez le clavier.

1. Rechargez la page et appuyez sur Tab. Le focus passe par le champ, « Ajouter », les filtres, les tris, puis chaque ligne : la case, « Modifier », « Supprimer ». Son contour bleu est toujours visible.
2. Cochez une tâche avec Espace. Le focus reste sur la case.
3. Ouvrez « Modifier » avec Entrée, allez jusqu'à « Annuler », appuyez sur Entrée. Le focus revient sur « Modifier ».
4. Filtrez sur « À faire » et cochez une tâche. Dans la console, tapez `document.activeElement` : c'est le titre « Tâches ».
5. Dans Chrome, onglet **Éléments**, sélectionnez une case, puis ouvrez le volet **Accessibilité**. Vous y lisez le rôle, le nom et l'état.
6. Si vous êtes sur macOS, lancez VoiceOver avec Cmd+F5 et refaites le parcours. C'est l'essai qui manque.

## Commandes officielles utilisées

```bash
symfony php bin/phpunit tests/Form/ThemeTest.php tests/Controller/TaskListTest.php
```

Ces tests vérifient les attributs : erreurs reliées, état des cases, noms complets. Ils ne vérifient pas le focus.

À lire aussi : [les zones annoncées, sur MDN](https://developer.mozilla.org/fr/docs/Web/Accessibility/ARIA/Guides/Live_regions) et [le modèle de la case à cocher, du W3C](https://www.w3.org/WAI/ARIA/apg/patterns/checkbox/).

## À retenir

- Une page qui change sans se recharger doit le dire.
- Une zone d'annonce existe avant son premier message.
- Après chaque action, demandez-vous où est le focus.
- ARIA décrit, il ne fait rien : partez d'un élément HTML qui a déjà le bon comportement.
- Des attributs justes ne remplacent pas un essai avec un vrai lecteur d'écran.
