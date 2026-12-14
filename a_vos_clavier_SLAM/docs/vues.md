# Vues du front : ce qu'elles attendent des contrôleurs

Les vues sont prêtes, mais **les méthodes qui affichent les pages n'existent pas
encore** : les pages renvoient une erreur 500 tant qu'elles ne sont pas écrites.
Ce document dit à celui ou celle qui les écrit ce que chaque vue attend.

Répartition décidée par l'équipe : **l'administrateur gère toutes les équipes**
(page `/admin`), **chaque joueur gère sa propre équipe** (pages `/equipes/creer`
et `/dashboard`). Le cahier des charges réservait les écritures aux
administrateurs : la partie joueur est un choix de l'équipe en plus.

## 1. Pages : la vue que chaque méthode renvoie

| Route (nom) | Adresse | Méthode | Vue | Variable à passer |
| --- | --- | --- | --- | --- |
| *(à remettre)* | `/` | — | `accueil` | — |
| `login` | `/login` | `AuthController::login` | `auth.login` | — |
| `register` | `/register` | `AuthController::register` | `auth.register` | — |
| `scores.tournoi` | `/scores` | `TournamentController::scoresTournoi` | `tournoi.scores` | — |
| `scores.round` | `/scores/rounds/{round}` | `TournamentController::scoresRound` | `tournoi.scores` | `round` (le round) |
| `scores.match` | `/scores/matchs/{match}` | `TournamentController::scoresMatch` | `tournoi.scores` | `match` (le match) |
| `bracket` | `/bracket` | `TournamentController::bracket` | `tournoi.bracket` | — |
| `equipes.create` | `/equipes/creer` | `TeamController::create` | `equipes.creer` | — |
| `dashboard` | `/dashboard` | `PlayerController::dashboard` | `joueur.dashboard` | — |
| `admin.dashboard` | `/admin` | `UserController::dashboard` | `admin.dashboard` | — |

**La route de l'accueil `/` n'existe plus dans `routes/web.php`** : il faut la
remettre (par exemple `Route::view('/', 'accueil');`). Le bandeau et les pages
de connexion utilisent l'adresse `/`.

Exemple :

```php
public function scoresRound($round)
{
    return view('tournoi.scores', ['round' => $round]); // la vue lit $round->id
}
```

Les pages se remplissent ensuite en JavaScript, en appelant l'API ci-dessous.
`tests/Feature/VuesTest.php` vérifie ces pages : ses tests « page » s'activent
tout seuls quand la méthode correspondante existe.

## 2. Données : le JSON que les vues demandent à l'API

Toutes les vues passent par `resources/js/api.js`. Tant que `MODE_FICTIF` vaut
`true`, les requêtes partent vers `resources/js/api-fictive.js`, qui imite ces
réponses avec des données fictives. **Quand toutes les routes ci-dessous
répondent, passer `MODE_FICTIF` à `false`.** Une ressource Laravel peut
envelopper la réponse dans `data` : `api.js` l'enlève.

Les routes du cahier C.6 et C.7 (`GameController`, `RoundController`,
`MatchController`) existent déjà : les vues leur envoient exactement ce qu'elles
valident (identifiants UUID créés par la page pour les rounds et les matchs).

Objets qui reviennent souvent :

