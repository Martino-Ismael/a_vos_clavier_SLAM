// Administration, section « Rounds, matchs et scores » (routes 11 et 12) :
// créer et supprimer les rounds et les matchs, saisir les scores
// (les boutons « Nouveau match » et « Nouveau résultat » de l'accueil mènent ici).

import * as api from '../api';
import { el } from '../dom';
import { classeBouton, classeBoutonDanger, classeBoutonSecondaire, classeChamp } from '../formulaires';
import { nomDuRound, PAGES } from '../tournoi/commun';

// « Round 2 · Quarts de finale », mais simplement « Round 1 » (pas « Round 1 · Round 1 »)
export function titreRound(numero, nombreDeRounds) {
    const nom = nomDuRound(numero, nombreDeRounds);
    return nom === `Round ${numero}` ? nom : `Round ${numero} · ${nom}`;
}

const classeScore = 'w-20 rounded-md border border-green-500/60 bg-black px-2 py-1 text-right tabular-nums focus:border-green-400 focus:outline-none';

function ligneMatch(tournoi, round, match, agir) {
    // Saisie des scores : une case par équipe, enregistrées ensemble
    const formulaireScores = match.equipes.length === 0
        ? el('p', { class: 'text-sm text-slate-500' }, 'Équipes à déterminer')
        : el('form', {
            class: 'flex flex-wrap items-center gap-x-6 gap-y-2',
            'data-scores': match.id,
            onSubmit: (e) => {
                e.preventDefault();
                const d = new FormData(e.target);
                agir(e.submitter, async () => {
                    for (const participant of match.equipes) {
                        const score = Number(d.get(`score-${participant.id}`));
                        if (score !== participant.score) {
                            await api.mettreAJourScore(tournoi.id, match.id, participant.id, score);
                        }
                    }
                }, `Score du match ${match.numero_match} enregistré.`);
            },
        },
            match.equipes.map((participant) =>
                el('label', { class: 'flex items-center gap-2 text-sm' },
                    el('span', { class: 'w-48 truncate', title: participant.nom }, participant.nom),
                    el('input', {
                        type: 'number', min: 0, step: 1, required: true,
                        name: `score-${participant.id}`, value: participant.score,
                        'aria-label': `Score de ${participant.nom}`,
                        class: classeScore,
                    }),
                ),
            ),
            el('button', { type: 'submit', class: classeBoutonSecondaire }, 'Enregistrer le score'),
        );

    return el('li', { class: 'rounded-lg bg-slate-800 p-3', 'data-match': match.id },
        el('div', { class: 'mb-2 flex items-center justify-between gap-3' },
            el('a', { href: PAGES.match(match.id), class: 'text-sm text-slate-400 hover:text-green-400', title: 'Voir la page publique du match' }, `Match ${match.numero_match}`),
            el('span', { class: 'flex gap-2' },
                match.equipes.length > 0
                    ? el('button', {
                        type: 'button', class: classeBoutonSecondaire, 'data-score-a-zero': match.id,
                        onClick: (e) => {
                            if (confirm(`Remettre le score du match ${match.numero_match} à 0 – 0 ?`)) {
                                agir(e.currentTarget, () => api.remettreScoreAZero(match.id), `Score du match ${match.numero_match} remis à zéro.`);
                            }
                        },
                    }, 'Remettre à 0')
                    : null,
                el('button', {
                    type: 'button', class: classeBoutonDanger, 'data-supprimer-match': match.id,
                    onClick: (e) => {
                        if (confirm(`Supprimer le match ${match.numero_match} de ce round ?`)) {
                            agir(e.currentTarget, () => api.supprimerMatch(round.id, match.id), `Match ${match.numero_match} supprimé.`);
                        }
                    },
                }, 'Supprimer'),
            ),
        ),
        formulaireScores,
    );
}

function formulaireNouveauMatch(round, equipes, agir) {
    const numeroSuivant = Math.max(0, ...round.matchs.map((m) => m.numero_match)) + 1;
    const choix = (nom, libelle) => el('select', { name: nom, required: true, 'aria-label': libelle, class: `${classeChamp} max-w-56 py-1.5 text-sm` },
        el('option', { value: '' }, libelle),
        equipes.map((e) => el('option', { value: e.id }, e.nom)),
    );

    return el('form', {
        class: 'mt-3 flex flex-wrap items-center gap-2',
        'data-nouveau-match': round.id,
        onSubmit: (e) => {
            e.preventDefault();
            const d = new FormData(e.target);
            agir(e.submitter, () => api.creerMatch(round.id, numeroSuivant, [d.get('equipe_a'), d.get('equipe_b')]), `Match ${numeroSuivant} créé.`);
        },
    },
        el('span', { class: 'text-sm text-slate-400' }, `Nouveau match (n° ${numeroSuivant}) :`),
        choix('equipe_a', 'Équipe A'),
        el('span', { class: 'text-slate-500' }, 'contre'),
        choix('equipe_b', 'Équipe B'),
        el('button', { type: 'submit', class: classeBoutonSecondaire }, 'Créer le match'),
    );
}

export function sectionMatchs({ tournoi, rounds, equipes }, { agir }) {
    const numeroSuivant = Math.max(0, ...rounds.map((r) => r.numero_round)) + 1;
    // Seules les équipes inscrites (validées) jouent des matchs
    const inscrites = equipes.filter((e) => e.inscription === 'validee');

    return el('section', { id: 'matchs', class: 'mb-12 scroll-mt-6' },
        el('div', { class: 'mb-4 flex items-center justify-between' },
            el('h2', { class: 'text-xl font-semibold' }, 'Rounds, matchs et scores'),
            el('button', {
                type: 'button', class: classeBouton, 'data-ajouter-round': '',
                onClick: (e) => agir(e.currentTarget, () => api.creerRound(tournoi.id, numeroSuivant), `Round ${numeroSuivant} créé.`),
            }, `Ajouter le round ${numeroSuivant}`),
        ),
        rounds.length === 0
            ? el('p', { class: 'text-slate-400' }, 'Aucun round. Avec 12 équipes en élimination directe, il en faut 4 (4 équipes sont exemptées du premier).')
            : rounds.map((round) =>
                el('section', { class: 'mb-6 rounded-xl border border-white/10 bg-slate-900 p-4', 'data-round': round.numero_round },
                    el('div', { class: 'mb-3 flex items-center justify-between' },
                        el('h3', { class: 'font-semibold' }, titreRound(round.numero_round, rounds.length)),
                        el('button', {
                            type: 'button', class: classeBoutonDanger,
                            onClick: (e) => {
                                if (confirm(`Supprimer le round ${round.numero_round} et tous ses matchs ?`)) {
                                    agir(e.currentTarget, () => api.supprimerRound(tournoi.id, round.id), `Round ${round.numero_round} supprimé.`);
                                }
                            },
                        }, 'Supprimer le round'),
                    ),
                    round.matchs.length === 0
                        ? el('p', { class: 'text-sm text-slate-500' }, 'Aucun match.')
                        : el('ul', { class: 'space-y-2' }, round.matchs.map((m) => ligneMatch(tournoi, round, m, agir))),
                    formulaireNouveauMatch(round, inscrites, agir),
                ),
            ),
    );
}
