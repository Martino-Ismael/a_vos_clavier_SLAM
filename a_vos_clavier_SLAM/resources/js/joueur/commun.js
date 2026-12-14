// Outils communs aux pages du joueur connecté.

// La personne connectée, écrite dans la page par Laravel (data-utilisateur-…)
export function personneConnectee(conteneur) {
    const { utilisateurId, utilisateurNom, utilisateurEmail } = conteneur.dataset;
    return { id: utilisateurId, name: utilisateurNom ?? '', email: utilisateurEmail ?? '' };
}

// L'équipe dont la personne est membre, ou null (un joueur n'est que dans une équipe)
export function monEquipe(equipes, personne) {
    return equipes.find((e) => e.joueurs.some((j) => String(j.user_id) === String(personne.id))) ?? null;
}

export function estMoi(joueur, personne) {
    return String(joueur.user_id) === String(personne.id);
}
