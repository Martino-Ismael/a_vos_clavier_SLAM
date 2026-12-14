// Vue « Création d'une équipe » (page /equipes/creer, route 6) :
// un joueur sans équipe crée la sienne ou rejoint une équipe existante.

import * as api from '../api';
import { afficherMessage, avatarEquipe, el, remplacerContenu } from '../dom';
import { champ, classeBouton, classeBoutonSecondaire, classeCarte, classeChamp, enveloppeMessage, executer, zoneMessage } from '../formulaires';
import { bandeauDonneesFictives, PAGES, reinitialiserEtRecharger } from '../tournoi/commun';
import { monEquipe, personneConnectee } from './commun';

export function initialiserCreationEquipe(conteneur) {
    const personne = personneConnectee(conteneur);
    api.utilisateurConnecte(personne);

    const message = zoneMessage();
    const zone = el('div');

    async function recharger() {
        try {
            afficher(await api.listerEquipes());
        } catch (erreur) {
            remplacerContenu(zone, el('p', { class: 'text-red-400' }, erreur.message));
        }
    }

    async function agir(bouton, action, succes) {
        if (await executer(message, bouton, action, succes)) {
            await recharger();
        }
    }

    function dejaMembre(equipe) {
        return el('div', { class: `${classeCarte} max-w-xl`, 'data-deja-membre': equipe.id },
            el('div', { class: 'flex items-center gap-3' },
                avatarEquipe(equipe, 'h-12 w-12 text-base'),
                el('p', {}, "Tu fais partie de l'équipe ",el('strong', {}, equipe.nom), '.'),
            ),
            el('p', { class: 'mt-3 text-sm text-slate-400' }, 'Un joueur ne peut être que dans une seule équipe. Depuis ton tableau de bord, tu peux gérer ton équipe et demander son inscription au tournoi.'),
            el('a', { href: PAGES.dashboard, class: `${classeBouton} mt-4 inline-block` }, 'Gérer mon équipe'),
        );
    }

    function formulaireCreation(nombreEquipes) {
        const complet = nombreEquipes >= api.NB_EQUIPES_MAX;

        return el('section', { class: classeCarte, 'data-creer-equipe': '' },
            el('h2', { class: 'mb-1 text-xl font-semibold' }, 'Créer mon équipe'),
            el('p', { class: 'mb-4 text-sm text-slate-400', 'data-compteur': '' }, `${nombreEquipes}/${api.NB_EQUIPES_MAX} équipes dans le tournoi`),
            complet
                ? el('p', { class: 'mb-4 rounded-md bg-amber-500/10 px-4 py-2 text-sm text-amber-300' }, `Le tournoi est complet (${api.NB_EQUIPES_MAX} équipes) : rejoins une équipe existante.`)
                : null,
            el('form', {
                class: 'grid gap-4',
                onSubmit: (e) => {
                    e.preventDefault();
                    const d = Object.fromEntries(new FormData(e.target));
                    agir(e.submitter, () => api.creerMonEquipe(d), `Équipe « ${d.nom.trim()} » créée. Tu peux maintenant demander son inscription au tournoi.`);
                },
            },
                champ("Nom de l'équipe", { name: 'nom', required: true, maxlength: 255, disabled: complet }),
                el('div', {},
                    champ("URL de l'image", { name: 'url_image', required: true, maxlength: 255, disabled: complet, placeholder: 'https://… ou images/equipes/mon-equipe.png', 'aria-describedby': 'aide-image' }),
                    el('p', { id: 'aide-image', class: 'mt-1 text-xs text-slate-400' }, "Le logo de l'équipe, affiché dans le bracket et les scores."),
                ),
                champ('Ton tagname (ton pseudo de joueur)', { name: 'tagname', id: 'champ-tagname-creation', required: true, maxlength: 255, disabled: complet }),
                el('div', {}, el('button', { type: 'submit', class: classeBouton, disabled: complet }, "Créer l'équipe")),
            ),
        );
    }

    function listeRejoindre(equipes) {
        const tagname = el('input', { id: 'champ-tagname-rejoindre', name: 'tagname', required: true, maxlength: 255, class: classeChamp });

        const rejoindre = (equipe) => (e) => {
            const valeur = tagname.value.trim();
            if (!valeur) {
                afficherMessage(message, 'Indique ton tagname avant de rejoindre une équipe.');
                tagname.focus();
                return;
            }
            agir(e.currentTarget, () => api.rejoindreEquipe(equipe.id, valeur), `Tu as rejoint l'équipe « ${equipe.nom} ».`);
        };

        return el('section', { class: classeCarte, 'data-rejoindre': '' },
            el('h2', { class: 'mb-4 text-xl font-semibold' }, 'Rejoindre une équipe'),
            el('div', { class: 'mb-4' },
                el('label', { for: 'champ-tagname-rejoindre', class: 'mb-1 block text-sm' }, 'Ton tagname (ton pseudo de joueur)'),
                tagname,
            ),
            equipes.length === 0
                ? el('p', { class: 'text-slate-400' }, "Aucune équipe pour l'instant : crée la première !")
                : el('ul', { class: 'divide-y divide-white/5' },
                    equipes.map((equipe) =>
                        el('li', { class: 'flex items-center gap-3 py-2', 'data-equipe': equipe.id },
                            avatarEquipe(equipe),
                            el('span', { class: 'min-w-0 flex-1' },
                                el('span', { class: 'block truncate font-medium', title: equipe.nom }, equipe.nom),
                                el('span', { class: 'text-xs text-slate-400' }, `${equipe.joueurs.length} joueur${equipe.joueurs.length > 1 ? 's' : ''}`),
                            ),
                            el('button', { type: 'button', class: classeBoutonSecondaire, 'data-rejoindre-equipe': equipe.id, onClick: rejoindre(equipe) }, 'Rejoindre'),
                        ),
                    ),
                ),
        );
    }

    function afficher(equipes) {
        const mienne = monEquipe(equipes, personne);

        remplacerContenu(zone,
            mienne
                ? dejaMembre(mienne)
                : el('div', { class: 'grid items-start gap-8 lg:grid-cols-2' }, formulaireCreation(equipes.length), listeRejoindre(equipes)),
        );
    }

    remplacerContenu(conteneur,
        api.MODE_FICTIF ? bandeauDonneesFictives(reinitialiserEtRecharger) : null,
        enveloppeMessage(message),
        zone,
    );
    return recharger();
}

const conteneur = document.querySelector('[data-vue="equipe-creer"]');
if (conteneur) {
    initialiserCreationEquipe(conteneur);
}
