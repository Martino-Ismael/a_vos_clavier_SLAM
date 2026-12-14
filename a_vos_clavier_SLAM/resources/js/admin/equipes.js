// Administration, sections « Classement », « Équipes » et « Utilisateurs »
// (routes 11, 9 et 10). L'administrateur gère TOUTES les équipes ; ce sont
// les joueurs qui créent la leur (page /equipes/creer).

import * as api from '../api';
import { avatarEquipe, el } from '../dom';
import { classeBouton, classeBoutonDanger, classeBoutonSecondaire, classeCarte, classeChamp } from '../formulaires';
import { badgeInscription } from '../tournoi/commun';

// Ordre d'affichage : d'abord les inscriptions à traiter
const ORDRE_INSCRIPTION = { en_attente: 0, validee: 1, non_inscrite: 2, refusee: 3 };

// ---------------------------------------------------------------------------
// Classement : corriger les points de tournoi d'une équipe (route 11)
// ---------------------------------------------------------------------------

export function sectionClassement({ equipes }, { agir }) {
    const inscrites = equipes
        .filter((e) => e.inscription === 'validee')
        .sort((a, b) => b.points_tournoi - a.points_tournoi || a.nom.localeCompare(b.nom, 'fr'));

    return el('section', { id: 'classement', class: 'mb-12 scroll-mt-6' },
        el('h2', { class: 'mb-1 text-xl font-semibold' }, 'Classement'),
        el('p', { class: 'mb-4 text-sm text-slate-400' }, "Les points de tournoi sont différents du score d'un match. Corrige-les ici si besoin."),
        inscrites.length === 0
            ? el('p', { class: 'text-slate-400' }, 'Aucune équipe inscrite.')
            : el('div', { class: classeCarte },
                el('table', { class: 'w-full text-sm' },
                    el('thead', { class: 'text-left text-slate-400' },
                        el('tr', {},
                            el('th', { class: 'w-14 pb-2 font-medium' }, 'Place'),
                            el('th', { class: 'pb-2 font-medium' }, 'Équipe'),
                            el('th', { class: 'pb-2 text-right font-medium' }, 'Points'),
                        ),
                    ),
                    el('tbody', { class: 'divide-y divide-white/5' },
                        inscrites.map((equipe, i) =>
                            el('tr', { 'data-classement-equipe': equipe.id },
                                el('td', { class: 'py-2 text-slate-400' }, i + 1),
                                el('td', { class: 'py-2' }, el('span', { class: 'flex items-center gap-3' }, avatarEquipe(equipe), equipe.nom)),
                                el('td', { class: 'py-2' },
                                    el('form', {
                                        class: 'flex items-center justify-end gap-2',
                                        onSubmit: (e) => {
                                            e.preventDefault();
                                            const points = Number(new FormData(e.target).get('points_tournoi'));
                                            agir(e.submitter, () => api.corrigerPoints(equipe.id, points), `Points de « ${equipe.nom} » corrigés : ${points}.`);
                                        },
                                    },
                                        el('input', {
                                            type: 'number', name: 'points_tournoi', min: 0, step: 1, required: true, value: equipe.points_tournoi,
                                            'aria-label': `Points de ${equipe.nom}`,
                                            class: 'w-20 rounded-md border border-green-500/60 bg-black px-2 py-1 text-right tabular-nums focus:border-green-400 focus:outline-none',
                                        }),
                                        el('button', { type: 'submit', class: classeBoutonSecondaire }, 'Corriger'),
                                    ),
                                ),
                            ),
                        ),
                    ),
                ),
            ),
    );
}

// ---------------------------------------------------------------------------
// Équipes : renommer, supprimer, valider ou refuser l'inscription (route 9)
// ---------------------------------------------------------------------------

