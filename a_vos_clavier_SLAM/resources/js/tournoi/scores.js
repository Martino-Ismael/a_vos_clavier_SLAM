// Vue « Scores en direct », en trois versions selon la page (route 4) :
//   /scores                 → le tournoi : classement + matchs de chaque round
//   /scores/rounds/{round}  → un round : ses matchs
//   /scores/matchs/{match}  → un match
// La page indique la version par data-round ou data-match (tournoi/scores.blade.php).

import { chargerMatch, chargerRound, chargerTournoi, MODE_FICTIF } from '../api';
import { avatarEquipe, el, remplacerContenu } from '../dom';
import { bandeauDonneesFictives, demarrerVueEnDirect, enTeteTournoi, equipeEnTete, nomDuRound, PAGES } from './commun';

// Round affiché par défaut : le dernier où un score a bougé, sinon le premier
export function roundParDefaut(rounds) {
    const commences = rounds.filter((r) => r.matchs.some((m) => m.equipes.some((e) => e.score > 0)));
    return (commences.at(-1) ?? rounds[0])?.numero_round ?? null;
}

export function classement(equipes) {
    return [...equipes].sort((a, b) => b.points_tournoi - a.points_tournoi || a.nom.localeCompare(b.nom, 'fr'));
}

// Phrase sous un match : qui mène, égalité, pas commencé…
export function etatDuMatch(match) {
    if (match.equipes.length < 2) {
        return match.equipes.length === 0 ? 'Équipes à déterminer' : `${match.equipes[0].nom} est exemptée`;
    }
    if (match.equipes.every((e) => e.score === 0)) {
        return 'Pas encore commencé';
    }
    const enTete = match.equipes.find((e) => e.id === equipeEnTete(match));
    return enTete ? `${enTete.nom} mène` : 'Égalité';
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

// Carte d'un match. Avec un lien, toute la carte mène à la page du match.
function carteScore(match, { lien = true, grand = false } = {}) {
    const enTete = equipeEnTete(match);
    const taillePastille = grand ? 'h-16 w-16 text-lg' : 'h-10 w-10 text-sm';

    const cote = (participant, alignement) =>
        el('div', { class: `flex min-w-0 flex-1 items-center gap-3 ${alignement}`, 'data-equipe': participant.id },
            avatarEquipe(participant, taillePastille),
            el('span', { class: `font-medium ${grand ? 'text-xl leading-tight' : 'truncate'} ${enTete && enTete !== participant.id ? 'text-slate-500' : ''}`, title: participant.nom }, participant.nom),
        );

    const contenu = match.equipes.length === 2
        ? [
            cote(match.equipes[0], ''),
            el('div', { class: `shrink-0 whitespace-nowrap px-4 text-center font-bold tabular-nums ${grand ? 'text-6xl' : 'text-3xl'}`, 'data-score': '' },
                el('span', { class: match.equipes[0].id === enTete ? 'text-green-500' : '' }, match.equipes[0].score),
                el('span', { class: 'mx-2 text-slate-500' }, '–'),
                el('span', { class: match.equipes[1].id === enTete ? 'text-green-500' : '' }, match.equipes[1].score),
            ),
            cote(match.equipes[1], 'flex-row-reverse text-right'),
        ]
        : [el('p', { class: 'flex-1 text-center text-slate-500' }, etatDuMatch(match))];

    const attributs = {
        class: `block rounded-lg bg-slate-800 ${grand ? 'p-8' : 'p-4'} ${lien ? 'transition hover:ring-1 hover:ring-green-500/60' : ''}`,
        'data-match': match.id,
    };

    return el(lien ? 'a' : 'article', lien ? { ...attributs, href: PAGES.match(match.id) } : attributs,
        el('p', { class: 'mb-3 text-xs uppercase tracking-wider text-slate-400' }, `Match ${match.numero_match}`),
        el('div', { class: 'flex items-center' }, contenu),
        grand && match.equipes.length === 2 ? el('p', { class: 'mt-6 text-center text-slate-400', 'data-etat-match': '' }, etatDuMatch(match)) : null,
    );
}

// « Scores › Quarts de finale › Match 2 » : les éléments sans adresse sont la page actuelle
function filAriane(elements) {
    return el('nav', { class: 'mb-6 flex flex-wrap items-center gap-2 text-sm text-slate-400', 'aria-label': "Fil d'Ariane" },
        elements.flatMap(([libelle, adresse], i) => [
            i > 0 ? el('span', { 'aria-hidden': 'true' }, '›') : null,
            adresse
                ? el('a', { href: adresse, class: 'hover:text-green-400' }, libelle)
                : el('span', { class: 'text-white', 'aria-current': 'page' }, libelle),
        ]),
    );
}

const bandeau = () => (MODE_FICTIF ? bandeauDonneesFictives() : null);

// ---------------------------------------------------------------------------
// /scores : le tournoi
// ---------------------------------------------------------------------------

export function afficherScoresTournoi(conteneur, donnees, derniereMiseAJour, etat) {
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
                    afficherScoresTournoi(conteneur, donnees, derniereMiseAJour, etat);
                },
            }, nomDuRound(round.numero_round, donnees.rounds.length)),
        ),
    );

    remplacerContenu(conteneur,
        bandeau(),
        enTeteTournoi(donnees.tournoi, derniereMiseAJour),
        el('div', { class: 'grid gap-8 lg:grid-cols-3' },
            el('section', { class: 'lg:col-span-2' },
                el('div', { class: 'mb-4 flex items-baseline justify-between gap-4' },
                    el('h2', { class: 'text-xl font-semibold' }, 'Matchs'),
                    roundAffiche
                        ? el('a', { href: PAGES.round(roundAffiche.id), class: 'text-sm text-slate-400 hover:text-green-400', 'data-lien-round': roundAffiche.id }, 'Page de ce round →')
                        : null,
                ),
                donnees.rounds.length === 0
                    ? el('p', { class: 'text-slate-400' }, "Aucun round n'a encore été créé.")
                    : [
                        onglets,
                        el('div', { class: 'grid gap-4', 'data-matchs': '' },
                            roundAffiche.matchs.length === 0
                                ? el('p', { class: 'text-slate-400' }, 'Aucun match dans ce round.')
                                : roundAffiche.matchs.map((m) => carteScore(m)),
                        ),
                    ],
            ),
            tableauClassement(donnees.equipes),
        ),
    );
}

