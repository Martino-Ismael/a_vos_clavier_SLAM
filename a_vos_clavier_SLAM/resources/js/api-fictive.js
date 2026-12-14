// Serveur fictif : il répond aux MÊMES adresses que routes/web.php, avec le
// MÊME format que celui décrit dans docs/vues.md, mais à partir de données
// fictives gardées dans le navigateur (localStorage). Il sert tant que les
// contrôleurs n'existent pas (MODE_FICTIF dans api.js).
//
// Il applique aussi les règles des contrôleurs (12 équipes au maximum, un
// joueur dans une seule équipe, seuls les membres gèrent leur équipe…) pour
// que les vues affichent les mêmes erreurs qu'avec la vraie API.

import { creerDonneesFictives } from './donnees-fictives';
import { ErreurApi } from './http';
import { NB_EQUIPES_MAX } from './regles';

// La personne connectée (donnée par la page : le vrai serveur, lui, la connaît par la session)
let utilisateur = null;

export function definirUtilisateur(personne) {
    utilisateur = personne;
}

export function reinitialiser() {
    ecrire(creerDonneesFictives());
}

export async function requeteFictive(methode, url, corps = undefined) {
    const chemin = new URL(url, 'http://localhost').pathname;

    for (const [methodeRoute, motif, traiter] of ROUTES) {
        const parametres = methodeRoute === methode ? correspondre(motif, chemin) : null;
        if (parametres) {
            const donnees = lire();
            const reponse = traiter(donnees, parametres, corps ?? {});
            if (methode !== 'GET') {
                ecrire(donnees);
            }
            return structuredClone(reponse ?? {});
        }
    }

    throw new ErreurApi(`Route inconnue du serveur fictif : ${methode} ${chemin}`, 404);
}

// ---------------------------------------------------------------------------
// Les routes (même ordre que routes/web.php)
// ---------------------------------------------------------------------------

