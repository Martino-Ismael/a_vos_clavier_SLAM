// Accès aux données : TOUTES les vues passent par ce fichier.
//
// Les adresses sont celles de routes/web.php (Tino) ; le format attendu pour
// chaque réponse est décrit dans docs/vues.md.
//
// Tant que les contrôleurs n'existent pas, MODE_FICTIF vaut true : les
// requêtes partent vers un serveur simulé (api-fictive.js) qui répond aux
// mêmes adresses avec des données fictives. Quand les contrôleurs sont
// écrits, passer MODE_FICTIF à false suffit.

import { definirUtilisateur, reinitialiser, requeteFictive } from './api-fictive';
import { requete as requeteServeur } from './http';

export { NB_EQUIPES_MAX, STATUTS_INSCRIPTION } from './regles';

export const MODE_FICTIF = true;

function requete(methode, url, donnees = undefined) {
    return MODE_FICTIF ? requeteFictive(methode, url, donnees) : requeteServeur(methode, url, donnees);
}

const ROUTES = {
    scores: '/api/scores',
    scoresRound: (round) => `/api/rounds/${round}/scores`,
    scoresMatch: (match) => `/api/matchs/${match}/scores`,
    bracket: '/api/bracket',
    equipes: '/api/equipes',
    equipe: (equipe) => `/api/equipes/${equipe}`,
    membres: (equipe) => `/api/equipes/${equipe}/membres`,
    membre: (equipe, user) => `/api/equipes/${equipe}/membres/${user}`,
    inscription: (equipe) => `/api/equipes/${equipe}/inscription`,
    profil: '/api/profil',
    // Cahier des charges C.6 et C.7 (GameController, RoundController, MatchController)
    jeu: (jeu) => `/api/jeux/${jeu}`,
    rounds: (tournoi) => `/api/tournois/${tournoi}/rounds`,
    round: (tournoi, round) => `/api/tournois/${tournoi}/rounds/${round}`,
    matchs: (round) => `/api/rounds/${round}/matchs`,
    match: (round, match) => `/api/rounds/${round}/matchs/${match}`,
    score: (tournoi, match) => `/api/tournois/${tournoi}/matchs/${match}/score`,
    admin: {
        equipes: '/api/admin/equipes',
        equipe: (equipe) => `/api/admin/equipes/${equipe}`,
        inscription: (equipe) => `/api/admin/equipes/${equipe}/inscription`,
        utilisateurs: '/api/admin/users',
        score: (match) => `/api/admin/matchs/${match}/score`,
        classement: (equipe) => `/api/admin/classement/${equipe}`,
        tournoi: '/api/admin/tournoi',
    },
};

// Les contrôleurs demandent l'identifiant (UUID) des rounds et des matchs à créer.
// crypto.randomUUID n'existe que sur https ou localhost : sinon, on le fabrique.
export function nouvelUuid() {
    if (globalThis.crypto?.randomUUID) {
        return globalThis.crypto.randomUUID();
    }
    const octets = globalThis.crypto.getRandomValues(new Uint8Array(16));
    octets[6] = (octets[6] & 0x0f) | 0x40; // version 4
    octets[8] = (octets[8] & 0x3f) | 0x80; // variante
    const hexa = [...octets].map((o) => o.toString(16).padStart(2, '0')).join('');
    return `${hexa.slice(0, 8)}-${hexa.slice(8, 12)}-${hexa.slice(12, 16)}-${hexa.slice(16, 20)}-${hexa.slice(20)}`;
}

// ---------------------------------------------------------------------------
// Consultation libre (routes 4, 5 et 6)
// ---------------------------------------------------------------------------

export const chargerTournoi = () => requete('GET', ROUTES.scores);
export const chargerBracket = () => requete('GET', ROUTES.bracket);
export const chargerRound = (roundId) => requete('GET', ROUTES.scoresRound(roundId));
export const chargerMatch = (matchId) => requete('GET', ROUTES.scoresMatch(matchId));
export const listerEquipes = () => requete('GET', ROUTES.equipes);

