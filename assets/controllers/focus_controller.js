import { Controller } from '@hotwired/stimulus';

/*
 * Quand un flux remplace la liste, garde les lignes ouvertes en modification et le focus du clavier.
 */
export default class extends Controller {
    // Un flux répond à ce formulaire : sa ligne est enregistrée (ou a disparu), elle peut se fermer.
    markSaved({ target, detail }) {
        if (target.matches('form[name="edit"]') && detail.fetchResponse.contentType?.includes('turbo-stream')) {
            target.dataset.saved = '';
        }
    }

    // Tout est lu juste avant le remplacement, et non à l'envoi : plusieurs réponses peuvent se suivre.
    // data-turbo-permanent ne sert pas ici : Turbo le lit avant que le flux ne soit appliqué.
    keepState({ detail }) {
        if (detail.newStream.target !== 'tasks') {
            return;
        }

        const render = detail.render;
        detail.render = async (stream) => {
            const active = this.element.contains(document.activeElement) ? document.activeElement : null;
            const rowId = active?.closest('li[id]')?.id;
            const drafts = this.element.querySelectorAll('form[name="edit"]:not([data-saved])');
            const openRows = Array.from(drafts, (form) => form.closest('turbo-frame'));

            await render(stream);

            openRows.forEach((frame) => document.getElementById(frame.id)?.replaceWith(frame));
            if (active) {
                (active.isConnected ? active : findReplacement(active.id, rowId))?.focus({ preventScroll: true });
            }
        };
    }

    // Après « Annuler », seule la frame de la ligne a changé. À l'ouverture, le champ a déjà le focus.
    restore({ target }) {
        if (document.activeElement === document.body) {
            findReplacement(null, target.closest('li')?.id)?.focus({ preventScroll: true });
        }
    }
}

// Le même élément, sinon le lien « Modifier » de sa ligne, sinon le titre de la liste.
function findReplacement(id, rowId) {
    return (id && document.getElementById(id))
        || (rowId && document.getElementById(rowId.replace('task-', 'edit-')))
        || document.getElementById('list-title');
}
