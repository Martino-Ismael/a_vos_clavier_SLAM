// Éléments communs aux vues publiques du tournoi.

import { el, heure, remplacerContenu } from '../dom';
import { reinitialiserDonneesFictives } from './api';

export const INTERVALLE_RAFRAICHISSEMENT = 5000; // « en direct » : on redemande les données toutes les 5 s

// Nom d'un round selon sa place : le dernier est la finale, l'avant-dernier les demies…
export function nomDuRound(numero, nombreDeRounds) {
    const depuisLaFin = nombreDeRounds - numero;
    return ['Finale', 'Demi-finales', 'Quarts de finale'][depuisLaFin] ?? `Round ${numero}`;
}

// L'équipe qui mène un match (null si égalité ou match pas commencé)
export function equipeEnTete(match) {
    if (match.equipes.length < 2) {
        return null;
    }
    const [a, b] = match.equipes;
    if (a.score === b.score) {
        return null;
    }
    return a.score > b.score ? a.id : b.id;
}

export function enTeteTournoi(tournoi, derniereMiseAJour) {
    const statut = tournoi.actif
        ? el('span', { class: 'rounded-full bg-blue-500/15 px-3 py-1 text-sm text-blue-400' }, 'En cours')
        : el('span', { class: 'rounded-full bg-slate-500/20 px-3 py-1 text-sm text-slate-300' }, 'Inactif');

    return el('div', { class: 'mb-8 flex flex-wrap items-end justify-between gap-4' },
        el('div', {},
            el('h1', { class: 'text-3xl font-bold sm:text-4xl' }, tournoi.nom),
            el('p', { class: 'mt-1 text-slate-400' }, tournoi.jeu?.titre ?? ''),
        ),
        el('div', { class: 'flex items-center gap-3 text-sm' },
            statut,
            el('span', { class: 'flex items-center gap-2 text-slate-400', 'data-mise-a-jour': '' },
                el('span', { class: 'h-2 w-2 animate-pulse rounded-full bg-green-500', 'aria-hidden': 'true' }),
                `En direct · mis à jour à ${heure(derniereMiseAJour)}`,
            ),
        ),
    );
}

// Charge les données, affiche la vue, puis recommence toutes les 5 s.
// En cas d'erreur, la dernière version affichée reste à l'écran.
export function demarrerVueEnDirect(conteneur, charger, afficher) {
    let enCours = false;
    let dejaAffichee = false;

    async function rafraichir() {
        if (enCours || document.hidden) {
            return;
        }
        enCours = true;
        try {
            const donnees = await charger();
            afficher(donnees, new Date());
            dejaAffichee = true;
        } catch (erreur) {
            if (!dejaAffichee) {
                remplacerContenu(conteneur, el('p', { class: 'text-red-400' }, erreur.message ?? 'Erreur de chargement.'));
            }
        } finally {
            enCours = false;
        }
    }

    rafraichir();
    return setInterval(rafraichir, INTERVALLE_RAFRAICHISSEMENT);
}

export function bandeauDonneesFictives(reinitialiser = null) {
    return el('div', { class: 'mb-6 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-500/30 bg-amber-500/10 px-4 py-2 text-sm text-amber-300', 'data-donnees-fictives': '' },
        el('span', {}, "Données fictives : l'API du tournoi n'est pas encore branchée (MODE_FICTIF dans resources/js/tournoi/api.js)."),
        reinitialiser
            ? el('button', { type: 'button', class: 'rounded-md border border-amber-500/40 px-3 py-1 hover:bg-amber-500/20', onClick: reinitialiser }, 'Réinitialiser les données fictives')
            : null,
    );
}

// Pour les pages de gestion : remet les données fictives de départ et recharge la page
export function reinitialiserEtRecharger() {
    if (confirm('Remettre les données fictives de départ ? Vos modifications de test seront perdues.')) {
        reinitialiserDonneesFictives();
        window.location.reload();
    }
}
