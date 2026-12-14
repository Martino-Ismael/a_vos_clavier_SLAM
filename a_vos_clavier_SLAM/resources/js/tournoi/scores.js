// Vue « Scores en direct » : le tournoi (classement), les rounds, les matchs.

import { avatarEquipe, el, remplacerContenu } from '../dom';
import { chargerTout, MODE_FICTIF } from './api';
import { bandeauDonneesFictives, demarrerVueEnDirect, enTeteTournoi, equipeEnTete, nomDuRound } from './commun';

// Round affiché par défaut : le dernier où un score a bougé, sinon le premier
export function roundParDefaut(rounds) {
    const commences = rounds.filter((r) => r.matchs.some((m) => m.equipes.some((e) => e.score > 0)));
    return (commences.at(-1) ?? rounds[0])?.numero_round ?? null;
}

export function classement(equipes) {
    return [...equipes].sort((a, b) => b.points_tournoi - a.points_tournoi || a.nom.localeCompare(b.nom, 'fr'));
}

function tableauClassement(equipes) {
    return el('section', { class: 'rounded-xl border border-white/10 bg-slate-900 p-6', 'data-classement': '' },
        el('h2', { class: 'mb-4 text-xl font-semibold' }, 'Classement du tournoi'),
        el('table', { class: 'w-full text-sm' },
            el('thead', { class: 'text-left text-slate-400' },
                el('tr', {},
                    el('th', { class: 'w-14 pb-2 font-medium' }, 'Place'),
                    el('th', { class: 'pb-2 font-medium' }, 'Équipe'),
                    el('th', { class: 'pb-2 text-right font-medium' }, 'Points'),
                ),
            ),
            el('tbody', { class: 'divide-y divide-white/5' },
                classement(equipes).map((equipe, i) =>
                    el('tr', { 'data-equipe': equipe.id },
                        el('td', { class: 'py-2 text-slate-400' }, i + 1),
                        el('td', { class: 'py-2' }, el('span', { class: 'flex items-center gap-3' }, avatarEquipe(equipe), equipe.nom)),
                        el('td', { class: 'py-2 text-right font-semibold' }, equipe.points_tournoi),
                    ),
                ),
            ),
        ),
    );
}

function carteScore(match) {
    const enTete = equipeEnTete(match);

    const cote = (participant, alignement) =>
        el('div', { class: `flex min-w-0 flex-1 items-center gap-3 ${alignement}`, 'data-equipe': participant.id },
            avatarEquipe(participant, 'h-10 w-10 text-sm'),
            el('span', { class: `truncate font-medium ${enTete && enTete !== participant.id ? 'text-slate-500' : ''}`, title: participant.nom }, participant.nom),
        );

    const contenu = match.equipes.length === 2
        ? [
            cote(match.equipes[0], ''),
            el('div', { class: 'shrink-0 whitespace-nowrap px-4 text-center text-3xl font-bold tabular-nums', 'data-score': '' },
                el('span', { class: match.equipes[0].id === enTete ? 'text-green-500' : '' }, match.equipes[0].score),
                el('span', { class: 'mx-2 text-slate-500' }, '–'),
                el('span', { class: match.equipes[1].id === enTete ? 'text-green-500' : '' }, match.equipes[1].score),
            ),
            cote(match.equipes[1], 'flex-row-reverse text-right'),
        ]
        : [el('p', { class: 'flex-1 text-center text-slate-500' }, match.equipes.length === 0 ? 'Équipes à déterminer' : `${match.equipes[0].nom} : exemptée`)];

    return el('article', { class: 'rounded-lg bg-slate-800 p-4', 'data-match': match.id },
        el('p', { class: 'mb-3 text-xs uppercase tracking-wider text-slate-400' }, `Match ${match.numero_match}`),
        el('div', { class: 'flex items-center' }, contenu),
    );
}

export function afficherScores(conteneur, donnees, derniereMiseAJour, etat) {
    if (etat.round === null || !donnees.rounds.some((r) => r.numero_round === etat.round)) {
        etat.round = roundParDefaut(donnees.rounds);
    }
    const roundAffiche = donnees.rounds.find((r) => r.numero_round === etat.round);

    const onglets = el('div', { class: 'mb-4 flex flex-wrap gap-2', role: 'tablist' },
        donnees.rounds.map((round) =>
            el('button', {
                type: 'button',
                role: 'tab',
                'aria-selected': String(round.numero_round === etat.round),
                'data-onglet-round': round.numero_round,
                class: round.numero_round === etat.round
                    ? 'rounded-md bg-green-500 px-4 py-2 text-sm font-medium text-black'
                    : 'rounded-md bg-slate-800 px-4 py-2 text-sm hover:bg-slate-700',
                onClick: () => {
                    etat.round = round.numero_round;
                    afficherScores(conteneur, donnees, derniereMiseAJour, etat);
                },
            }, nomDuRound(round.numero_round, donnees.rounds.length)),
        ),
    );

    remplacerContenu(conteneur,
        MODE_FICTIF ? bandeauDonneesFictives() : null,
        enTeteTournoi(donnees.tournoi, derniereMiseAJour),
        el('div', { class: 'grid gap-8 lg:grid-cols-3' },
            el('section', { class: 'lg:col-span-2' },
                el('h2', { class: 'mb-4 text-xl font-semibold' }, 'Matchs'),
                donnees.rounds.length === 0
                    ? el('p', { class: 'text-slate-400' }, "Aucun round n'a encore été créé.")
                    : [
                        onglets,
                        el('div', { class: 'grid gap-4', 'data-matchs': '' },
                            roundAffiche.matchs.length === 0
                                ? el('p', { class: 'text-slate-400' }, 'Aucun match dans ce round.')
                                : roundAffiche.matchs.map(carteScore),
                        ),
                    ],
            ),
            tableauClassement(donnees.equipes),
        ),
    );
}

const conteneur = document.querySelector('[data-vue="scores"]');
if (conteneur) {
    const etat = { round: null }; // le round choisi reste sélectionné entre deux rafraîchissements
    demarrerVueEnDirect(conteneur, chargerTout, (donnees, date) => afficherScores(conteneur, donnees, date, etat));
}
