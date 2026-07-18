import axios from 'axios';

/**
 * Client HTTP pour l'API FeedMe (même origine, authentifié par session :
 * Sanctum EnsureFrontendRequestsAreStateful côté serveur).
 */
const api = axios.create({
    baseURL: '/api',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            // Session expirée → retour au login.
            window.location.href = route('login');
        }
        return Promise.reject(error);
    },
);

export default api;
