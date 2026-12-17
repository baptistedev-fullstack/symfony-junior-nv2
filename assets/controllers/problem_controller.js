import { Controller } from '@hotwired/stimulus';

const ACTIONS = 'form, turbo-frame';

// Hors de la classe : un changement de filtre recrée le contrôleur, et les envois en cours seraient oubliés.
const pending = new Set();

/*
 * Dit qu'un formulaire ou une frame a échoué : réseau coupé, ou erreur du serveur.
 * La page reste en place, saisie comprise, pour réessayer.
 * Pour un lien ordinaire, on laisse le navigateur faire, comme sans JavaScript.
 *
 * Si une autre réponse a remplacé la liste entre-temps, le formulaire n'est plus dans la page : Turbo envoie
 * alors ses événements à <html>. event.target ne suffit donc pas à reconnaître un formulaire.
 */
export default class extends Controller {
    start({ detail }) {
        pending.add(detail.formSubmission);
    }

    end({ detail }) {
        pending.delete(detail.formSubmission);
    }

    checkRequest(event) {
        if (event.detail.request.target?.matches(ACTIONS)) {
            this.show(event);
        }
    }

    checkResponse(event) {
        const { serverError, location } = event.detail.fetchResponse;
        // Cet événement ne donne pas la requête : on retrouve l'envoi par son adresse.
        const isSubmission = () => [...pending].some(({ fetchRequest }) => fetchRequest.url.href === location.href);

        if (serverError && (event.target.matches(ACTIONS) || isSubmission())) {
            this.show(event);
        }
    }

    show(event) {
        // Turbo remplacerait la page par la page d'erreur, ou la ligne par « Content missing ».
        event.preventDefault();
        this.element.textContent = 'Action impossible pour le moment. Vérifiez votre connexion, puis réessayez.';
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
