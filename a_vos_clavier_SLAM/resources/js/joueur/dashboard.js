// Vue « Dashboard gestion équipe + joueur » (page /dashboard, routes 7 et 8) :
// le joueur connecté gère son profil et SON équipe (nom, image, membres,
// demande d'inscription au tournoi).

import * as api from '../api';
import { avatarEquipe, el, remplacerContenu } from '../dom';
import { champ, classeBouton, classeBoutonDanger, classeBoutonSecondaire, classeCarte, enveloppeMessage, executer, zoneMessage } from '../formulaires';
import { badgeInscription, bandeauDonneesFictives, PAGES, reinitialiserEtRecharger } from '../tournoi/commun';
import { estMoi, monEquipe, personneConnectee } from './commun';

export function initialiserDashboardJoueur(conteneur) {
    const personne = personneConnectee(conteneur);
    api.utilisateurConnecte(personne);

    const message = zoneMessage();
    const zone = el('div');
    // Formulaire de modification de l'équipe ouvert ou non
    const etat = { modificationEquipe: false };

    async function recharger() {
        try {
            afficher(await api.listerEquipes());
        } catch (erreur) {
            remplacerContenu(zone, el('p', { class: 'text-red-400' }, erreur.message));
        }
    }

    async function agir(bouton, action, succes) {
        if (await executer(message, bouton, action, succes)) {
            etat.modificationEquipe = false;
            await recharger();
        }
    }

    // ---------- Route 7 : mon profil ----------

    function sectionProfil() {
        return el('section', { class: classeCarte, 'data-profil': '' },
            el('h2', { class: 'mb-4 text-xl font-semibold' }, 'Mon profil'),
            el('form', {
                class: 'grid gap-4',
                onSubmit: (e) => {
                    e.preventDefault();
                    const d = Object.fromEntries(new FormData(e.target));
                    agir(e.submitter, async () => {
                        Object.assign(personne, await api.modifierProfil(d));
                    }, 'Profil enregistré.');
                },
            },
                champ('Nom', { name: 'name', value: personne.name, required: true, maxlength: 255, autocomplete: 'name' }),
                champ('Adresse e-mail', { name: 'email', type: 'email', value: personne.email, required: true, maxlength: 255, autocomplete: 'email' }),
                el('div', {}, el('button', { type: 'submit', class: classeBouton }, 'Enregistrer mon profil')),
            ),
        );
    }

    // ---------- Route 8 : mon équipe ----------

    function blocInscription(equipe) {
        const bouton = (libelle) => el('button', {
            type: 'button', class: classeBouton, 'data-inscrire': equipe.id,
            onClick: (e) => agir(e.currentTarget, () => api.inscrireEquipe(equipe.id), "Demande d'inscription envoyée. Un administrateur va la valider."),
        }, libelle);

        const contenu = {
            non_inscrite: [el('p', { class: 'text-sm text-slate-400' }, "Ton équipe ne participe pas encore au tournoi."), bouton('Inscrire mon équipe au tournoi')],
            en_attente: [el('p', { class: 'text-sm text-slate-400' }, 'Un administrateur doit valider ta demande.')],
            validee: [el('a', { href: PAGES.scores, class: 'text-sm text-green-400 hover:underline' }, 'Voir les scores du tournoi →')],
            refusee: [el('p', { class: 'text-sm text-slate-400' }, 'Ta demande a été refusée. Tu peux la renvoyer.'), bouton("Redemander l'inscription")],
        }[equipe.inscription] ?? [];

        return el('div', { class: 'mt-4 flex flex-wrap items-center gap-3 rounded-lg bg-slate-800 p-4', 'data-bloc-inscription': '' },
            badgeInscription(equipe.inscription),
            contenu,
        );
    }

    function formulaireEquipe(equipe) {
        return el('form', {
            class: 'mt-4 grid gap-4 rounded-lg bg-slate-800 p-4',
            'data-modifier-equipe': equipe.id,
            onSubmit: (e) => {
                e.preventDefault();
                const d = Object.fromEntries(new FormData(e.target));
                agir(e.submitter, () => api.modifierMonEquipe(equipe.id, d), 'Équipe enregistrée.');
            },
        },
            champ("Nom de l'équipe", { name: 'nom', value: equipe.nom, required: true, maxlength: 255 }),
            champ("URL de l'image (laisser vide pour garder l'image actuelle)", { name: 'url_image', value: equipe.url_image, maxlength: 255 }),
            el('div', { class: 'flex gap-2' },
                el('button', { type: 'submit', class: classeBouton }, 'Enregistrer'),
                el('button', { type: 'button', class: classeBoutonSecondaire, onClick: () => { etat.modificationEquipe = false; recharger(); } }, 'Annuler'),
            ),
        );
    }

    function ligneMembre(equipe, joueur) {
        const moi = estMoi(joueur, personne);

        return el('li', { class: 'flex items-center justify-between gap-3 py-2', 'data-membre': joueur.user_id },
            el('span', { class: 'font-medium' }, joueur.tagname, moi ? el('span', { class: 'ml-2 text-xs text-slate-400' }, '(toi)') : null),
            el('button', {
                type: 'button', class: classeBoutonDanger,
                onClick: (e) => {
                    const question = moi ? `Quitter l'équipe « ${equipe.nom} » ?` : `Retirer ${joueur.tagname} de l'équipe ?`;
                    if (confirm(question)) {
                        agir(e.currentTarget, () => api.retirerMembre(equipe.id, joueur.user_id),
                            moi ? `Tu as quitté l'équipe « ${equipe.nom} ».` : `${joueur.tagname} a été retiré de l'équipe.`);
                    }
                },
            }, moi ? "Quitter l'équipe" : 'Retirer'),
        );
    }

    function sectionEquipe(equipe) {
        if (!equipe) {
            return el('section', { class: classeCarte, 'data-mon-equipe': '' },
                el('h2', { class: 'mb-2 text-xl font-semibold' }, 'Mon équipe'),
                el('p', { class: 'text-slate-400' }, "Tu n'as pas encore d'équipe."),
                el('a', { href: PAGES.creerEquipe, class: `${classeBouton} mt-4 inline-block` }, 'Créer ou rejoindre une équipe'),
            );
        }

        return el('section', { class: classeCarte, 'data-mon-equipe': equipe.id },
            el('div', { class: 'flex items-center gap-4' },
                avatarEquipe(equipe, 'h-14 w-14 text-lg'),
                el('div', { class: 'min-w-0 flex-1' },
                    el('p', { class: 'text-xs uppercase tracking-wider text-slate-400' }, 'Mon équipe'),
                    el('h2', { class: 'truncate text-2xl font-semibold', title: equipe.nom }, equipe.nom),
                ),
                etat.modificationEquipe
                    ? null
                    : el('button', { type: 'button', class: classeBoutonSecondaire, onClick: () => { etat.modificationEquipe = true; recharger(); } }, "Modifier l'équipe"),
            ),
            etat.modificationEquipe ? formulaireEquipe(equipe) : null,
            blocInscription(equipe),
            el('h3', { class: 'mt-6 text-xs uppercase tracking-wider text-slate-400' }, `Joueurs (${equipe.joueurs.length})`),
            el('ul', { class: 'mt-2 divide-y divide-white/5' }, equipe.joueurs.map((j) => ligneMembre(equipe, j))),
        );
    }

    function afficher(equipes) {
        remplacerContenu(zone,
            el('div', { class: 'grid items-start gap-8 lg:grid-cols-3' },
                el('div', { class: 'lg:col-span-2' }, sectionEquipe(monEquipe(equipes, personne))),
                sectionProfil(),
            ),
        );
    }

    remplacerContenu(conteneur,
        api.MODE_FICTIF ? bandeauDonneesFictives(reinitialiserEtRecharger) : null,
        enveloppeMessage(message),
        zone,
    );
    return recharger();
}

const conteneur = document.querySelector('[data-vue="dashboard-joueur"]');
if (conteneur) {
    initialiserDashboardJoueur(conteneur);
}
