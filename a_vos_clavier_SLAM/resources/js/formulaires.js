// Outils communs aux pages avec des formulaires (administration, pages joueur).

import { afficherMessage, el } from './dom';

export const classeChamp = 'w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none disabled:opacity-50';
export const classeBouton = 'rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400 disabled:opacity-50';
export const classeBoutonSecondaire = 'rounded-md border border-white/20 px-3 py-1.5 text-sm hover:border-green-400 disabled:opacity-50';
export const classeBoutonDanger = 'rounded-md border border-red-500/40 px-3 py-1.5 text-sm text-red-400 hover:bg-red-500/10 disabled:opacity-50';
export const classeCarte = 'rounded-xl border border-white/10 bg-slate-900 p-6';

// Lance une action de l'API, désactive le bouton pendant ce temps,
// puis affiche le message de succès ou l'erreur dans la zone de message.
export async function executer(zoneMessage, bouton, action, messageSucces) {
    if (bouton) {
        bouton.disabled = true;
    }
    zoneMessage.hidden = true;

    try {
        await action();
        if (messageSucces) {
            afficherMessage(zoneMessage, messageSucces, 'succes');
        }
        return true;
    } catch (erreur) {
        afficherMessage(zoneMessage, erreur.message ?? 'Une erreur est survenue.');
        return false;
    } finally {
        if (bouton) {
            bouton.disabled = false;
        }
    }
}

export function champ(libelle, attributs) {
    const id = attributs.id ?? `champ-${attributs.name}`;
    return el('div', {},
        el('label', { for: id, class: 'mb-1 block text-sm' }, libelle),
        el('input', { id, class: classeChamp, ...attributs }),
    );
}

// Zone où s'affichent les messages de succès et d'erreur.
// Elle reste visible en haut de l'écran quand on descend dans une longue page.
export function zoneMessage() {
    return el('p', { hidden: true, role: 'status', 'data-message': '' });
}

export function enveloppeMessage(zone) {
    return el('div', { class: 'sticky top-2 z-10' }, zone);
}
