import { Controller } from '@hotwired/stimulus';

/*
 * Dit qu'un formulaire ou une frame a échoué : réseau coupé, ou erreur du serveur.
 * La page reste en place, saisie comprise, pour réessayer.
 */
export default class extends Controller {
    show(event) {
        // Un lien ordinaire hors ligne : on laisse le navigateur faire, comme sans JavaScript.
        if (!event.target.matches('form, turbo-frame')) {
            return;
        }

        // Turbo remplacerait la page par la page d'erreur, ou la ligne par « Content missing ».
        event.preventDefault();
        this.element.textContent = 'Action impossible pour le moment. Vérifiez votre connexion, puis réessayez.';
    }

    checkResponse(event) {
        if (event.detail.fetchResponse.serverError) {
            this.show(event);
        }
    }

    // Page normale ou 404, mais sans la ligne : la tâche a disparu entre-temps. Réessayer ne servirait à rien,
    // on affiche donc cette page, comme sans JavaScript.
    leave(event) {
        event.preventDefault();
        event.detail.visit(event.detail.response);
    }

    clear() {
        this.element.textContent = '';
    }
}