// ---------------------------------------------------------------------------
// Personne connectée : son équipe et son profil (routes 6, 7 et 8)
// ---------------------------------------------------------------------------

export const creerMonEquipe = ({ nom, url_image, tagname }) => requete('POST', ROUTES.equipes, { nom, url_image, tagname });
export const rejoindreEquipe = (equipeId, tagname) => requete('POST', ROUTES.membres(equipeId), { tagname });
export const inscrireEquipe = (equipeId) => requete('POST', ROUTES.inscription(equipeId));
export const modifierProfil = ({ name, email }) => requete('PUT', ROUTES.profil, { name, email });
export const modifierMonEquipe = (equipeId, { nom, url_image }) => requete('PUT', ROUTES.equipe(equipeId), { nom, url_image });
export const retirerMembre = (equipeId, userId) => requete('DELETE', ROUTES.membre(equipeId, userId));

// ---------------------------------------------------------------------------
// Administration (routes 9 à 13)
// ---------------------------------------------------------------------------

export async function chargerAdministration() {
    const tournoi = await requete('GET', ROUTES.admin.tournoi);

    const [jeu, equipes, utilisateurs, { rounds }] = await Promise.all([
        requete('GET', ROUTES.jeu(tournoi.jeu_id)),
        requete('GET', ROUTES.admin.equipes),
        requete('GET', ROUTES.admin.utilisateurs),
        requete('GET', ROUTES.scores),
    ]);

    return { tournoi, jeu, equipes, utilisateurs, rounds };
}

export const modifierTournoi = ({ nom, date_debut, date_fin, actif }) => requete('PUT', ROUTES.admin.tournoi, { nom, date_debut, date_fin, actif });
export const modifierJeu = (jeuId, { titre, url_image }) => requete('PUT', ROUTES.jeu(jeuId), { titre, url_image });

export const renommerEquipe = (equipeId, nom) => requete('PUT', ROUTES.admin.equipe(equipeId), { nom });
export const supprimerEquipe = (equipeId) => requete('DELETE', ROUTES.admin.equipe(equipeId));
// inscription : 'validee' ou 'refusee'
export const deciderInscription = (equipeId, inscription) => requete('PATCH', ROUTES.admin.inscription(equipeId), { inscription });

// « Create rounds in a tournament » : un tableau de rounds, chacun avec son id
export const creerRound = (tournoiId, numeroRound) => requete('POST', ROUTES.rounds(tournoiId), { rounds: [{ id: nouvelUuid(), numero_round: numeroRound }] });
export const supprimerRound = (tournoiId, roundId) => requete('DELETE', ROUTES.round(tournoiId, roundId));
export const creerMatch = (roundId, numeroMatch, equipeIds) => requete('POST', ROUTES.matchs(roundId), { id: nouvelUuid(), numero_match: numeroMatch, equipes: equipeIds });
export const supprimerMatch = (roundId, matchId) => requete('DELETE', ROUTES.match(roundId, matchId));

// « Update match points » du cahier des charges : le score d'UNE équipe dans un match
export const mettreAJourScore = (tournoiId, matchId, equipeId, score) => requete('PUT', ROUTES.score(tournoiId, matchId), { equipe_id: equipeId, score });
export const remettreScoreAZero = (matchId) => requete('DELETE', ROUTES.admin.score(matchId));
export const corrigerPoints = (equipeId, points) => requete('PUT', ROUTES.admin.classement(equipeId), { points_tournoi: points });

// ---------------------------------------------------------------------------
// Données fictives
// ---------------------------------------------------------------------------

// Le vrai serveur connaît la personne connectée grâce à la session ;
// le serveur fictif a besoin qu'on la lui donne.
export function utilisateurConnecte(personne) {
    if (MODE_FICTIF) {
        definirUtilisateur(personne);
    }
}

export const reinitialiserDonneesFictives = reinitialiser;