- **Tournoi** : `{ id, nom, date_debut, date_fin, actif, jeu: { id, titre, url_image } }`
- **Round** : `{ id, numero_round, matchs: [match] }` (matchs triés par numéro)
- **Match** : `{ id, numero_match, equipes: [participant, participant] }` (`[]` = équipes à déterminer)
- **Participant** : `{ id, nom, url_image, score }` (`id` = celui de l'équipe)
- **Équipe** : `{ id, nom, url_image, points_tournoi, inscription, joueurs: [{ id, user_id, tagname, url_avatar }] }`
  avec `inscription` = `non_inscrite`, `en_attente`, `validee` ou `refusee`

| Requête | Corps envoyé | Réponse attendue |
| --- | --- | --- |
| `GET /api/scores` et `GET /api/bracket` | — | `{ tournoi, equipes: [{ id, nom, url_image, points_tournoi }], rounds: [round] }` (équipes inscrites seulement, rounds triés) |
| `GET /api/rounds/{round}/scores` | — | `{ tournoi, nombre_rounds, round }` |
| `GET /api/matchs/{match}/scores` | — | `{ tournoi, nombre_rounds, round: { id, numero_round }, match }` |
| `GET /api/equipes` | — | `[équipe]` |
| `POST /api/equipes` | `{ nom, url_image, tagname }` | équipe (crée l'équipe **et** le joueur de la personne connectée) |
| `POST /api/equipes/{equipe}/membres` | `{ tagname }` | équipe (la personne connectée rejoint l'équipe) |
| `POST /api/equipes/{equipe}/inscription` | — | équipe (`inscription` passe à `en_attente`) |
| `PUT /api/profil` | `{ name, email }` | `{ id, email, name }` |
| `PUT /api/equipes/{equipe}` | `{ nom, url_image }` (`url_image` vide = inchangée) | équipe |
| `DELETE /api/equipes/{equipe}/membres/{user}` | — | équipe (`{user}` = `user_id` du joueur) |
| `GET /api/admin/equipes` | — | `[équipe]` (toutes, quel que soit l'état d'inscription) |
| `PUT /api/admin/equipes/{equipe}` | `{ nom }` | équipe |
| `DELETE /api/admin/equipes/{equipe}` | — | — |
| `PATCH /api/admin/equipes/{equipe}/inscription` | `{ inscription: "validee" ou "refusee" }` | équipe |
| `GET /api/admin/users` | — | `[{ id, name, email, administrateur, tagname, equipe: { id, nom } ou null }]` |
| `DELETE /api/admin/matchs/{match}/score` | — | match (scores remis à 0) |
| `PUT /api/admin/classement/{equipe}` | `{ points_tournoi }` | équipe |
| `GET /api/admin/tournoi` | — | `{ id, jeu_id, nom, date_debut, date_fin, actif }` (dates `2026-04-07` ou `07/04/2026`) |
| `PUT /api/admin/tournoi` | `{ nom, date_debut, date_fin, actif }` (dates `2026-04-07`) | idem |
| `GET /api/jeux/{jeu}` ✅ | — | `{ id, titre, url_image }` |
| `PUT /api/jeux/{jeu}` ✅ | `{ titre, url_image }` | idem |
| `POST /api/tournois/{tournoi}/rounds` ✅ | `{ rounds: [{ id, numero_round }] }` | — |
| `DELETE /api/tournois/{tournoi}/rounds/{round}` ✅ | — | — |
| `POST /api/rounds/{round}/matchs` ✅ | `{ id, numero_match, equipes: [id, id] }` | — |
| `DELETE /api/rounds/{round}/matchs/{match}` ✅ | — | — |
| `PUT /api/tournois/{tournoi}/matchs/{match}/score` ✅ | `{ equipe_id, score }` | — |

✅ = route déjà écrite sur `main`.

En cas d'erreur, les vues affichent le `message` de la réponse (422 de
validation : `{ message, errors }`).

## 3. Règles que les contrôleurs doivent appliquer

`api-fictive.js` les applique déjà, pour que les vues affichent les mêmes erreurs :

- 12 équipes au maximum : création refusée au-delà, et pas plus de 12 inscriptions validées ;
- un joueur n'est que dans une seule équipe (403 s'il crée ou rejoint une deuxième équipe) ;
- seuls les membres d'une équipe la modifient (`EquipePolicy::update`) ;
- deux équipes ne peuvent pas avoir le même nom ;
- supprimer une équipe supprime ses joueurs et ses participations aux matchs ;
- scores et points : nombres entiers positifs ; une équipe ne joue pas contre elle-même.

## 4. Ce qui manque en base pour ces vues (migrations de Lauryne)

- **`joueurs.user_id`** (clé étrangère vers `users`, peut être vide) : relie un
  compte à son joueur. Sans elle, impossible de savoir quelle est l'équipe de la
  personne connectée, et la route `DELETE …/membres/{user}` ne peut pas trouver le joueur.
- **`equipes.inscription`** (texte, `non_inscrite` par défaut) : l'état de la
  demande d'inscription, utilisé par `POST /api/equipes/{equipe}/inscription`
  et `PATCH /api/admin/equipes/{equipe}/inscription`.
