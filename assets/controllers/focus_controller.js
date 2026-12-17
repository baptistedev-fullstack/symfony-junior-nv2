import { Controller } from '@hotwired/stimulus';

/*
 * Rend le focus du clavier quand l'élément actif a disparu avec l'ancienne liste.
 */
export default class extends Controller {
    static targets = ['list'];

    remember(event) {
        this.rowId = event.target.closest('li')?.id;
    }

    // La nouvelle liste est dans la page. turbo:submit-end arrive parfois avant elle : on ne s'y fie pas.
    listTargetConnected() {
        this.focusRow(this.rowId);
        this.rowId = undefined;
    }

    // Après « Annuler », seule la frame de la ligne a changé.
    restore(event) {
        this.focusRow(event.target.closest('li')?.id);
    }

    async focusRow(rowId) {
        if (!rowId) {
            return;
        }

        // Turbo rend lui-même le focus à l'élément de même id, une image plus tard : on passe après lui.
        await nextFrame();
        await nextFrame();

        // Ne jamais prendre le focus à un élément que la personne utilise.
        if (document.activeElement && document.activeElement !== document.body) {
            return;
        }

        const link = document.getElementById(rowId.replace('task-', 'edit-'));
        (link ?? document.getElementById('list-title'))?.focus();
    }
}

function nextFrame() {
    return new Promise((resolve) => requestAnimationFrame(resolve));
}
