// Petits outils pour construire le HTML en JavaScript sans innerHTML :
// les textes (noms d'équipes, tagnames…) sont toujours insérés comme du texte,
// jamais interprétés comme du HTML.

export function el(balise, attributs = {}, ...enfants) {
    const noeud = document.createElement(balise);

    for (const [cle, valeur] of Object.entries(attributs ?? {})) {
        if (valeur === null || valeur === undefined || valeur === false) {
            continue;
        }
        if (cle.startsWith('on') && typeof valeur === 'function') {
            noeud.addEventListener(cle.slice(2).toLowerCase(), valeur);
        } else if (cle === 'class') {
            noeud.className = valeur;
        } else if (valeur === true) {
            noeud.setAttribute(cle, '');
        } else {
            noeud.setAttribute(cle, String(valeur));
        }
    }

    for (const enfant of enfants.flat()) {
        if (enfant === null || enfant === undefined || enfant === false) {
            continue;
        }
        noeud.append(typeof enfant === 'object' ? enfant : document.createTextNode(String(enfant)));
    }

    return noeud;
}

export function remplacerContenu(conteneur, ...enfants) {
    conteneur.replaceChildren();
    for (const enfant of enfants.flat()) {
        if (enfant) {
            conteneur.append(enfant);
        }
    }
}

// Pastille avec les initiales, utilisée quand l'image d'une équipe manque.
export function initiales(nom) {
    const mots = String(nom)
        .replace(/^(lycée|lpo|cité scolaire)\s+/i, '')
        .split(/[\s'-]+/)
        .filter((mot) => mot.length > 2);

    return (mots.slice(0, 2).map((mot) => mot[0]).join('') || String(nom).slice(0, 2)).toUpperCase();
}

export function avatarEquipe(equipe, taille = 'h-8 w-8 text-xs') {
    const pastille = el('span', {
        class: `${taille} inline-flex shrink-0 items-center justify-center rounded-md bg-slate-700 font-semibold text-white`,
        'aria-hidden': 'true',
    }, initiales(equipe.nom));

    if (!equipe.url_image) {
        return pastille;
    }

    const image = el('img', { src: equipe.url_image.startsWith('http') ? equipe.url_image : `/${equipe.url_image}`, alt: '', class: `${taille} shrink-0 rounded-md object-cover` });
    image.addEventListener('error', () => image.replaceWith(pastille));

    return image;
}

export function heure(date = new Date()) {
    return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

// Bandeau de message (succès ou erreur) en haut d'une vue.
export function afficherMessage(zone, texte, type = 'erreur') {
    zone.textContent = texte;
    zone.className = type === 'erreur'
        ? 'mb-4 rounded-md bg-red-500/10 px-4 py-2 text-sm text-red-400'
        : 'mb-4 rounded-md bg-green-500/10 px-4 py-2 text-sm text-green-400';
    zone.hidden = false;
}
