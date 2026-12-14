// Vue « Bracket en direct » (route 5) : un arbre d'élimination directe, une colonne par round.

import { chargerBracket, MODE_FICTIF } from '../api';
import { avatarEquipe, el, remplacerContenu } from '../dom';
import { bandeauDonneesFictives, demarrerVueEnDirect, enTeteTournoi, equipeEnTete, nomDuRound, PAGES } from './commun';

// Un match du bracket ; un clic ouvre la page du match
export function carteMatch(match) {
    const enTete = equipeEnTete(match);

    const ligne = (participant) => {
        const gagne = participant.id === enTete;
        const perd = enTete !== null && !gagne;
        return el('div', { class: `flex items-center gap-3 px-3 py-2 ${perd ? 'text-slate-500' : 'text-white'}`, 'data-equipe': participant.id },
            avatarEquipe(participant),
            el('span', { class: 'flex-1 truncate font-medium', title: participant.nom }, participant.nom),
            el('span', { class: `w-6 text-right font-semibold ${gagne ? 'text-green-500' : ''}` }, participant.score),
        );
    };

    const lignes = match.equipes.length > 0
        ? match.equipes.map(ligne)
        : [
            el('div', { class: 'px-3 py-2 text-slate-500' }, 'À déterminer'),
            el('div', { class: 'px-3 py-2 text-slate-500' }, 'À déterminer'),
        ];

    return el('a', {
        href: PAGES.match(match.id),
        class: 'block w-64 divide-y divide-white/5 rounded-lg bg-slate-800 transition hover:ring-1 hover:ring-green-500/60',
        'data-match': match.id,
    }, lignes);
}

// Équipes qui ne jouent pas le premier round (exemptées) : 12 équipes → 4 exemptées
export function equipesExemptees(donnees) {
    const premier = donnees.rounds[0];
    if (!premier || premier.matchs.length === 0) {
        return [];
    }
    const presentes = new Set(premier.matchs.flatMap((m) => m.equipes.map((e) => e.id)));
    return donnees.equipes.filter((e) => !presentes.has(e.id));
}

export function afficherBracket(conteneur, donnees, derniereMiseAJour) {
    const exemptees = equipesExemptees(donnees);

    const colonnes = donnees.rounds.map((round, index) =>
        el('section', { class: 'flex shrink-0 flex-col', 'data-round': round.numero_round },
            el('h2', { class: 'mb-4 text-center font-semibold' }, nomDuRound(round.numero_round, donnees.rounds.length)),
            el('div', { class: 'flex flex-1 flex-col justify-around gap-4' }, round.matchs.map(carteMatch)),
            index === 0 && exemptees.length > 0
                ? el('div', { class: 'mt-4 w-64 rounded-lg border border-dashed border-white/20 p-3 text-sm', 'data-exemptees': '' },
                    el('p', { class: 'mb-2 text-slate-400' }, 'Exemptées, qualifiées pour le tour suivant :'),
                    el('ul', { class: 'space-y-1' }, exemptees.map((e) => el('li', {}, e.nom))),
                )
                : null,
        ),
    );

    remplacerContenu(conteneur,
        MODE_FICTIF ? bandeauDonneesFictives() : null,
        enTeteTournoi(donnees.tournoi, derniereMiseAJour),
        donnees.rounds.length === 0
            ? el('p', { class: 'text-slate-400' }, "Le tableau n'est pas encore créé.")
            : el('div', { class: 'flex gap-8 overflow-x-auto pb-4' }, colonnes),
    );
}

const conteneur = document.querySelector('[data-vue="bracket"]');
if (conteneur) {
    demarrerVueEnDirect(conteneur, chargerBracket, (donnees, date) => afficherBracket(conteneur, donnees, date));
}
