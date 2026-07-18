/**
 * Formate une date ISO en « il y a … » (français, sans dépendance).
 */
export function timeAgo(iso) {
    if (!iso) return '';

    const date = new Date(iso);
    const seconds = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));

    if (seconds < 60) return "à l'instant";

    const units = [
        ['année', 365 * 24 * 3600],
        ['mois', 30 * 24 * 3600],
        ['jour', 24 * 3600],
        ['heure', 3600],
        ['minute', 60],
    ];

    for (const [label, size] of units) {
        const value = Math.floor(seconds / size);
        if (value >= 1) {
            return label === 'mois'
                ? `il y a ${value} mois`
                : `il y a ${value} ${label}${value > 1 ? 's' : ''}`;
        }
    }

    return "à l'instant";
}
