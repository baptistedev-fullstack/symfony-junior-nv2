# 1. L'amélioration progressive

## Ce que c'est

L'**amélioration progressive** est une façon de construire une page : d'abord une page HTML qui marche seule, ensuite du JavaScript qui la rend plus agréable. Le script ajoute du confort. Il n'ajoute aucune fonction.

Ici, la liste de tâches permet six actions : ajouter, cocher, modifier, supprimer, filtrer et trier. Toutes marchent sans JavaScript.

| | Sans JavaScript | Avec JavaScript |
|---|---|---|
| Cocher une tâche | Le navigateur envoie un formulaire, puis charge une page entière | Seule la liste est remplacée |
| Filtrer | Le navigateur suit un lien | Le contenu change, sans rechargement complet |
| Message de réussite | Affiché | Affiché, et annoncé par un lecteur d'écran |
| Adresses et contrôleurs | Les mêmes | Les mêmes |

## Pourquoi ça existe

Un script peut manquer pour bien des raisons : réseau coupé au mauvais moment, navigateur ancien, extension qui bloque, erreur dans le code. Si un bouton n'existe que par le script, il ne fait alors plus rien, sans explication.

Commencer par le HTML a un second avantage : les formulaires et les liens savent déjà faire beaucoup. Le clavier, l'historique et la validation des champs viennent avec le navigateur.

## Où le voir dans ce projet

- [templates/task/_task.html.twig](../../templates/task/_task.html.twig) : une ligne, faite de deux formulaires et d'un lien.
- [templates/task/_list.html.twig](../../templates/task/_list.html.twig) : les filtres et les tris, de simples liens.
- [src/Controller/TaskController.php](../../src/Controller/TaskController.php) : la méthode `changed()`, qui choisit entre les deux réponses.
- [config/packages/csrf_protection.yaml](../../config/packages/csrf_protection.yaml) : une protection qui ne dépend pas d'un script.
- [tests/Controller/TaskListTest.php](../../tests/Controller/TaskListTest.php) : `testPageWorksWithoutAnyScript()`.
- [tests/Controller/TaskActionsTest.php](../../tests/Controller/TaskActionsTest.php) : toutes les actions, sans JavaScript.

## Comment lire ce code

### Une case à cocher qui est un formulaire

Une vraie case `<input type="checkbox">` n'envoie rien quand on la coche : il faudrait un script ou un bouton « Enregistrer ». Le projet utilise donc un bouton dans un formulaire :

```twig
<input type="hidden" name="done" value="{{ task.done ? '0' : '1' }}">
<button type="submit" id="toggle-{{ task.id }}" class="toggle" role="checkbox" aria-checked="{{ task.done ? 'true' : 'false' }}">{{ task.title }}</button>
```

La feuille de style dessine la case. `role="checkbox"` dit aux lecteurs d'écran ce qu'elle représente, voir [la fiche 7](07-accessibilite.md#une-case-faite-avec-un-bouton).

### Envoyer l'état voulu

Le champ caché `done` contient `1` ou `0` : l'état **voulu**. Il ne dit pas « inverse l'état ». Envoyer deux fois le même formulaire donne donc le même résultat. Un double clic, ou deux onglets ouverts, n'annulent rien. Une action qu'on peut répéter sans changer le résultat est dite **idempotente**.

### Une seule sortie pour toutes les actions

Chaque action réussie finit par `changed()` :

```php
        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('task/changed.stream.html.twig', ['view' => $view, 'message' => $message, 'form' => $emptyForm], new Response(status: $status));
        }

        $this->addFlash('notice', $message);

        return $this->redirectToRoute('app_task_index', $view->query(), Response::HTTP_SEE_OTHER);
```

Le haut sert à Turbo, la bibliothèque JavaScript de ce niveau. Le bas sert au navigateur seul : un message gardé pour la page suivante, puis une redirection 303. `$view->query()` remet le filtre et le tri dans l'adresse. La même vue revient donc dans les deux cas.

### La protection CSRF ne dépend pas d'un script

**CSRF** désigne une requête envoyée par un autre site à l'insu du visiteur. Symfony la bloque en vérifiant d'où vient la requête, grâce à l'en-tête `Sec-Fetch-Site`. S'il est absent, il suffit que `Origin` ou `Referer` désigne notre site. Le navigateur ajoute ces en-têtes seul, avec ou sans JavaScript.

Les recettes de Stimulus et de Turbo installent un second contrôle : le fichier `csrf_protection_controller.js` et l'option `check_header: true`. **Ce projet les a retirés.** Voici l'essai qui a décidé :

1. Un formulaire est envoyé avec le script. Symfony note dans la session que le second contrôle a servi.
2. Le script ne se charge plus, ou JavaScript est coupé.
3. Dans la même session, l'envoi suivant est refusé : 422 pour l'ajout, 403 pour cocher.

Symfony refuse là une baisse de protection en cours de session. C'est logique pour lui, mais cela casse notre règle : tout doit marcher sans script. Le contrôle de l'origine protège déjà les deux chemins. `testCsrfCheckDoesNotDependOnAScript()`, dans [AssetConfigTest](../../tests/Config/AssetConfigTest.php), empêche le script de revenir.

Il reste une trace : Symfony écrit toujours `data-controller="csrf-protection"` sur le champ caché des formulaires. Aucun contrôleur ne porte ce nom ici, donc rien ne se passe.

## À essayer

Démarrez le site, comme l'explique [le README](../../README.md#démarrage-avec-docker).

1. Dans Chrome, ouvrez les outils de développement (F12). Tapez Ctrl+Maj+P, ou Cmd+Maj+P sur macOS, puis « JavaScript ». Choisissez la commande qui le désactive. Elle agit tant que les outils restent ouverts.
2. Rechargez <http://localhost:8080/?etat=a-faire&tri=titre>.
3. Ajoutez une tâche. Modifiez-la. Cochez-la. Elle quitte la liste, car le filtre « À faire » est gardé.
4. Cliquez sur **Terminées**, puis sur **Les plus récentes**. Supprimez votre tâche.
5. Remettez JavaScript, rechargez la page et refaites les mêmes gestes. Le résultat est le même, sans page blanche entre deux.

## Commandes officielles utilisées

```bash
symfony console make:form TaskType
symfony console make:controller TaskController
```

Elles créent une première version du formulaire et du contrôleur, réécrite ensuite.

Documentation officielle : [la protection CSRF](https://symfony.com/doc/8.2/security/csrf.html). À lire aussi : [l'amélioration progressive, sur MDN](https://developer.mozilla.org/fr/docs/Glossary/Progressive_Enhancement).

## À retenir

- D'abord des liens et des formulaires qui marchent seuls, ensuite le script.
- Envoyer l'état voulu plutôt qu'une inversion rend les doubles envois sans danger.
- Les deux chemins partagent les mêmes adresses, les mêmes contrôleurs et les mêmes règles.
- Une protection qui demande un script casse la page quand le script manque.
