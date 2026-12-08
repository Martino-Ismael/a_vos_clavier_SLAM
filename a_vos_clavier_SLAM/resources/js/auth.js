// Authentification côté navigateur.
// - Les formulaires <form data-api="..."> (connexion, inscription) sont envoyés
//   en JSON à l'API ; le navigateur joint lui-même le cookie de session.
// - Les boutons [data-logout] appellent POST /api/logout.

const jetonCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function appelerApi(url, donnees = {}) {
    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': jetonCsrf(),
        },
        body: JSON.stringify(donnees),
    });
}

// Affiche chaque message dans son <p data-erreur="champ">, et cache les autres.
function afficherErreurs(formulaire, erreurs) {
    formulaire.querySelectorAll('[data-erreur]').forEach((zone) => {
        const message = erreurs[zone.dataset.erreur]?.[0] ?? '';
        zone.textContent = message;
        zone.hidden = message === '';
    });
}

// Traduit la réponse de l'API en messages pour l'utilisateur.
function erreursPour(statut, corps, formulaire) {
    if (statut === 429) {
        return { general: ['Trop de tentatives. Réessayez dans une minute.'] };
    }
    if (statut === 419) {
        return { general: ['Votre session a expiré. Rechargez la page.'] };
    }
    if (statut === 401 && formulaire.dataset.messageRefus) {
        return { general: [formulaire.dataset.messageRefus] };
    }
    if (statut === 401 && corps.errors) {
        return corps.errors;
    }
    return { general: [`Une erreur est survenue (code ${statut}).`] };
}

document.querySelectorAll('form[data-api]').forEach((formulaire) => {
    formulaire.addEventListener('submit', async (evenement) => {
        evenement.preventDefault();

        const bouton = formulaire.querySelector('[type="submit"]');
        bouton.disabled = true;
        afficherErreurs(formulaire, {});

        try {
            const reponse = await appelerApi(formulaire.dataset.api, Object.fromEntries(new FormData(formulaire)));

            if (reponse.ok) {
                window.location.href = formulaire.dataset.redirect ?? '/';
                return;
            }

            const corps = await reponse.json().catch(() => ({}));
            afficherErreurs(formulaire, erreursPour(reponse.status, corps, formulaire));
        } catch {
            afficherErreurs(formulaire, { general: ['Impossible de joindre le serveur.'] });
        }

        bouton.disabled = false;
    });
});

document.querySelectorAll('[data-logout]').forEach((bouton) => {
    bouton.addEventListener('click', async () => {
        bouton.disabled = true;
        await appelerApi('/api/logout').catch(() => {});
        window.location.href = '/';
    });
});
