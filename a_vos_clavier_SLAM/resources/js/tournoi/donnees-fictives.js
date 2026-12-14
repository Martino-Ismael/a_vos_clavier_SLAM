// Données fictives, en attendant l'API du tournoi.
// Mêmes tournoi et équipes que les seeders de Lauryne (TournoiSeeder, EquipeSeeder) ;
// joueurs, rounds, matchs et scores sont inventés.

const EQUIPES = [
    "Lycée Aliénor d'Aquitaine",
    'Lycée de la Venise Verte',
    'Lycée Merleau-Ponty',
    'Cité scolaire Jamot-Jaurès',
    'Lycée Suzanne Valadon',
    'Lycée Elie Vinet',
    'Lycée Alfred Kastler',
    'Lycée Gustave Eiffel',
    'Lycée Grand Air',
    'LPO Claude Nougaro',
    'Lycée Marie Curie',
    'MGT E-SPORT',
];

const TAGNAMES = [
    'Kestrel', 'NovaByte', 'Rafale', 'Mistral', 'Orion',
    'Pixelfox', 'Tempête', 'Zéphyr', 'Corsaire', 'Falcon',
    'Sentinelle', 'Bastion', 'Viper', 'Écho', 'Harfang',
    'Lynx', 'Sirocco', 'Albatros',
];

export function creerDonneesFictives() {
    const equipes = EQUIPES.map((nom, i) => ({
        id: `equipe-${i + 1}`,
        nom,
        url_image: '',
        points_tournoi: 0,
    }));

    const joueurs = TAGNAMES.map((tagname, i) => ({ id: `joueur-${i + 1}`, tagname, url_avatar: null }));

    // 5 joueurs pour les 3 premières équipes ; les 3 derniers joueurs n'ont pas d'équipe
    const equipeJoueur = [];
    for (let e = 0; e < 3; e++) {
        for (let j = 0; j < 5; j++) {
            equipeJoueur.push({ equipe_id: equipes[e].id, joueur_id: joueurs[e * 5 + j].id });
        }
    }

    // 12 équipes en élimination directe : 4 matchs au round 1 (8 équipes),
    // les équipes 9 à 12 sont exemptées et entrent en quarts de finale.
    const rounds = [1, 2, 3, 4].map((n) => ({ id: `round-${n}`, numero_round: n }));
    const e = (n, score) => ({ equipe_id: `equipe-${n}`, score });

    const matchs = [
        { id: 'match-1', round_id: 'round-1', numero_match: 1, equipes: [e(1, 13), e(2, 9)] },
        { id: 'match-2', round_id: 'round-1', numero_match: 2, equipes: [e(3, 11), e(4, 13)] },
        { id: 'match-3', round_id: 'round-1', numero_match: 3, equipes: [e(5, 13), e(6, 7)] },
        { id: 'match-4', round_id: 'round-1', numero_match: 4, equipes: [e(7, 13), e(8, 10)] },
        { id: 'match-5', round_id: 'round-2', numero_match: 1, equipes: [e(1, 13), e(9, 8)] },
        { id: 'match-6', round_id: 'round-2', numero_match: 2, equipes: [e(4, 6), e(10, 9)] },
        { id: 'match-7', round_id: 'round-2', numero_match: 3, equipes: [e(5, 0), e(11, 0)] },
        { id: 'match-8', round_id: 'round-2', numero_match: 4, equipes: [e(7, 0), e(12, 0)] },
        { id: 'match-9', round_id: 'round-3', numero_match: 1, equipes: [] },
        { id: 'match-10', round_id: 'round-3', numero_match: 2, equipes: [] },
        { id: 'match-11', round_id: 'round-4', numero_match: 1, equipes: [] },
    ];

    // Points de tournoi (match gagné : 3 pts) pour les matchs déjà gagnés
    for (const n of [1, 4, 5, 7, 1]) {
        equipes[n - 1].points_tournoi += 3;
    }

    return {
        jeux: [{ id: 'jeu-1', titre: 'Counter-Strike 2', url_image: '' }],
        tournoi: {
            id: 'tournoi-1',
            nom: 'Tournoi Counter-Strike 2',
            jeu_id: 'jeu-1',
            date_debut: '2026-04-07',
            date_fin: '2026-04-07',
            actif: true,
        },
        equipes,
        joueurs,
        equipe_joueur: equipeJoueur,
        rounds,
        matchs,
    };
}
