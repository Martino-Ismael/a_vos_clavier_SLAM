# Authentification de l'API

Partie « Authentification » du cahier des charges. Elle repose sur Laravel Fortify (connexion, inscription, session) et sur spatie/laravel-permission (rôle administrateur).

## Principe : la session sert de jeton

- La première requête à l'API crée une session. Laravel renvoie deux cookies : `laravel-session` (la session) et `XSRF-TOKEN` (protection CSRF).
- Après la connexion, la session contient l'utilisateur. Le cookie `laravel-session`, renvoyé à chaque requête, est le jeton d'authentification.
- Les routes `/api/...` répondent toujours en JSON, que le client envoie ou non `Accept: application/json`.

## Routes

| Fonction (cahier) | Route | Entrée | Réponse |
| --- | --- | --- | --- |
| User login | `POST /api/login` | `email`, `password` | 200 si réussi, 401 sinon (avec `errors`) ; 429 après 5 tentatives en une minute pour le même e-mail et la même IP |
| Register a new user | `POST /api/register` | `name`, `email`, `password` (8 à 48 caractères) | 201 si réussi, 401 sinon (avec `errors`) |
| Get the current authenticated user | `GET /api/user` | le cookie de session | 200 `{"data": {"id", "email", "name"}}`, 401 pour un visiteur |
| (déconnexion) | `POST /api/logout` | le cookie de session | 204 |

## Le jeton CSRF

Les requêtes POST, PUT, PATCH et DELETE doivent prouver qu'elles viennent bien de l'application, sinon Laravel répond 419 :

- **Navigateur sur le même site (le front) :** il envoie de lui-même l'en-tête `Sec-Fetch-Site: same-origin`, qui suffit. Avec fetch, ajouter `credentials: 'include'` pour que les cookies partent.
- **Postman ou curl :** recopier la valeur du cookie `XSRF-TOKEN`, décodée (`%3D` devient `=`), dans l'en-tête `X-XSRF-TOKEN`.

Exemple avec curl :

```bash
# 1. Première consultation : la session est créée (401, on n'est pas encore connecté)
curl -i -c cookies.txt http://127.0.0.1:8000/api/user

# 2. Connexion
XSRF=$(grep XSRF-TOKEN cookies.txt | awk '{print $7}' | python3 -c "import sys,urllib.parse;print(urllib.parse.unquote(sys.stdin.read().strip()))")
curl -i -b cookies.txt -c cookies.txt -H "X-XSRF-TOKEN: $XSRF" \
     -X POST http://127.0.0.1:8000/api/login -d "email=admin@exemple.test" -d "password=Secret123!"

# 3. Qui suis-je ?
curl -i -b cookies.txt http://127.0.0.1:8000/api/user
```

## Administrateurs

- La consultation est libre.
- Créer, modifier ou supprimer des données demande la permission `gerer-donnees`, que porte le rôle `administrateur`.
- Un compte créé par `POST /api/register` n'est jamais administrateur, même si la requête le demande.
- Pour créer un administrateur, ou promouvoir un compte existant :

```bash
php artisan app:make-admin admin@exemple.test
```

Si le compte n'existe pas, la commande demande son nom et son mot de passe. Avec Docker : `docker compose exec <service> php artisan app:make-admin ...`.

## Protéger une route de données (pour le reste de l'équipe)

Dans `routes/web.php`, à l'intérieur du groupe `api` :

- les routes `GET` (consultation) se placent hors du groupe `auth` ;
- les routes `POST`, `PUT`, `PATCH` et `DELETE` se placent dans le groupe `permission:gerer-donnees`, lui-même dans `auth`.

Résultat : 401 pour un visiteur, 403 pour un compte sans le rôle administrateur, et la route s'exécute pour un administrateur.

## Installation et tests

```bash
composer install
php artisan migrate --seed
php artisan test --filter=ApiAuthenticationTest
```
