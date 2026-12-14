// Règles du tournoi, partagées par les vues et le serveur fictif.

// Un seul tournoi, 12 équipes en tout (décision de l'équipe)
export const NB_EQUIPES_MAX = 12;

// Inscription d'une équipe au tournoi : l'équipe la demande, un administrateur la valide ou la refuse
export const STATUTS_INSCRIPTION = {
    non_inscrite: 'Pas encore inscrite',
    en_attente: 'Inscription en attente de validation',
    validee: 'Inscrite au tournoi',
    refusee: 'Inscription refusée',
};
