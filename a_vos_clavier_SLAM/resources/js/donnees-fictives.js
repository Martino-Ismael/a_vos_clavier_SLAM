// Données fictives, en attendant les contrôleurs de l'API.
// Même tournoi et mêmes équipes que les seeders de Lauryne (TournoiSeeder,
// EquipeSeeder, UserSeeder) ; joueurs, comptes, rounds, matchs et scores sont inventés.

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

// [tagname, nom du compte]
const JOUEURS = [
    ['Kestrel', 'Inès Moreau'], ['NovaByte', 'Lucas Bernard'], ['Rafale', 'Chloé Petit'],
    ['Mistral', 'Hugo Robert'], ['Orion', 'Léa Richard'], ['Pixelfox', 'Nathan Durand'],
    ['Tempête', 'Manon Dubois'], ['Zéphyr', 'Enzo Laurent'], ['Corsaire', 'Camille Simon'],
    ['Falcon', 'Théo Michel'], ['Sentinelle', 'Sarah Lefebvre'], ['Bastion', 'Louis Leroy'],
    ['Viper', 'Jade Roux'], ['Écho', 'Gabriel David'], ['Harfang', 'Zoé Bertrand'],
];

// Comptes inscrits qui n'ont pas encore d'équipe
const SANS_EQUIPE = ['Maël Garnier', 'Lina Faure'];

const email = (nom) => `${nom.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '.')}@exemple.test`;

export function creerDonneesFictives() {
    const equipes = EQUIPES.map((nom, i) => ({
        id: `equipe-${i + 1}`,
        nom,
        url_image: '',
        points_tournoi: 0,
        inscription: 'validee',
    }));

    const users = [
        { id: 'user-1', name: 'Administrateur', email: 'admin@exemple.test', administrateur: true },
        ...[...JOUEURS.map(([, nom]) => nom), ...SANS_EQUIPE].map((nom, i) => ({
            id: `user-${i + 2}`, name: nom, email: email(nom), administrateur: false,
        })),
    ];

    // 5 joueurs dans chacune des 3 premières équipes
    const joueurs = JOUEURS.map(([tagname], i) => ({
        id: `joueur-${i + 1}`,
        equipe_id: equipes[Math.floor(i / 5)].id,
        user_id: `user-${i + 2}`,
        tagname,
        url_avatar: null,
    }));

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
        jeu: { id: 'jeu-1', titre: 'Counter-Strike 2', url_image: '' },
        tournoi: {
            id: 'tournoi-1',
            jeu_id: 'jeu-1',
            nom: 'Tournoi Counter-Strike 2',
            date_debut: '2026-04-07',
            date_fin: '2026-04-07',
            actif: true,
        },
        equipes,
        joueurs,
        users,
        rounds,
        matchs,
    };
}
