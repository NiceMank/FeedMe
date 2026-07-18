import { useCallback, useRef, useState } from 'react';
import api from '@/lib/api';

/**
 * Pagination par curseur unifiée : réutilise la forme { data, meta } des
 * réponses API (identique aux props initiales injectées par Inertia).
 */
export function useCursorPagination(endpoint, params, initial) {
    const [items, setItems] = useState(initial?.data ?? []);
    const [nextCursor, setNextCursor] = useState(
        initial?.meta?.next_cursor ?? null,
    );
    const [loading, setLoading] = useState(false);
    const paramsRef = useRef(params);
    paramsRef.current = params;

    const loadMore = useCallback(async () => {
        if (!nextCursor || loading) return;
        setLoading(true);
        try {
            const { data } = await api.get(endpoint, {
                params: { ...paramsRef.current, cursor: nextCursor },
            });
            setItems((prev) => {
                const seen = new Set(prev.map((item) => item.id));
                return [...prev, ...data.data.filter((item) => !seen.has(item.id))];
            });
            setNextCursor(data.meta?.next_cursor ?? null);
        } finally {
            setLoading(false);
        }
    }, [endpoint, nextCursor, loading]);

    const reset = useCallback((newInitial) => {
        setItems(newInitial?.data ?? []);
        setNextCursor(newInitial?.meta?.next_cursor ?? null);
    }, []);

    return { items, setItems, nextCursor, loading, loadMore, reset };
}
