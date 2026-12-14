// Accès aux données du tournoi : TOUTES les vues passent par ce fichier.
//
// Tant que l'API du tournoi n'existe pas, MODE_FICTIF vaut true : les vues
// utilisent des données fictives, gardées dans le navigateur (localStorage),
// ce qui permet de tester tous les écrans. Quand les routes de Tino existent :
//   1. passer MODE_FICTIF à false ;
//   2. ajuster ROUTES (et assembler() si les noms des champs JSON diffèrent).

import { ErreurApi, requete } from '../http';
import { creerDonneesFictives } from './donnees-fictives';

export const MODE_FICTIF = true;

// Un seul tournoi, 12 équipes (décision de l'équipe)
export const NB_EQUIPES_MAX = 12;

const ROUTES = {
    tournois: '/api/tournaments',
    tournoi: (t) => `/api/tournaments/${t}`,
    equipes: (t) => `/api/tournaments/${t}/teams`,
    equipe: (t, e) => `/api/tournaments/${t}/teams/${e}`,
    joueurDansEquipe: (t, e, j) => `/api/tournaments/${t}/teams/${e}/players/${j}`,
    rounds: (t) => `/api/tournaments/${t}/rounds`,
    round: (t, r) => `/api/tournaments/${t}/rounds/${r}`,
    matchs: (t) => `/api/tournaments/${t}/matches`,
    matchsDuRound: (r) => `/api/rounds/${r}/matches`,
    match: (r, m) => `/api/rounds/${r}/matches/${m}`,
    points: (t, m) => `/api/tournaments/${t}/matches/${m}/points`,
    joueurs: '/api/players',
    joueur: (j) => `/api/players/${j}`,
    jeux: '/api/games',
};

// ---------------------------------------------------------------------------
// Lecture
// ---------------------------------------------------------------------------

/**
 * Tout ce dont les vues ont besoin, dans une forme unique :
 * {
 *   tournoi: { id, nom, jeu_id, date_debut, date_fin, actif, jeu },
 *   jeux:    [{ id, titre, url_image }],
 *   equipes: [{ id, nom, url_image, points_tournoi, joueurs: [joueur] }],
 *   joueurs: [{ id, tagname, url_avatar, equipes: [{ id, nom }] }],
 *   rounds:  [{ id, numero_round, matchs: [{ id, round_id, numero_match, equipes: [{ id, nom, url_image, score }] }] }],
 * }
 */
export async function chargerTout() {
    if (MODE_FICTIF) {
        return assembler(lireFictif());
    }

    const [premier] = await requete('GET', ROUTES.tournois);
    if (!premier) {
        throw new ErreurApi('Aucun tournoi en base.', 404);
    }
    const t = premier.id;

    const [tournoi, equipes, rounds, matchs, joueurs, jeux] = await Promise.all([
        requete('GET', ROUTES.tournoi(t)),
        requete('GET', ROUTES.equipes(t)),
        requete('GET', ROUTES.rounds(t)),
        requete('GET', ROUTES.matchs(t)),
        requete('GET', ROUTES.joueurs),
        requete('GET', ROUTES.jeux),
    ]);

    // Liens équipe ↔ joueur, lus dans les équipes renvoyées par l'API
    const equipeJoueur = equipes.flatMap((equipe) =>
        (equipe.joueurs ?? []).map((joueur) => ({ equipe_id: equipe.id, joueur_id: joueur.id ?? joueur })),
    );

    return assembler({ tournoi, equipes, rounds, matchs, joueurs, jeux, equipe_joueur: equipeJoueur });
}