function carteEquipe(equipe, { agir, recharger, etat }) {
    const titre = etat.renommage === equipe.id
        ? el('form', {
            class: 'flex flex-1 gap-2',
            'data-renommer': equipe.id,
            onSubmit: (e) => {
                e.preventDefault();
                const nom = new FormData(e.target).get('nom');
                agir(e.submitter, () => api.renommerEquipe(equipe.id, nom), `Équipe renommée en « ${nom.trim()} ».`);
            },
        },
            el('input', { name: 'nom', value: equipe.nom, required: true, maxlength: 255, 'aria-label': "Nom de l'équipe", class: classeChamp }),
            el('button', { type: 'submit', class: classeBouton }, 'Enregistrer'),
            el('button', { type: 'button', class: classeBoutonSecondaire, onClick: () => { etat.renommage = null; recharger(); } }, 'Annuler'),
        )
        : el('h3', { class: 'min-w-0 flex-1 truncate font-semibold', title: equipe.nom }, equipe.nom);

    const decision = (inscription, libelle, classe) => el('button', {
        type: 'button', class: classe, [`data-${inscription === 'validee' ? 'valider' : 'refuser'}`]: equipe.id,
        onClick: (e) => agir(e.currentTarget, () => api.deciderInscription(equipe.id, inscription),
            inscription === 'validee' ? `« ${equipe.nom} » est inscrite au tournoi.` : `Inscription de « ${equipe.nom} » refusée.`),
    }, libelle);

    const decisions = {
        en_attente: [decision('validee', "Valider l'inscription", classeBouton), decision('refusee', 'Refuser', classeBoutonDanger)],
        refusee: [decision('validee', "Valider l'inscription", classeBoutonSecondaire)],
    }[equipe.inscription] ?? [];

    return el('article', { class: 'rounded-xl border border-white/10 bg-slate-900 p-4', 'data-equipe': equipe.id },
        el('div', { class: 'flex items-center gap-3' },
            avatarEquipe(equipe, 'h-10 w-10 text-sm'),
            titre,
            etat.renommage === equipe.id ? null : el('button', {
                type: 'button', class: classeBoutonSecondaire,
                onClick: () => { etat.renommage = equipe.id; recharger(); },
            }, 'Renommer'),
            etat.renommage === equipe.id ? null : el('button', {
                type: 'button', class: classeBoutonDanger, 'data-supprimer-equipe': equipe.id,
                onClick: (e) => {
                    if (confirm(`Supprimer « ${equipe.nom} » ? Ses joueurs et ses participations aux matchs seront supprimés aussi.`)) {
                        agir(e.currentTarget, () => api.supprimerEquipe(equipe.id), `« ${equipe.nom} » a été supprimée.`);
                    }
                },
            }, 'Supprimer'),
        ),
        el('div', { class: 'mt-3 flex flex-wrap items-center gap-2' }, badgeInscription(equipe.inscription), decisions),
        el('p', { class: 'mt-3 text-xs uppercase tracking-wider text-slate-400' }, `Joueurs (${equipe.joueurs.length})`),
        equipe.joueurs.length === 0
            ? el('p', { class: 'mt-1 text-sm text-slate-500' }, 'Aucun joueur')
            : el('ul', { class: 'mt-2 flex flex-wrap gap-2' },
                equipe.joueurs.map((joueur) => el('li', { class: 'rounded-full bg-slate-800 px-3 py-1 text-sm' }, joueur.tagname)),
            ),
    );
}

export function sectionEquipes({ equipes }, outils) {
    const validees = equipes.filter((e) => e.inscription === 'validee').length;
    const triees = [...equipes].sort((a, b) => (ORDRE_INSCRIPTION[a.inscription] ?? 9) - (ORDRE_INSCRIPTION[b.inscription] ?? 9));

    return el('section', { id: 'equipes', class: 'mb-12 scroll-mt-6' },
        el('h2', { class: 'mb-1 text-xl font-semibold' }, `Équipes (${validees}/${api.NB_EQUIPES_MAX} inscrites)`),
        el('p', { class: 'mb-4 text-sm text-slate-400' }, 'Les joueurs créent leur équipe et demandent son inscription ; tu la valides ou la refuses ici.'),
        equipes.length === 0
            ? el('p', { class: 'text-slate-400' }, "Aucune équipe pour l'instant.")
            : el('div', { class: 'grid gap-4 lg:grid-cols-2' }, triees.map((e) => carteEquipe(e, outils))),
    );
}

// ---------------------------------------------------------------------------
// Utilisateurs et joueurs (route 10) : consultation
// ---------------------------------------------------------------------------

export function sectionUtilisateurs({ utilisateurs }) {
    return el('section', { id: 'utilisateurs', class: 'mb-12 scroll-mt-6' },
        el('h2', { class: 'mb-4 text-xl font-semibold' }, `Utilisateurs (${utilisateurs.length})`),
        el('div', { class: `${classeCarte} overflow-x-auto` },
            el('table', { class: 'w-full text-sm' },
                el('thead', { class: 'text-left text-slate-400' },
                    el('tr', {},
                        el('th', { class: 'pb-2 font-medium' }, 'Nom'),
                        el('th', { class: 'pb-2 font-medium' }, 'E-mail'),
                        el('th', { class: 'pb-2 font-medium' }, 'Tagname'),
                        el('th', { class: 'pb-2 font-medium' }, 'Équipe'),
                    ),
                ),
                el('tbody', { class: 'divide-y divide-white/5' },
                    utilisateurs.map((u) =>
                        el('tr', { 'data-utilisateur': u.id },
                            el('td', { class: 'py-2' },
                                el('span', { class: 'flex items-center gap-2' },
                                    u.name,
                                    u.administrateur ? el('span', { class: 'rounded-full border border-green-500 px-2 py-0.5 text-xs text-green-400' }, 'Admin') : null,
                                ),
                            ),
                            el('td', { class: 'py-2 text-slate-400' }, u.email),
                            el('td', { class: 'py-2' }, u.tagname ?? el('span', { class: 'text-slate-500' }, '—')),
                            el('td', { class: 'py-2' }, u.equipe?.nom ?? el('span', { class: 'text-slate-500' }, 'Sans équipe')),
                        ),
                    ),
                ),
            ),
        ),
    );
}
