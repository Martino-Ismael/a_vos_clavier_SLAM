// Requêtes vers l'API, avec le cookie de session et le jeton CSRF.

export class ErreurApi extends Error {
    constructor(message, statut = 0, erreurs = {}) {
        super(message);
        this.statut = statut;
        this.erreurs = erreurs;
    }
}

const jetonCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function requete(methode, url, donnees = undefined) {
    let reponse;

    try {
        reponse = await fetch(url, {
            method: methode,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                ...(donnees !== undefined ? { 'Content-Type': 'application/json' } : {}),
                ...(methode !== 'GET' ? { 'X-CSRF-TOKEN': jetonCsrf() } : {}),
            },
            body: donnees !== undefined ? JSON.stringify(donnees) : undefined,
        });
    } catch {
        throw new ErreurApi('Impossible de joindre le serveur.');
    }

    const corps = reponse.status === 204 ? {} : await reponse.json().catch(() => ({}));

    if (!reponse.ok) {
        const messages = {
            401: 'Vous devez être connecté.',
            403: "Vous n'avez pas le droit de faire cette action.",
            404: 'Élément introuvable.',
            419: 'Votre session a expiré. Rechargez la page.',
        };
        throw new ErreurApi(corps.message ?? messages[reponse.status] ?? `Erreur ${reponse.status}.`, reponse.status, corps.errors ?? {});
    }

    // Les ressources Laravel enveloppent les données dans « data »
    return corps.data ?? corps;
}
