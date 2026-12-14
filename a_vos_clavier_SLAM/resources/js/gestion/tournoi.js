// Vue « Dashboard de gestion des paramètres du tournoi » (administrateurs) :
// paramètres, rounds, matchs (« Nouveau match ») et scores (« Nouveau résultat »).

import { el, remplacerContenu } from '../dom';
import * as api from '../tournoi/api';
import { bandeauDonneesFictives, nomDuRound, reinitialiserEtRecharger } from '../tournoi/commun';
import { champ, classeBouton, classeBoutonDanger, classeBoutonSecondaire, classeChamp, executer, zoneMessage } from './commun';

// « Round 2 · Quarts de finale », mais simplement « Round 1 » (pas « Round 1 · Round 1 »)
export function titreRound(numero, nombreDeRounds) {
    const nom = nomDuRound(numero, nombreDeRounds);
    return nom === `Round ${numero}` ? nom : `Round ${numero} · ${nom}`;
}

const classeScore = 'w-20 rounded-md border border-green-500/60 bg-black px-2 py-1 text-right tabular-nums focus:border-green-400 focus:outline-none';

export function initialiserGestionTournoi(conteneur) {
    const message = zoneMessage();
    const zone = el('div');

    async function recharger() {
        try {
            afficher(await api.chargerTout());
        } catch (erreur) {
            remplacerContenu(zone, el('p', { class: 'text-red-400' }, erreur.message));
        }
    }

    async function agir(bouton, action, succes) {
        if (await executer(message, bouton, action, succes)) {
            await recharger();
        }
    }

    function formulaireParametres({ tournoi, jeux }) {
        return el('form', {
            class: 'grid gap-4 sm:grid-cols-2',
            'data-parametres': '',
            onSubmit: (e) => {
                e.preventDefault();
                const d = Object.fromEntries(new FormData(e.target));
                const champs = {
                    nom: d.nom,
                    jeu_id: d.jeu_id,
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
            el('div', {},
                el('label', { for: 'champ-jeu', class: 'mb-1 block text-sm' }, 'Jeu'),
                el('select', { id: 'champ-jeu', name: 'jeu_id', required: true, class: classeChamp },
                    jeux.map((jeu) => el('option', { value: jeu.id, selected: jeu.id === tournoi.jeu_id }, jeu.titre)),
                ),
            ),
            champ('Date de début', { name: 'date_debut', type: 'date', value: tournoi.date_debut ?? '' }),
            champ('Date de fin', { name: 'date_fin', type: 'date', value: tournoi.date_fin ?? '' }),
            el('label', { class: 'flex items-center gap-2 text-sm' },
                el('input', { type: 'checkbox', name: 'actif', checked: tournoi.actif, class: 'h-4 w-4 accent-green-500' }),
                'Tournoi actif',
            ),
            el('div', { class: 'sm:col-span-2' }, el('button', { type: 'submit', class: classeBouton }, 'Enregistrer les paramètres')),
        );
    }

    function ligneMatch(round, match) {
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
                                await api.mettreAJourScore(match.id, participant.id, score);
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

        return el('li', { class: 'flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-800 p-3', 'data-match': match.id },
            el('span', { class: 'w-20 text-sm text-slate-400' }, `Match ${match.numero_match}`),
            el('div', { class: 'flex-1' }, formulaireScores),
            el('button', {
                type: 'button', class: classeBoutonDanger,
                onClick: (e) => {
                    if (confirm(`Supprimer le match ${match.numero_match} de ce round ?`)) {
                        agir(e.currentTarget, () => api.supprimerMatch(round.id, match.id), `Match ${match.numero_match} supprimé.`);
                    }
                },
            }, 'Supprimer'),
        );
    }

    function formulaireNouveauMatch(round, equipes) {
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

    function sectionRounds({ rounds, equipes }) {
        const numeroSuivant = Math.max(0, ...rounds.map((r) => r.numero_round)) + 1;

        return el('div', {},
            el('div', { class: 'mb-4 flex items-center justify-between' },
                el('h2', { class: 'text-xl font-semibold' }, 'Rounds, matchs et scores'),
                el('button', {
                    type: 'button', class: classeBouton, 'data-ajouter-round': '',
                    onClick: (e) => agir(e.currentTarget, () => api.creerRound(numeroSuivant), `Round ${numeroSuivant} créé.`),
                }, `Ajouter le round ${numeroSuivant}`),
            ),
            rounds.length === 0
                ? el('p', { class: 'text-slate-400' }, "Aucun round. Avec 12 équipes en élimination directe, il en faut 4 (4 équipes sont exemptées du premier).")
                : rounds.map((round) =>
                    el('section', { class: 'mb-6 rounded-xl border border-white/10 bg-slate-900 p-4', 'data-round': round.numero_round },
                        el('div', { class: 'mb-3 flex items-center justify-between' },
                            el('h3', { class: 'font-semibold' }, titreRound(round.numero_round, rounds.length)),
                            el('button', {
                                type: 'button', class: classeBoutonDanger,
                                onClick: (e) => {
                                    if (confirm(`Supprimer le round ${round.numero_round} et tous ses matchs ?`)) {
                                        agir(e.currentTarget, () => api.supprimerRound(round.id), `Round ${round.numero_round} supprimé.`);
                                    }
                                },
                            }, 'Supprimer le round'),
                        ),
                        round.matchs.length === 0
                            ? el('p', { class: 'text-sm text-slate-500' }, 'Aucun match.')
                            : el('ul', { class: 'space-y-2' }, round.matchs.map((m) => ligneMatch(round, m))),
                        formulaireNouveauMatch(round, equipes),
                    ),
                ),
        );
    }

    function afficher(donnees) {
        remplacerContenu(zone,
            el('section', { class: 'mb-10 rounded-xl border border-white/10 bg-slate-900 p-6', id: 'parametres' },
                el('h2', { class: 'mb-4 text-xl font-semibold' }, 'Paramètres'),
                formulaireParametres(donnees),
            ),
            el('section', { id: 'matchs' }, sectionRounds(donnees)),
        );
    }

    remplacerContenu(conteneur, api.MODE_FICTIF ? bandeauDonneesFictives(reinitialiserEtRecharger) : null, message, zone);
    return recharger();
}

const conteneur = document.querySelector('[data-vue="gestion-tournoi"]');
if (conteneur) {
    initialiserGestionTournoi(conteneur);
}
