import Avatar from '@/Components/Avatar';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { timeAgo } from '@/lib/time';
import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

const POLL_INTERVAL = 8000; // fallback si Reverb non configuré (window.Echo absent)

export default function Show({ conversation, messages }) {
    const me = usePage().props.auth.user;

    // Messages initiaux : API renvoie DESC → on affiche en ASC (chronologique).
    const ordered = useMemo(
        () => [...(messages.data ?? [])].reverse(),
        [messages],
    );

    const [items, setItems] = useState(ordered);
    const [olderCursor, setOlderCursor] = useState(
        messages.meta?.next_cursor ?? null,
    );
    const [draft, setDraft] = useState('');
    const [sending, setSending] = useState(false);
    const [loadingOlder, setLoadingOlder] = useState(false);

    const bottomRef = useRef(null);
    const listRef = useRef(null);

    const scrollToBottom = () =>
        bottomRef.current?.scrollIntoView({ behavior: 'smooth' });

    useEffect(() => {
        scrollToBottom();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Temps réel (Reverb) : réception instantanée des messages du canal privé.
    useEffect(() => {
        if (!window.Echo) return undefined;

        const channelName = `conversation.${conversation.id}`;
        const channel = window.Echo.private(channelName);

        channel.listen('.MessageSent', (event) => {
            setItems((prev) =>
                prev.some((message) => message.id === event.message.id)
                    ? prev
                    : [...prev, event.message],
            );
            // Maintient les accusés de lecture tant que le fil est ouvert.
            api.post(`/conversations/${conversation.id}/read`);
        });

        return () => {
            window.Echo.leave(channelName);
        };
    }, [conversation.id]);

    // Polling de secours uniquement quand Reverb n'est pas configuré.
    useEffect(() => {
        if (window.Echo) return undefined;

        const timer = setInterval(async () => {
            try {
                const { data } = await api.get(`/conversations/${conversation.id}`, {
                    params: { per_page: 30 },
                });
                const fresh = [...data.data].reverse();

                setItems((prev) => {
                    const seen = new Set(prev.map((message) => message.id));
                    const additions = fresh.filter((message) => !seen.has(message.id));
                    return additions.length ? [...prev, ...additions] : prev;
                });
            } catch {
                // réseau instable : on réessaiera au prochain tick
            }
        }, POLL_INTERVAL);

        return () => clearInterval(timer);
    }, [conversation.id]);

    useEffect(() => {
        if (items.length !== ordered.length) scrollToBottom();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [items.length]);

    const loadOlder = async () => {
        if (!olderCursor || loadingOlder) return;
        setLoadingOlder(true);

        try {
            const { data } = await api.get(`/conversations/${conversation.id}`, {
                params: { cursor: olderCursor, per_page: 30 },
            });
            const older = [...data.data].reverse();
            setItems((prev) => [...older, ...prev]);
            setOlderCursor(data.meta?.next_cursor ?? null);
        } finally {
            setLoadingOlder(false);
        }
    };

    const send = async (e) => {
        e.preventDefault();
        const text = draft.trim();
        if (!text || sending) return;
        setSending(true);

        try {
            const { data } = await api.post(
                `/conversations/${conversation.id}/messages`,
                { message: text },
            );
            setItems((prev) => [...prev, data.data]);
            setDraft('');
            setTimeout(scrollToBottom, 50);
        } finally {
            setSending(false);
        }
    };

    const title =
        conversation.type === 'group'
            ? conversation.name
            : (conversation.participants ?? [])
                  .filter((p) => p.id !== me.id)
                  .map((p) => p.full_name)
                  .join(', ') || 'Conversation';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="truncate text-xl font-semibold leading-tight text-gray-800">
                    <Link href={route('messages.index')} className="text-orange-600 hover:underline">
                        ‹ Messages
                    </Link>
                    <span className="mx-2 text-gray-300">|</span>
                    {title}
                    {conversation.type === 'group' && (
                        <span className="ms-2 text-sm font-normal text-gray-500">
                            {(conversation.participants ?? []).length} participants
                        </span>
                    )}
                </h2>
            }
        >
            <Head title={title} />

            <div className="mx-auto flex h-[calc(100vh-13rem)] max-w-2xl flex-col px-4 py-4 sm:px-0">
                <div
                    ref={listRef}
                    className="flex-1 space-y-3 overflow-y-auto rounded-lg bg-white p-4 shadow-sm"
                >
                    {olderCursor && (
                        <button
                            type="button"
                            onClick={loadOlder}
                            disabled={loadingOlder}
                            className="mx-auto block rounded-full bg-gray-100 px-4 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-200 disabled:opacity-50"
                        >
                            {loadingOlder ? 'Chargement…' : 'Messages précédents'}
                        </button>
                    )}

                    {items.length === 0 && (
                        <p className="py-8 text-center text-sm text-gray-400">
                            Démarrez la conversation 🍳
                        </p>
                    )}

                    {items.map((message) => {
                        const mine = message.sender?.id === me.id;

                        return (
                            <div
                                key={message.id}
                                className={`flex items-end gap-2 ${mine ? 'flex-row-reverse' : ''}`}
                            >
                                {!mine && (
                                    <Link href={`/u/${message.sender?.username}`}>
                                        <Avatar user={message.sender} size="sm" />
                                    </Link>
                                )}
                                <div
                                    className={`max-w-[75%] rounded-2xl px-3.5 py-2 ${
                                        mine
                                            ? 'rounded-br-sm bg-orange-600 text-white'
                                            : 'rounded-bl-sm bg-gray-100 text-gray-900'
                                    }`}
                                >
                                    {conversation.type === 'group' && !mine && (
                                        <p className="mb-0.5 text-xs font-semibold text-orange-600">
                                            @{message.sender?.username}
                                        </p>
                                    )}
                                    {message.file_url && (
                                        <a
                                            href={message.file_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="mb-1 block text-sm underline"
                                        >
                                            {message.message_type === 'image' ? '📷 Photo' : '📎 Fichier'}
                                        </a>
                                    )}
                                    {message.message && (
                                        <p className="whitespace-pre-wrap break-words text-sm">
                                            {message.message}
                                        </p>
                                    )}
                                    <p
                                        className={`mt-0.5 text-right text-[10px] ${
                                            mine ? 'text-orange-200' : 'text-gray-400'
                                        }`}
                                    >
                                        {timeAgo(message.created_at)}
                                    </p>
                                </div>
                            </div>
                        );
                    })}

                    <div ref={bottomRef} />
                </div>

                <form onSubmit={send} className="mt-3 flex gap-2">
                    <input
                        type="text"
                        value={draft}
                        onChange={(e) => setDraft(e.target.value)}
                        placeholder="Écrivez votre message…"
                        maxLength={5000}
                        className="min-w-0 flex-1 rounded-full border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                    />
                    <button
                        type="submit"
                        disabled={sending || !draft.trim()}
                        className="rounded-full bg-orange-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                    >
                        Envoyer
                    </button>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