const ROUTES = [
    // Route 4 : scores en direct (tournoi, round, match)
    ['GET', '/api/scores', (d) => tournoiComplet(d)],
    ['GET', '/api/rounds/:round/scores', (d, { round }) => {
        const r = trouver(roundsPublics(d), round, 'Round introuvable.');
        return { tournoi: tournoiPublic(d), nombre_rounds: d.rounds.length, round: r };
    }],
    ['GET', '/api/matchs/:match/scores', (d, { match }) => {
        const round = roundsPublics(d).find((r) => r.matchs.some((m) => m.id === match));
        if (!round) {
            throw new ErreurApi('Match introuvable.', 404);
        }
        const { matchs, ...infosRound } = round;
        return { tournoi: tournoiPublic(d), nombre_rounds: d.rounds.length, round: infosRound, match: matchs.find((m) => m.id === match) };
    }],

    // Route 5 : bracket
    ['GET', '/api/bracket', (d) => tournoiComplet(d)],

    // Route 6 : équipes (liste publique, création, rejoindre, inscription)
    ['GET', '/api/equipes', (d) => d.equipes.map((e) => equipeAvecJoueurs(d, e))],
    ['POST', '/api/equipes', (d, _, { nom, url_image, tagname }) => {
        const moi = connecte();
        sansEquipe(d, moi);
        exiger(nom?.trim(), 'nom', "Le nom de l'équipe est obligatoire.");
        exiger(url_image?.trim(), 'url_image', "L'URL de l'image est obligatoire.");
        exiger(tagname?.trim(), 'tagname', 'Ton tagname est obligatoire.');
        nomLibre(d, nom);
        if (d.equipes.length >= NB_EQUIPES_MAX) {
            throw new ErreurApi(`Le tournoi est complet (${NB_EQUIPES_MAX} équipes) : rejoins une équipe existante.`, 422);
        }
        const equipe = { id: nouvelId('equipe'), nom: nom.trim(), url_image: url_image.trim(), points_tournoi: 0, inscription: 'non_inscrite' };
        d.equipes.push(equipe);
        d.joueurs.push(nouveauJoueur(equipe.id, moi.id, tagname));
        return equipeAvecJoueurs(d, equipe);
    }],
    ['POST', '/api/equipes/:equipe/membres', (d, { equipe }, { tagname }) => {
        const moi = connecte();
        sansEquipe(d, moi);
        const e = trouver(d.equipes, equipe, 'Équipe introuvable.');
        exiger(tagname?.trim(), 'tagname', 'Ton tagname est obligatoire.');
        d.joueurs.push(nouveauJoueur(e.id, moi.id, tagname));
        return equipeAvecJoueurs(d, e);
    }],
    ['POST', '/api/equipes/:equipe/inscription', (d, { equipe }) => {
        const e = membreDe(d, equipe);
        if (e.inscription === 'en_attente' || e.inscription === 'validee') {
            throw new ErreurApi("L'inscription de ton équipe est déjà envoyée.", 422);
        }
        e.inscription = 'en_attente';
        return equipeAvecJoueurs(d, e);
    }],

    // Route 7 : son profil
    ['PUT', '/api/profil', (d, _, { name, email }) => {
        const moi = connecte();
        exiger(name?.trim(), 'name', 'Le nom est obligatoire.');
        exiger(/^\S+@\S+\.\S+$/.test(email ?? ''), 'email', "L'adresse e-mail n'est pas valide.");
        if (d.users.some((u) => u.email === email.trim() && String(u.id) !== String(moi.id))) {
            throw new ErreurApi('Cette adresse e-mail est déjà utilisée.', 422, { email: ['Cette adresse e-mail est déjà utilisée.'] });
        }
        Object.assign(moi, { name: name.trim(), email: email.trim() });
        return { id: moi.id, email: moi.email, name: moi.name };
    }],

    // Route 8 : son équipe (membres seulement)
    ['PUT', '/api/equipes/:equipe', (d, { equipe }, { nom, url_image }) => {
        const e = membreDe(d, equipe);
        exiger(nom?.trim(), 'nom', "Le nom de l'équipe est obligatoire.");
        nomLibre(d, nom, e.id);
        e.nom = nom.trim();
        if (url_image?.trim()) {
            e.url_image = url_image.trim();
        }
        return equipeAvecJoueurs(d, e);
    }],
    ['DELETE', '/api/equipes/:equipe/membres/:user', (d, { equipe, user }) => {
        const e = membreDe(d, equipe);
        const joueur = d.joueurs.find((j) => j.equipe_id === e.id && String(j.user_id) === user);
        if (!joueur) {
            throw new ErreurApi("Ce joueur n'est pas dans l'équipe.", 404);
        }
        d.joueurs = d.joueurs.filter((j) => j !== joueur);
        return equipeAvecJoueurs(d, e);
    }],

    // Route 9 : gestion des équipes (admin)
    ['GET', '/api/admin/equipes', (d) => d.equipes.map((e) => equipeAvecJoueurs(d, e))],
    ['PUT', '/api/admin/equipes/:equipe', (d, { equipe }, { nom }) => {
        const e = trouver(d.equipes, equipe, 'Équipe introuvable.');
        exiger(nom?.trim(), 'nom', "Le nom de l'équipe est obligatoire.");
        nomLibre(d, nom, e.id);
        e.nom = nom.trim();
        return equipeAvecJoueurs(d, e);
    }],
    ['DELETE', '/api/admin/equipes/:equipe', (d, { equipe }) => {
        trouver(d.equipes, equipe, 'Équipe introuvable.');
        // Comme en base : les joueurs de l'équipe et ses participations aux matchs disparaissent avec elle
        d.equipes = d.equipes.filter((e) => e.id !== equipe);
        d.joueurs = d.joueurs.filter((j) => j.equipe_id !== equipe);
        d.matchs.forEach((m) => { m.equipes = m.equipes.filter((p) => p.equipe_id !== equipe); });
        return { message: 'Équipe supprimée.' };
    }],
    ['PATCH', '/api/admin/equipes/:equipe/inscription', (d, { equipe }, { inscription }) => {
        const e = trouver(d.equipes, equipe, 'Équipe introuvable.');
        if (!['validee', 'refusee'].includes(inscription)) {
            throw new ErreurApi("Décision inconnue : choisir « validee » ou « refusee ».", 422);
        }
        const validees = d.equipes.filter((x) => x.inscription === 'validee' && x.id !== e.id).length;
        if (inscription === 'validee' && validees >= NB_EQUIPES_MAX) {
            throw new ErreurApi(`Le tournoi a déjà ${NB_EQUIPES_MAX} équipes inscrites.`, 422);
        }
        e.inscription = inscription;
        return equipeAvecJoueurs(d, e);
    }],

    // Route 10 : utilisateurs et joueurs (admin)
    ['GET', '/api/admin/users', (d) => d.users.map((u) => {
        const joueur = d.joueurs.find((j) => String(j.user_id) === String(u.id));
        const equipe = joueur ? d.equipes.find((e) => e.id === joueur.equipe_id) : null;
        return {
            id: u.id,
            name: u.name,
            email: u.email,
            administrateur: u.administrateur,
            tagname: joueur?.tagname ?? null,
            equipe: equipe ? { id: equipe.id, nom: equipe.nom } : null,
        };
    })],

    // Route 11 : scores et classement (admin)
    ['DELETE', '/api/admin/matchs/:match/score', (d, { match }) => {
        const m = trouver(d.matchs, match, 'Match introuvable.');
        m.equipes.forEach((p) => { p.score = 0; });
        return matchPublic(d, m);
    }],
    ['PUT', '/api/admin/classement/:equipe', (d, { equipe }, { points_tournoi }) => {
        const e = trouver(d.equipes, equipe, 'Équipe introuvable.');
        entierPositif(points_tournoi, 'points_tournoi', 'Les points doivent être un nombre entier positif.');
        e.points_tournoi = points_tournoi;
        return equipeAvecJoueurs(d, e);
    }],

    // Route 12 : paramètres du tournoi (admin)
    ['GET', '/api/admin/tournoi', (d) => d.tournoi],
    ['PUT', '/api/admin/tournoi', (d, _, { nom, date_debut, date_fin, actif }) => {
        exiger(nom?.trim(), 'nom', 'Le nom du tournoi est obligatoire.');
        if (date_debut && date_fin && date_fin < date_debut) {
            throw new ErreurApi('La date de fin doit être après la date de début.', 422, { date_fin: ['La date de fin doit être après la date de début.'] });
        }
        Object.assign(d.tournoi, { nom: nom.trim(), date_debut: date_debut || null, date_fin: date_fin || null, actif: Boolean(actif) });
        return d.tournoi;
    }],

    // Cahier C.6 : jeux (GameController ; écriture réservée aux administrateurs)
    ['GET', '/api/jeux', (d) => [d.jeu]],
    ['GET', '/api/jeux/:jeu', (d, { jeu }) => trouver([d.jeu], jeu, 'Jeu introuvable.')],
    ['PUT', '/api/jeux/:jeu', (d, { jeu }, { titre, url_image }) => {
        trouver([d.jeu], jeu, 'Jeu introuvable.');
        exiger(titre?.trim(), 'titre', 'Le titre du jeu est obligatoire.');
        exiger(url_image?.trim(), 'url_image', "L'URL de l'image du jeu est obligatoire.");
        Object.assign(d.jeu, { titre: titre.trim(), url_image: url_image.trim() });
        return d.jeu;
    }],

    // Cahier C.7 : rounds et matchs (RoundController, MatchController ; écriture réservée aux administrateurs)
    ['POST', '/api/tournois/:tournoi/rounds', (d, { tournoi }, { rounds }) => {
        leTournoi(d, tournoi);
        if (!Array.isArray(rounds) || rounds.length === 0) {
            throw new ErreurApi('Indiquer au moins un round.', 422);
        }
        for (const { numero_round } of rounds) {
            entierPositif(numero_round, 'numero_round', 'Le numéro de round doit être un nombre entier positif.');
            if (d.rounds.some((r) => r.numero_round === numero_round)) {
                throw new ErreurApi(`Le round ${numero_round} existe déjà.`, 422);
            }
        }
        rounds.forEach(({ id, numero_round }) => d.rounds.push({ id: id ?? nouvelId('round'), numero_round }));
        return { ...d.tournoi, rounds: d.rounds };
    }],
    ['DELETE', '/api/tournois/:tournoi/rounds/:round', (d, { tournoi, round }) => {
        leTournoi(d, tournoi);
        trouver(d.rounds, round, 'Round introuvable.');
        d.rounds = d.rounds.filter((r) => r.id !== round);
        d.matchs = d.matchs.filter((m) => m.round_id !== round);
        return { ...d.tournoi, rounds: d.rounds };
    }],
    ['POST', '/api/rounds/:round/matchs', (d, { round }, { id, numero_match, equipes }) => {
        trouver(d.rounds, round, 'Round introuvable.');
        if (d.matchs.some((m) => m.round_id === round && m.numero_match === numero_match)) {
            throw new ErreurApi(`Le match ${numero_match} existe déjà dans ce round.`, 422);
        }
        if (!Array.isArray(equipes) || equipes.length < 2 || equipes.some((e) => !d.equipes.some((x) => x.id === e))) {
            throw new ErreurApi('Choisir deux équipes du tournoi.', 422);
        }
        if (new Set(equipes).size !== equipes.length) {
            throw new ErreurApi('Une équipe ne peut pas jouer contre elle-même.', 422);
        }
        d.matchs.push({ id: id ?? nouvelId('match'), round_id: round, numero_match, equipes: equipes.map((e) => ({ equipe_id: e, score: 0 })) });
        return roundsPublics(d).find((r) => r.id === round);
    }],
    ['DELETE', '/api/rounds/:round/matchs/:match', (d, { round, match }) => {
        const m = trouver(d.matchs, match, 'Match introuvable.');
        if (m.round_id !== round) {
            throw new ErreurApi('Match introuvable.', 404);
        }
        d.matchs = d.matchs.filter((x) => x !== m);
        return roundsPublics(d).find((r) => r.id === round);
    }],
    // « Update match points » : le score d'une équipe dans un match
    ['PUT', '/api/tournois/:tournoi/matchs/:match/score', (d, { tournoi, match }, { equipe_id, score }) => {
        leTournoi(d, tournoi);
        const m = trouver(d.matchs, match, 'Match introuvable.');
        entierPositif(score, 'score', 'Le score doit être un nombre entier positif.');
        const participant = m.equipes.find((p) => p.equipe_id === equipe_id);
        if (!participant) {
            throw new ErreurApi('Cette équipe ne joue pas ce match.', 422);
        }
        participant.score = score;
        return { message: 'Le score a été mis à jour.' };
    }],
];

