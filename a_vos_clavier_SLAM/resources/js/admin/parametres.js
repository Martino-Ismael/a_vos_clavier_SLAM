// Administration, section « Tournoi et jeu » (route 12 et cahier C.6) :
// les paramètres du tournoi et le jeu vidéo du tournoi (une seule fiche chacun).

import * as api from '../api';
import { el } from '../dom';
import { champ, classeBouton, classeCarte, executer } from '../formulaires';

// Les dates peuvent arriver au format français (31/12/2026) : le champ date veut 2026-12-31
export function versDateIso(date) {
    const francaise = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(date ?? '');
    return francaise ? `${francaise[3]}-${francaise[2]}-${francaise[1]}` : (date ?? '');
}

export function sectionParametres({ tournoi, jeu }, { agir, message }) {
    const formulaireTournoi = el('form', {
        class: 'grid gap-4',
        'data-parametres': '',
        onSubmit: (e) => {
            e.preventDefault();
            const d = Object.fromEntries(new FormData(e.target));
            const champs = {
                nom: d.nom,
                date_debut: d.date_debut || null,
                date_fin: d.date_fin || null,
                actif: d.actif === 'on',
            };
            if (champs.date_debut && champs.date_fin && champs.date_fin < champs.date_debut) {
                executer(message, null, () => { throw new Error('La date de fin doit être après la date de début.'); });
                return;
            }
            agir(e.submitter, () => api.modifierTournoi(champs), 'Paramètres du tournoi enregistrés.');
        },
    },
        champ('Nom du tournoi', { name: 'nom', value: tournoi.nom, required: true, maxlength: 255 }),
        el('div', { class: 'grid gap-4 sm:grid-cols-2' },
            champ('Date de début', { name: 'date_debut', type: 'date', value: versDateIso(tournoi.date_debut) }),
            champ('Date de fin', { name: 'date_fin', type: 'date', value: versDateIso(tournoi.date_fin) }),
        ),
        el('label', { class: 'flex items-center gap-2 text-sm' },
            el('input', { type: 'checkbox', name: 'actif', checked: tournoi.actif, class: 'h-4 w-4 accent-green-500' }),
            'Tournoi actif',
        ),
        el('div', {}, el('button', { type: 'submit', class: classeBouton }, 'Enregistrer le tournoi')),
    );

    const formulaireJeu = el('form', {
        class: 'grid gap-4',
        'data-jeu': '',
        onSubmit: (e) => {
            e.preventDefault();
            const d = Object.fromEntries(new FormData(e.target));
            agir(e.submitter, () => api.modifierJeu(jeu.id, d), `Jeu « ${d.titre.trim()} » enregistré.`);
        },
    },
        champ('Titre du jeu', { name: 'titre', id: 'champ-titre-jeu', value: jeu.titre, required: true, maxlength: 255 }),
        champ("URL de l'image du jeu", { name: 'url_image', id: 'champ-image-jeu', value: jeu.url_image, required: true, maxlength: 255, placeholder: 'https://… ou images/jeux/mon-jeu.png' }),
        el('div', {}, el('button', { type: 'submit', class: classeBouton }, 'Enregistrer le jeu')),
    );

    return el('section', { id: 'parametres', class: 'mb-12 scroll-mt-6' },
        el('h2', { class: 'mb-4 text-xl font-semibold' }, 'Tournoi et jeu'),
        el('div', { class: 'grid gap-6 lg:grid-cols-2' },
            el('div', { class: classeCarte },
                el('h3', { class: 'mb-4 font-semibold' }, 'Paramètres du tournoi'),
                formulaireTournoi,
            ),
            el('div', { class: classeCarte },
                el('h3', { class: 'mb-4 font-semibold' }, 'Jeu du tournoi'),
                formulaireJeu,
            ),
        ),
    );
}
