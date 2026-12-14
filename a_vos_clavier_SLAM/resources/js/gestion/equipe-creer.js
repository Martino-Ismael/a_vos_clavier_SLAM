// Vue « Création d'une équipe » : formulaire + compteur x/12.

import { afficherMessage } from '../dom';
import { chargerTout, creerEquipe, MODE_FICTIF, NB_EQUIPES_MAX } from '../tournoi/api';
import { bandeauDonneesFictives, reinitialiserEtRecharger } from '../tournoi/commun';
import { executer } from './commun';

export async function initialiserCreationEquipe(formulaire) {
    if (MODE_FICTIF) {
        formulaire.before(bandeauDonneesFictives(reinitialiserEtRecharger));
    }
    const compteur = formulaire.querySelector('[data-compteur]');
    const message = formulaire.querySelector('[data-message]');
    const bouton = formulaire.querySelector('[type="submit"]');

    async function mettreAJourCompteur() {
        const { equipes } = await chargerTout();
        compteur.textContent = `${equipes.length}/${NB_EQUIPES_MAX} équipes inscrites`;
        const complet = equipes.length >= NB_EQUIPES_MAX;
        formulaire.querySelectorAll('input, button').forEach((champ) => { champ.disabled = complet; });
        if (complet) {
            afficherMessage(message, `Le tournoi est complet (${NB_EQUIPES_MAX} équipes) : retirez une équipe pour en inscrire une autre.`);
        }
        return complet;
    }

    formulaire.addEventListener('submit', async (evenement) => {
        evenement.preventDefault();
        const donnees = Object.fromEntries(new FormData(formulaire));

        const reussi = await executer(message, bouton,
            () => creerEquipe({ nom: donnees.nom, url_image: donnees.url_image }),
            `Équipe « ${donnees.nom?.trim()} » inscrite au tournoi.`,
        );

        if (reussi) {
            formulaire.reset();
            const complet = await mettreAJourCompteur();
            if (!complet) {
                afficherMessage(message, `Équipe « ${donnees.nom.trim()} » inscrite au tournoi.`, 'succes');
            }
        }
    });

    try {
        await mettreAJourCompteur();
    } catch (erreur) {
        afficherMessage(message, erreur.message);
    }
}

const formulaire = document.querySelector('[data-vue="creer-equipe"]');
if (formulaire) {
    initialiserCreationEquipe(formulaire);
}
