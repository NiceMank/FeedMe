import Avatar from '@/Components/Avatar';
import EmptyState from '@/Components/EmptyState';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function Explore({ trending }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [searching, setSearching] = useState(false);
    const debounce = useRef(null);

    useEffect(() => {
        clearTimeout(debounce.current);

        const q = query.trim();
        if (q.length < 2) {
            setResults([]);
            setSearching(false);
            return;
        }

        setSearching(true);
        debounce.current = setTimeout(async () => {
            try {
                const { data } = await api.get('/users', { params: { q } });
                setResults(data.data);
            } finally {
                setSearching(false);
            }
        }, 300);

        return () => clearTimeout(debounce.current);
    }, [query]);

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Découvrir
                </h2>
            }
        >
            <Head title="Découvrir" />

            <div className="mx-auto max-w-2xl space-y-6 px-4 py-6 sm:px-0">
                <div>
                    <input
                        type="search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Rechercher un gourmand (@pseudo, prénom, nom)…"
                        className="w-full rounded-full border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500"
                    />
                </div>

                {searching && (
                    <p className="text-sm text-gray-400">Recherche…</p>
                )}

                {!searching && results.length > 0 && (
                    <section className="divide-y divide-gray-100 rounded-lg bg-white shadow-sm">
                        {results.map((user) => (
                            <Link
                                key={user.id}
                                href={`/u/${user.username}`}
                                className="flex items-center gap-3 px-4 py-3 transition hover:bg-orange-50"
                            >
                                <Avatar user={user} />
                                <div className="min-w-0">
                                    <p className="truncate font-semibold text-gray-900">
                                        {user.full_name}
                                        {user.is_verified && ' ✔️'}
                                    </p>
                                    <p className="truncate text-sm text-gray-500">
                                        @{user.username}
                                        {user.bio && ` — ${user.bio}`}
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </section>
                )}

                {!searching && query.trim().length >= 2 && results.length === 0 && (
                    <EmptyState
                        icon="🔍"
                        title="Aucun résultat"
                        subtitle={`Personne ne correspond à « ${query.trim()} ».`}
                    />
                )}

                <section>
                    <h3 className="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">
                        Hashtags tendance
                    </h3>

                    {trending.length === 0 ? (
                        <EmptyState
                            icon="#️⃣"
                            title="Pas encore de hashtags"
                            subtitle="Utilisez des #hashtags dans vos publications pour les faire apparaître ici."
                        />
                    ) : (
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {trending.map((tag) => (
                                <Link
                                    key={tag.name}
                                    href={`/hashtags/${encodeURIComponent(tag.name)}`}
                                    className="rounded-lg bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow"
                                >
                                    <p className="truncate font-semibold text-orange-600">
                                        #{tag.name}
                                    </p>
                                    <p className="mt-1 text-xs text-gray-500">
                                        {tag.usage_count} publication
                                        {tag.usage_count > 1 ? 's' : ''}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