function assembler(brut) {
    const equipesParId = new Map(brut.equipes.map((e) => [e.id, e]));
    const joueursParId = new Map(brut.joueurs.map((j) => [j.id, j]));

    const equipes = brut.equipes.map((equipe) => ({
        id: equipe.id,
        nom: equipe.nom,
        url_image: equipe.url_image ?? '',
        points_tournoi: Number(equipe.points_tournoi ?? 0),
        joueurs: brut.equipe_joueur
            .filter((lien) => lien.equipe_id === equipe.id)
            .map((lien) => joueursParId.get(lien.joueur_id))
            .filter(Boolean),
    }));

    const joueurs = brut.joueurs.map((joueur) => ({
        id: joueur.id,
        tagname: joueur.tagname,
        url_avatar: joueur.url_avatar ?? null,
        equipes: brut.equipe_joueur
            .filter((lien) => lien.joueur_id === joueur.id)
            .map((lien) => equipesParId.get(lien.equipe_id))
            .filter(Boolean)
            .map((equipe) => ({ id: equipe.id, nom: equipe.nom })),
    }));

    const rounds = [...brut.rounds]
        .sort((a, b) => a.numero_round - b.numero_round)
        .map((round) => ({
            id: round.id,
            numero_round: round.numero_round,
            matchs: brut.matchs
                .filter((match) => match.round_id === round.id)
                .sort((a, b) => a.numero_match - b.numero_match)
                .map((match) => ({
                    id: match.id,
                    round_id: match.round_id,
                    numero_match: match.numero_match,
                    equipes: (match.equipes ?? []).map((participant) => {
                        const id = participant.equipe_id ?? participant.id;
                        const equipe = equipesParId.get(id);
                        return {
                            id,
                            nom: equipe?.nom ?? 'Équipe inconnue',
                            url_image: equipe?.url_image ?? '',
                            score: Number(participant.score ?? 0),
                        };
                    }),
                })),
        }));

    return {
        tournoi: { ...brut.tournoi, jeu: brut.jeux.find((jeu) => jeu.id === brut.tournoi.jeu_id) ?? null },
        jeux: brut.jeux,
        equipes,
        joueurs,
        rounds,
    };
}

// ---------------------------------------------------------------------------
// Écriture (administrateurs)
// ---------------------------------------------------------------------------

export async function modifierTournoi(champs) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            exiger(champs.nom?.trim(), 'nom', 'Le nom du tournoi est obligatoire.');
            Object.assign(d.tournoi, champs, { nom: champs.nom.trim() });
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('PUT', ROUTES.tournoi(t), champs);
}

export async function creerEquipe({ nom, url_image }) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            exiger(nom?.trim(), 'nom', "Le nom de l'équipe est obligatoire.");
            exiger(url_image?.trim(), 'url_image', "L'URL de l'image est obligatoire.");
            if (d.equipes.length >= NB_EQUIPES_MAX) {
                throw new ErreurApi(`Le tournoi est complet (${NB_EQUIPES_MAX} équipes).`, 422);
            }
            d.equipes.push({ id: nouvelId('equipe'), nom: nom.trim(), url_image: url_image.trim(), points_tournoi: 0 });
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('POST', ROUTES.equipes(t), { nom, url_image });
}

export async function renommerEquipe(equipeId, nom) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            exiger(nom?.trim(), 'nom', "Le nom de l'équipe est obligatoire.");
            trouver(d.equipes, equipeId).nom = nom.trim();
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('PUT', ROUTES.equipe(t, equipeId), { nom });
}

export async function supprimerEquipe(equipeId) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            d.equipes = d.equipes.filter((e) => e.id !== equipeId);
            d.equipe_joueur = d.equipe_joueur.filter((l) => l.equipe_id !== equipeId);
            d.matchs.forEach((m) => { m.equipes = m.equipes.filter((p) => p.equipe_id !== equipeId); });
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('DELETE', ROUTES.equipe(t, equipeId));
}

export async function ajouterJoueurAEquipe(equipeId, joueurId) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            trouver(d.equipes, equipeId);
            trouver(d.joueurs, joueurId);
            if (!d.equipe_joueur.some((l) => l.equipe_id === equipeId && l.joueur_id === joueurId)) {
                d.equipe_joueur.push({ equipe_id: equipeId, joueur_id: joueurId });
            }
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('POST', ROUTES.joueurDansEquipe(t, equipeId, joueurId));
}

export async function retirerJoueurDEquipe(equipeId, joueurId) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            d.equipe_joueur = d.equipe_joueur.filter((l) => !(l.equipe_id === equipeId && l.joueur_id === joueurId));
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('DELETE', ROUTES.joueurDansEquipe(t, equipeId, joueurId));
}

export async function creerJoueur({ tagname, url_avatar }) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            exiger(tagname?.trim(), 'tagname', 'Le tagname est obligatoire.');
            d.joueurs.push({ id: nouvelId('joueur'), tagname: tagname.trim(), url_avatar: url_avatar?.trim() || null });
        });
    }
    return requete('POST', ROUTES.joueurs, { tagname, url_avatar });
}

