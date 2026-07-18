import Avatar from '@/Components/Avatar';
import EmptyState from '@/Components/EmptyState';
import Modal from '@/Components/Modal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { timeAgo } from '@/lib/time';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function Index({ conversations }) {
    const me = usePage().props.auth.user;
    const [composing, setComposing] = useState(false);

    const items = conversations.data ?? [];

    const title = (conversation) => {
        if (conversation.type === 'group') return conversation.name;

        const others = (conversation.participants ?? []).filter(
            (participant) => participant.id !== me.id,
        );

        return others.map((p) => p.full_name).join(', ') || 'Conversation';
    };

    const preview = (conversation) => {
        const last = conversation.last_message;
        if (!last) return 'Aucun message pour le moment';

        const mine = last.sender?.id === me.id;
        const text = last.message ?? (last.message_type === 'image' ? '📷 Photo' : '📎 Fichier');

        return `${mine ? 'Vous : ' : ''}${text}`;
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Messages
                    </h2>
                    <button
                        type="button"
                        onClick={() => setComposing(true)}
                        className="rounded-full bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700"
                    >
                        + Nouveau message
                    </button>
                </div>
            }
        >
            <Head title="Messages" />

            <div className="mx-auto max-w-2xl px-4 py-6 sm:px-0">
                {items.length === 0 ? (
                    <EmptyState
                        icon="💬"
                        title="Aucune conversation"
                        subtitle="Écrivez à un gourmand pour démarrer une discussion !"
                    />
                ) : (
                    <div className="divide-y divide-gray-100 rounded-lg bg-white shadow-sm">
                        {items.map((conversation) => (
                            <Link
                                key={conversation.id}
                                href={`/messages/${conversation.id}`}
                                className="flex items-center gap-3 px-4 py-3 transition hover:bg-orange-50"
                            >
                                <div className="flex -space-x-2">
                                    {(conversation.participants ?? [])
                                        .filter((p) => p.id !== me.id)
                                        .slice(0, 2)
                                        .map((participant) => (
                                            <Avatar
                                                key={participant.id}
                                                user={participant}
                                                className="ring-2 ring-white"
                                            />
                                        ))}
                                </div>

                                <div className="min-w-0 flex-1">
                                    <div className="flex items-baseline justify-between gap-2">
                                        <p
                                            className={`truncate text-gray-900 ${
                                                conversation.unread_count > 0 ? 'font-bold' : 'font-semibold'
                                            }`}
                                        >
                                            {title(conversation)}
                                        </p>
                                        <span className="shrink-0 text-xs text-gray-400">
                                            {timeAgo(conversation.last_activity)}
                                        </span>
                                    </div>
                                    <p
                                        className={`truncate text-sm ${
                                            conversation.unread_count > 0
                                                ? 'font-semibold text-gray-800'
                                                : 'text-gray-500'
                                        }`}
                                    >
                                        {preview(conversation)}
                                    </p>
                                </div>

                                {conversation.unread_count > 0 && (
                                    <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-orange-600 px-1.5 text-xs font-bold text-white">
                                        {conversation.unread_count}
                                    </span>
                                )}
                            </Link>
                        ))}
                    </div>
                )}
            </div>

            <NewMessageModal show={composing} onClose={() => setComposing(false)} />
        </AuthenticatedLayout>
    );
}

function NewMessageModal({ show, onClose }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [searching, setSearching] = useState(false);
    const [creating, setCreating] = useState(false);
    const debounce = useRef(null);

    const search = (value) => {
        setQuery(value);
        clearTimeout(debounce.current);

        const q = value.trim();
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
    };

    const startConversation = async (user) => {
        if (creating) return;
        setCreating(true);

        try {
            const { data } = await api.post('/conversations', {
                type: 'direct',
                user_id: user.id,
            });
            router.visit(`/messages/${data.data.id}`);
        } finally {
            setCreating(false);
        }
    };

    return (
        <Modal show={show} onClose={onClose} maxWidth="md">
            <div className="p-6">
                <h3 className="text-lg font-semibold text-gray-900">
                    Nouveau message
                </h3>

                <input
                    type="search"
                    value={query}
                    onChange={(e) => search(e.target.value)}
                    placeholder="Rechercher un utilisateur…"
                    className="mt-4 block w-full rounded-full border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                    autoFocus
                />

                <div className="mt-4 max-h-80 overflow-y-auto">
                    {searching && (
                        <p className="py-2 text-sm text-gray-400">Recherche…</p>
                    )}

                    {!searching &&
                        results.map((user) => (
                            <button
                                key={user.id}
                                type="button"
                                onClick={() => startConversation(user)}
                                disabled={creating}
                                className="flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left transition hover:bg-orange-50 disabled:opacity-50"
                            >
                                <Avatar user={user} />
                                <div className="min-w-0">
                                    <p className="truncate font-semibold text-gray-900">
                                        {user.full_name}
                                    </p>
                                    <p className="truncate text-sm text-gray-500">
                                        @{user.username}
                                    </p>
                                </div>
                            </button>
                        ))}

                    {!searching && query.trim().length >= 2 && results.length === 0 && (
                        <p className="py-2 text-sm text-gray-400">
                            Aucun utilisateur trouvé.
                        </p>
                    )}
                </div>
            </div>
        </Modal>
    );
}