// ---------------------------------------------------------------------------
// Format des réponses (docs/vues.md)
// ---------------------------------------------------------------------------

function tournoiPublic(d) {
    return { ...d.tournoi, jeu: d.jeu };
}

function matchPublic(d, match) {
    return {
        id: match.id,
        numero_match: match.numero_match,
        equipes: match.equipes.map((p) => {
            const equipe = d.equipes.find((e) => e.id === p.equipe_id);
            return { id: p.equipe_id, nom: equipe?.nom ?? 'Équipe inconnue', url_image: equipe?.url_image ?? '', score: p.score };
        }),
    };
}

function roundsPublics(d) {
    return [...d.rounds]
        .sort((a, b) => a.numero_round - b.numero_round)
        .map((round) => ({
            id: round.id,
            numero_round: round.numero_round,
            matchs: d.matchs
                .filter((m) => m.round_id === round.id)
                .sort((a, b) => a.numero_match - b.numero_match)
                .map((m) => matchPublic(d, m)),
        }));
}

// Scores et bracket : le tournoi, ses équipes inscrites (classement) et ses rounds
function tournoiComplet(d) {
    return {
        tournoi: tournoiPublic(d),
        equipes: d.equipes
            .filter((e) => e.inscription === 'validee')
            .map(({ id, nom, url_image, points_tournoi }) => ({ id, nom, url_image, points_tournoi })),
        rounds: roundsPublics(d),
    };
}