export async function modifierJoueur(joueurId, { tagname, url_avatar }) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            exiger(tagname?.trim(), 'tagname', 'Le tagname est obligatoire.');
            Object.assign(trouver(d.joueurs, joueurId), { tagname: tagname.trim(), url_avatar: url_avatar?.trim() || null });
        });
    }
    return requete('PUT', ROUTES.joueur(joueurId), { tagname, url_avatar });
}

export async function supprimerJoueur(joueurId) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            d.joueurs = d.joueurs.filter((j) => j.id !== joueurId);
            d.equipe_joueur = d.equipe_joueur.filter((l) => l.joueur_id !== joueurId);
        });
    }
    return requete('DELETE', ROUTES.joueur(joueurId));
}

export async function creerRound(numeroRound) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            if (d.rounds.some((r) => r.numero_round === numeroRound)) {
                throw new ErreurApi(`Le round ${numeroRound} existe déjà.`, 422);
            }
            d.rounds.push({ id: nouvelId('round'), numero_round: numeroRound });
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('POST', ROUTES.rounds(t), { rounds: [{ numero_round: numeroRound }] });
}

export async function supprimerRound(roundId) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            d.rounds = d.rounds.filter((r) => r.id !== roundId);
            d.matchs = d.matchs.filter((m) => m.round_id !== roundId);
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('DELETE', ROUTES.round(t, roundId));
}

export async function creerMatch(roundId, numeroMatch, equipeIds) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            trouver(d.rounds, roundId);
            if (new Set(equipeIds).size !== equipeIds.length) {
                throw new ErreurApi('Une équipe ne peut pas jouer contre elle-même.', 422);
            }
            d.matchs.push({
                id: nouvelId('match'),
                round_id: roundId,
                numero_match: numeroMatch,
                equipes: equipeIds.map((id) => ({ equipe_id: id, score: 0 })),
            });
        });
    }
    return requete('POST', ROUTES.matchsDuRound(roundId), { numero_match: numeroMatch, equipes: equipeIds });
}

export async function supprimerMatch(roundId, matchId) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            d.matchs = d.matchs.filter((m) => m.id !== matchId);
        });
    }
    return requete('DELETE', ROUTES.match(roundId, matchId));
}

// Update match points : le score d'UNE équipe dans un match
export async function mettreAJourScore(matchId, equipeId, score) {
    if (MODE_FICTIF) {
        return modifierFictif((d) => {
            if (!Number.isInteger(score) || score < 0) {
                throw new ErreurApi('Le score doit être un nombre entier positif.', 422, { score: ['Le score doit être un nombre entier positif.'] });
            }
            const participant = trouver(d.matchs, matchId).equipes.find((p) => p.equipe_id === equipeId);
            if (!participant) {
                throw new ErreurApi("Cette équipe ne joue pas ce match.", 422);
            }
            participant.score = score;
        });
    }
    const t = (await chargerTout()).tournoi.id;
    return requete('PUT', ROUTES.points(t, matchId), { equipe_id: equipeId, score });
}

export function reinitialiserDonneesFictives() {
    ecrireFictif(creerDonneesFictives());
}

// ---------------------------------------------------------------------------
// Stockage des données fictives
// ---------------------------------------------------------------------------

const CLE = 'acc-donnees-fictives-v1';
let memoire = null;

function lireFictif() {
    try {
        const texte = localStorage.getItem(CLE);
        if (texte) {
            return JSON.parse(texte);
        }
    } catch {
        // localStorage indisponible (navigation privée…) : on garde les données en mémoire
    }
    memoire ??= creerDonneesFictives();
    return structuredClone(memoire);
}

function ecrireFictif(donnees) {
    memoire = donnees;
    try {
        localStorage.setItem(CLE, JSON.stringify(donnees));
    } catch {
        // idem
    }
}

async function modifierFictif(modification) {
    const donnees = lireFictif();
    modification(donnees);
    ecrireFictif(donnees);
    return assembler(donnees);
}

function trouver(liste, id) {
    const element = liste.find((x) => x.id === id);
    if (!element) {
        throw new ErreurApi('Élément introuvable.', 404);
    }
    return element;
}

function exiger(valeur, champ, message) {
    if (!valeur) {
        throw new ErreurApi(message, 422, { [champ]: [message] });
    }
}

function nouvelId(prefixe) {
    return `${prefixe}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 7)}`;
}