// ---------------------------------------------------------------------------
// /scores/rounds/{round} : un round
// ---------------------------------------------------------------------------

export function afficherScoresRound(conteneur, { tournoi, nombre_rounds, round }, derniereMiseAJour) {
    const nom = nomDuRound(round.numero_round, nombre_rounds);

    remplacerContenu(conteneur,
        bandeau(),
        enTeteTournoi(tournoi, derniereMiseAJour),
        filAriane([['Scores', PAGES.scores], [nom]]),
        el('h2', { class: 'mb-4 text-2xl font-semibold' }, nom),
        round.matchs.length === 0
            ? el('p', { class: 'text-slate-400' }, 'Aucun match dans ce round.')
            : el('div', { class: 'grid gap-4 md:grid-cols-2', 'data-matchs': '' }, round.matchs.map((m) => carteScore(m))),
    );
}

// ---------------------------------------------------------------------------
// /scores/matchs/{match} : un match
// ---------------------------------------------------------------------------

export function afficherScoresMatch(conteneur, { tournoi, nombre_rounds, round, match }, derniereMiseAJour) {
    const nomRound = nomDuRound(round.numero_round, nombre_rounds);

    remplacerContenu(conteneur,
        bandeau(),
        enTeteTournoi(tournoi, derniereMiseAJour),
        filAriane([['Scores', PAGES.scores], [nomRound, PAGES.round(round.id)], [`Match ${match.numero_match}`]]),
        el('div', { class: 'mx-auto max-w-3xl' }, carteScore(match, { lien: false, grand: true })),
    );
}

const conteneur = document.querySelector('[data-vue="scores"]');
if (conteneur) {
    const { round, match } = conteneur.dataset;

    if (match) {
        demarrerVueEnDirect(conteneur, () => chargerMatch(match), (donnees, date) => afficherScoresMatch(conteneur, donnees, date));
    } else if (round) {
        demarrerVueEnDirect(conteneur, () => chargerRound(round), (donnees, date) => afficherScoresRound(conteneur, donnees, date));
    } else {
        const etat = { round: null }; // le round choisi reste sélectionné entre deux rafraîchissements
        demarrerVueEnDirect(conteneur, chargerTournoi, (donnees, date) => afficherScoresTournoi(conteneur, donnees, date, etat));
    }
}
