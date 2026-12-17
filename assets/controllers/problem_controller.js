import { Controller } from '@hotwired/stimulus';

/*
 * Dit qu'une action a échoué : réseau coupé, ou erreur du serveur.
 */
export default class extends Controller {
    show(event) {
        // Dans une frame, Turbo remplacerait la ligne par « Content missing » : on la garde, pour réessayer.
        event.preventDefault();

        // Page normale ou 404, mais sans la ligne : la tâche a disparu entre-temps. Réessayer ne servirait à rien,
        // on affiche donc cette page, comme sans JavaScript.
        const { response, visit } = event.detail;
        if (response && response.status < 500) {
            visit(response);

            return;
        }

        this.element.textContent = 'Action impossible pour le moment. Vérifiez votre connexion, puis réessayez.';
    }

    clear() {
        this.element.textContent = '';
    }
}