function equipeAvecJoueurs(d, equipe) {
    return {
        id: equipe.id,
        nom: equipe.nom,
        url_image: equipe.url_image,
        points_tournoi: equipe.points_tournoi,
        inscription: equipe.inscription,
        joueurs: d.joueurs
            .filter((j) => j.equipe_id === equipe.id)
            .map(({ id, user_id, tagname, url_avatar }) => ({ id, user_id, tagname, url_avatar })),
    };
}

// ---------------------------------------------------------------------------
// Règles des contrôleurs
// ---------------------------------------------------------------------------

function connecte() {
    if (!utilisateur) {
        throw new ErreurApi('Vous devez être connecté.', 401);
    }
    return utilisateur;
}

function sansEquipe(d, moi) {
    if (d.joueurs.some((j) => String(j.user_id) === String(moi.id))) {
        throw new ErreurApi("Tu fais déjà partie d'une équipe.", 403);
    }
}

// EquipePolicy::update : seuls les membres de l'équipe la gèrent
function membreDe(d, equipeId) {
    const moi = connecte();
    const equipe = trouver(d.equipes, equipeId, 'Équipe introuvable.');
    if (!d.joueurs.some((j) => j.equipe_id === equipe.id && String(j.user_id) === String(moi.id))) {
        throw new ErreurApi('Action réservée aux membres de cette équipe.', 403);
    }
    return equipe;
}

