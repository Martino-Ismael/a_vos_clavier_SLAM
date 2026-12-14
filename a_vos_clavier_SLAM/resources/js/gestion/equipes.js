// Vue « Dashboard de gestion des équipes et des joueurs » (administrateurs).

import { avatarEquipe, el, remplacerContenu } from '../dom';
import { bandeauDonneesFictives, reinitialiserEtRecharger } from '../tournoi/commun';
import * as api from '../tournoi/api';
import { classeBouton, classeBoutonDanger, classeBoutonSecondaire, classeChamp, executer, zoneMessage } from './commun';

export function initialiserGestionEquipes(conteneur) {
    const message = zoneMessage();
    const zone = el('div');
    // Équipe ou joueur en cours de modification (formulaire ouvert)
    const etat = { renommage: null, modificationJoueur: null };

    async function recharger() {
        try {
            afficher(await api.chargerTout());
        } catch (erreur) {
            remplacerContenu(zone, el('p', { class: 'text-red-400' }, erreur.message));
        }
    }

    // Exécute une action, puis réaffiche avec les données à jour
    async function agir(bouton, action, succes) {
        if (await executer(message, bouton, action, succes)) {
            etat.renommage = null;
            etat.modificationJoueur = null;
            await recharger();
        }
    }

    function carteEquipe(equipe, joueurs) {
        const disponibles = joueurs.filter((j) => !equipe.joueurs.some((membre) => membre.id === j.id));

        const titre = etat.renommage === equipe.id
            ? el('form', {
                class: 'flex flex-1 gap-2',
                'data-renommer': equipe.id,
                onSubmit: (e) => {
                    e.preventDefault();
                    const nom = new FormData(e.target).get('nom');
                    agir(e.submitter, () => api.renommerEquipe(equipe.id, nom), `Équipe renommée en « ${nom} ».`);
                },
            },
                el('input', { name: 'nom', value: equipe.nom, required: true, maxlength: 255, 'aria-label': "Nom de l'équipe", class: classeChamp }),
                el('button', { type: 'submit', class: classeBouton }, 'Enregistrer'),
                el('button', { type: 'button', class: classeBoutonSecondaire, onClick: () => { etat.renommage = null; recharger(); } }, 'Annuler'),
            )
            : el('h3', { class: 'flex-1 truncate font-semibold', title: equipe.nom }, equipe.nom);

        const ajout = el('form', {
            class: 'mt-3 flex gap-2',
            'data-ajouter-joueur': equipe.id,
            onSubmit: (e) => {
                e.preventDefault();
                const joueurId = new FormData(e.target).get('joueur');
                const joueur = joueurs.find((j) => j.id === joueurId);
                agir(e.submitter, () => api.ajouterJoueurAEquipe(equipe.id, joueurId), `${joueur?.tagname} ajouté à ${equipe.nom}.`);
            },
        },
            el('select', { name: 'joueur', required: true, 'aria-label': `Joueur à ajouter à ${equipe.nom}`, class: `${classeChamp} py-1.5 text-sm` },
                el('option', { value: '' }, disponibles.length ? 'Ajouter un joueur…' : 'Aucun joueur disponible'),
                disponibles.map((j) => el('option', { value: j.id }, j.tagname)),
            ),
            el('button', { type: 'submit', class: classeBoutonSecondaire, disabled: disponibles.length === 0 }, 'Ajouter'),
        );

        return el('article', { class: 'rounded-xl border border-white/10 bg-slate-900 p-4', 'data-equipe': equipe.id },
            el('div', { class: 'flex items-center gap-3' },
                avatarEquipe(equipe, 'h-10 w-10 text-sm'),
                titre,
                etat.renommage === equipe.id ? null : el('button', {
                    type: 'button', class: classeBoutonSecondaire,
                    onClick: () => { etat.renommage = equipe.id; recharger(); },
                }, 'Renommer'),
                etat.renommage === equipe.id ? null : el('button', {
                    type: 'button', class: classeBoutonDanger, 'data-retirer-equipe': equipe.id,
                    onClick: (e) => {
                        if (confirm(`Retirer « ${equipe.nom} » du tournoi ? Ses matchs perdront cette équipe.`)) {
                            agir(e.currentTarget, () => api.supprimerEquipe(equipe.id), `« ${equipe.nom} » a été retirée du tournoi.`);
                        }
                    },
                }, 'Retirer'),
            ),
            el('p', { class: 'mt-3 text-xs uppercase tracking-wider text-slate-400' }, `Joueurs (${equipe.joueurs.length})`),
            equipe.joueurs.length === 0
                ? el('p', { class: 'mt-1 text-sm text-slate-500' }, 'Aucun joueur')
                : el('ul', { class: 'mt-2 flex flex-wrap gap-2' }, equipe.joueurs.map((joueur) =>
                    el('li', { class: 'flex items-center gap-1 rounded-full bg-slate-800 py-1 pl-3 pr-1 text-sm' },
                        joueur.tagname,
                        el('button', {
                            type: 'button',
                            class: 'rounded-full px-2 text-slate-400 hover:bg-red-500/20 hover:text-red-400',
                            'aria-label': `Retirer ${joueur.tagname} de ${equipe.nom}`,
                            'data-retirer-joueur': joueur.id,
                            onClick: (e) => agir(e.currentTarget, () => api.retirerJoueurDEquipe(equipe.id, joueur.id), `${joueur.tagname} retiré de ${equipe.nom}.`),
                        }, '×'),
                    ),
                )),
            ajout,
        );
    }

    function ligneJoueur(joueur) {
        if (etat.modificationJoueur === joueur.id) {
            return el('tr', { 'data-joueur': joueur.id },
                el('td', { colspan: 3, class: 'py-2' },
                    el('form', {
                        class: 'flex flex-wrap gap-2',
                        onSubmit: (e) => {
                            e.preventDefault();
                            const d = Object.fromEntries(new FormData(e.target));
                            agir(e.submitter, () => api.modifierJoueur(joueur.id, d), `Joueur « ${d.tagname} » modifié.`);
                        },
                    },
                        el('input', { name: 'tagname', value: joueur.tagname, required: true, maxlength: 255, 'aria-label': 'Tagname', class: `${classeChamp} max-w-xs` }),
                        el('input', { name: 'url_avatar', value: joueur.url_avatar ?? '', placeholder: "URL de l'avatar (facultatif)", 'aria-label': "URL de l'avatar", class: `${classeChamp} max-w-xs` }),
                        el('button', { type: 'submit', class: classeBouton }, 'Enregistrer'),
                        el('button', { type: 'button', class: classeBoutonSecondaire, onClick: () => { etat.modificationJoueur = null; recharger(); } }, 'Annuler'),
                    ),
                ),
            );
        }

        return el('tr', { 'data-joueur': joueur.id },
            el('td', { class: 'py-2 font-medium' }, joueur.tagname),
            el('td', { class: 'py-2 text-slate-400' }, joueur.equipes.map((e) => e.nom).join(', ') || 'Sans équipe'),
            el('td', { class: 'py-2 text-right' },
                el('span', { class: 'inline-flex gap-2' },
                    el('button', { type: 'button', class: classeBoutonSecondaire, onClick: () => { etat.modificationJoueur = joueur.id; recharger(); } }, 'Modifier'),
                    el('button', {
                        type: 'button', class: classeBoutonDanger, 'data-supprimer-joueur': joueur.id,
                        onClick: (e) => {
                            if (confirm(`Supprimer définitivement le joueur « ${joueur.tagname} » ?`)) {
                                agir(e.currentTarget, () => api.supprimerJoueur(joueur.id), `Joueur « ${joueur.tagname} » supprimé.`);
                            }
                        },
                    }, 'Supprimer'),
                ),
            ),
        );
    }

    function afficher(donnees) {
        const creationJoueur = el('form', {
            class: 'mb-4 flex flex-wrap items-end gap-2',
            'data-creer-joueur': '',
            onSubmit: (e) => {
                e.preventDefault();
                const d = Object.fromEntries(new FormData(e.target));
                agir(e.submitter, () => api.creerJoueur(d), `Joueur « ${d.tagname} » créé.`);
            },
        },
            el('div', { class: 'flex-1' },
                el('label', { for: 'nouveau-tagname', class: 'mb-1 block text-sm' }, 'Tagname'),
                el('input', { id: 'nouveau-tagname', name: 'tagname', required: true, maxlength: 255, class: classeChamp }),
            ),
            el('div', { class: 'flex-1' },
                el('label', { for: 'nouvel-avatar', class: 'mb-1 block text-sm' }, "URL de l'avatar (facultatif)"),
                el('input', { id: 'nouvel-avatar', name: 'url_avatar', class: classeChamp }),
            ),
            el('button', { type: 'submit', class: classeBouton }, 'Créer le joueur'),
        );

        remplacerContenu(zone,
            el('section', { class: 'mb-10' },
                el('h2', { class: 'mb-4 text-xl font-semibold' }, `Équipes (${donnees.equipes.length}/${api.NB_EQUIPES_MAX})`),
                donnees.equipes.length === 0
                    ? el('p', { class: 'text-slate-400' }, 'Aucune équipe inscrite.')
                    : el('div', { class: 'grid gap-4 lg:grid-cols-2' }, donnees.equipes.map((e) => carteEquipe(e, donnees.joueurs))),
            ),
            el('section', {},
                el('h2', { class: 'mb-4 text-xl font-semibold' }, `Joueurs (${donnees.joueurs.length})`),
                creationJoueur,
                el('table', { class: 'w-full text-sm' },
                    el('thead', { class: 'text-left text-slate-400' },
                        el('tr', {},
                            el('th', { class: 'pb-2 font-medium' }, 'Tagname'),
                            el('th', { class: 'pb-2 font-medium' }, 'Équipes'),
                            el('th', { class: 'pb-2' }, el('span', { class: 'sr-only' }, 'Actions')),
                        ),
                    ),
                    el('tbody', { class: 'divide-y divide-white/5' }, donnees.joueurs.map(ligneJoueur)),
                ),
            ),
        );
    }

    remplacerContenu(conteneur, api.MODE_FICTIF ? bandeauDonneesFictives(reinitialiserEtRecharger) : null, message, zone);
    return recharger();
}

const conteneur = document.querySelector('[data-vue="gestion-equipes"]');
if (conteneur) {
    initialiserGestionEquipes(conteneur);
}
