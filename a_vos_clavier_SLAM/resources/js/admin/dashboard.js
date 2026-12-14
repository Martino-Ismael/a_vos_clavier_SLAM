// Vue « Dashboard de gestion des paramètres du tournoi » (page /admin, route 12) :
// une seule page pour tout ce que gère l'administrateur (routes 9 à 13).
// Chaque section est dans son fichier : parametres.js, matchs.js, equipes.js.

import * as api from '../api';
import { el, remplacerContenu } from '../dom';
import { enveloppeMessage, executer, zoneMessage } from '../formulaires';
import { bandeauDonneesFictives, reinitialiserEtRecharger } from '../tournoi/commun';
import { sectionClassement, sectionEquipes, sectionUtilisateurs } from './equipes';
import { sectionMatchs } from './matchs';
import { sectionParametres } from './parametres';

export function initialiserAdministration(conteneur) {
    const message = zoneMessage();
    const zone = el('div');
    // Équipe en cours de renommage (formulaire ouvert)
    const etat = { renommage: null };

    async function recharger() {
        try {
            afficher(await api.chargerAdministration());
        } catch (erreur) {
            remplacerContenu(zone, el('p', { class: 'text-red-400' }, erreur.message));
        }
    }

    // Lance une action de l'API ; si elle réussit, réaffiche avec les données à jour
    async function agir(bouton, action, succes) {
        if (await executer(message, bouton, action, succes)) {
            etat.renommage = null;
            await recharger();
        }
    }

    const outils = { agir, recharger, etat, message };

    function afficher(donnees) {
        remplacerContenu(zone,
            sectionParametres(donnees, outils),
            sectionMatchs(donnees, outils),
            sectionClassement(donnees, outils),
            sectionEquipes(donnees, outils),
            sectionUtilisateurs(donnees),
        );
    }

    remplacerContenu(conteneur,
        api.MODE_FICTIF ? bandeauDonneesFictives(reinitialiserEtRecharger) : null,
        enveloppeMessage(message),
        zone,
    );
    return recharger();
}

const conteneur = document.querySelector('[data-vue="admin"]');
if (conteneur) {
    initialiserAdministration(conteneur);
}