function nomLibre(d, nom, saufId = null) {
    if (d.equipes.some((e) => e.id !== saufId && e.nom.toLowerCase() === nom.trim().toLowerCase())) {
        throw new ErreurApi('Ce nom d\'équipe est déjà pris.', 422, { nom: ['Ce nom d\'équipe est déjà pris.'] });
    }
}

function nouveauJoueur(equipeId, userId, tagname) {
    return { id: nouvelId('joueur'), equipe_id: equipeId, user_id: userId, tagname: tagname.trim(), url_avatar: null };
}

// Un seul tournoi : tout autre identifiant répond 404
function leTournoi(d, id) {
    if (id !== d.tournoi.id) {
        throw new ErreurApi('Tournoi introuvable.', 404);
    }
    return d.tournoi;
}

function trouver(liste, id, message) {
    const element = liste.find((x) => x.id === id);
    if (!element) {
        throw new ErreurApi(message, 404);
    }
    return element;
}

function exiger(valeur, champ, message) {
    if (!valeur) {
        throw new ErreurApi(message, 422, { [champ]: [message] });
    }
}

function entierPositif(valeur, champ, message) {
    exiger(Number.isInteger(valeur) && valeur >= 0, champ, message);
}

function nouvelId(prefixe) {
    return `${prefixe}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 7)}`;
}

function correspondre(motif, chemin) {
    const noms = [];
    const regex = new RegExp(`^${motif.replace(/:(\w+)/g, (_, nom) => { noms.push(nom); return '([^/]+)'; })}$`);
    const resultat = chemin.match(regex);
    return resultat ? Object.fromEntries(noms.map((nom, i) => [nom, decodeURIComponent(resultat[i + 1])])) : null;
}

// ---------------------------------------------------------------------------
// Stockage dans le navigateur
// ---------------------------------------------------------------------------

const CLE = 'acc-donnees-fictives-v3';
let memoire = null;

function lire() {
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

function ecrire(donnees) {
    memoire = donnees;
    try {
        localStorage.setItem(CLE, JSON.stringify(donnees));
    } catch {
        // idem
    }
}
