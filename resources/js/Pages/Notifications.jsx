import Avatar from '@/Components/Avatar';
import EmptyState from '@/Components/EmptyState';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { timeAgo } from '@/lib/time';
import { useCursorPagination } from '@/lib/useCursorPagination';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const TYPE_META = {
    post_like: { icon: '❤️', link: (n) => (n.related_id ? `/posts/${n.related_id}` : null) },
    post_comment: { icon: '💬', link: (n) => (n.related_id ? `/posts/${n.related_id}` : null) },
    post_share: { icon: '🔗', link: (n) => (n.related_id ? `/posts/${n.related_id}` : null) },
    friend_request: { icon: '🤝', link: (n) => (n.related_user ? `/u/${n.related_user.username}` : null) },
    friend_accept: { icon: '🎉', link: (n) => (n.related_user ? `/u/${n.related_user.username}` : null) },
    message: { icon: '✉️', link: (n) => (n.related_id ? `/messages/${n.related_id}` : null) },
    group_invite: { icon: '👥', link: (n) => (n.related_id ? `/groups/${n.related_id}` : null) },
};

export default function Notifications({ notifications }) {
    const { items, setItems, nextCursor, loading, loadMore } =
        useCursorPagination('/notifications', {}, notifications);

    const markAllRead = async () => {
        await api.post('/notifications/read-all');
        setItems((prev) => prev.map((n) => ({ ...n, is_read: true })));
        router.reload({ only: ['unread_notifications_count'] });
    };

    const markRead = async (notification) => {
        if (notification.is_read) return;

        setItems((prev) =>
            prev.map((n) => (n.id === notification.id ? { ...n, is_read: true } : n)),
        );

        try {
            await api.post(`/notifications/${notification.id}/read`);
            router.reload({ only: ['unread_notifications_count'] });
        } catch {
            // silencieux : l'état local reste cohérent pour l'UX
        }
    };

    const removeNotification = async (notification) => {
        await api.delete(`/notifications/${notification.id}`);
        setItems((prev) => prev.filter((n) => n.id !== notification.id));
    };

    const answerFriendRequest = async (notification, action) => {
        await api.post(`/friendships/${notification.related_id}/${action}`);
        removeNotification(notification);
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Notifications
                    </h2>
                    {items.some((n) => !n.is_read) && (
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="rounded-full bg-white px-4 py-2 text-sm font-semibold text-orange-600 shadow-sm transition hover:bg-orange-50"
                        >
                            Tout marquer comme lu
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Notifications" />

            <div className="mx-auto max-w-2xl space-y-4 px-4 py-6 sm:px-0">
                {items.length === 0 && !loading ? (
                    <EmptyState
                        icon="🔔"
                        title="Aucune notification"
                        subtitle="Les likes, commentaires et demandes d'amis apparaîtront ici."
                    />
                ) : (
                    <div className="divide-y divide-gray-100 rounded-lg bg-white shadow-sm">
                        {items.map((notification) => {
                            const meta = TYPE_META[notification.type] ?? { icon: '🔔', link: () => null };
                            const link = meta.link(notification);

                            const body = (
                                <>
                                    <span className="text-xl" aria-hidden="true">
                                        {meta.icon}
                                    </span>
                                    {notification.related_user && (
                                        <Avatar user={notification.related_user} size="sm" />
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <p className={`text-sm ${notification.is_read ? 'text-gray-600' : 'font-semibold text-gray-900'}`}>
                                            {notification.title}
                                        </p>
                                        <p className={`truncate text-sm ${notification.is_read ? 'text-gray-400' : 'text-gray-600'}`}>
                                            {notification.message}
                                        </p>
                                        <p className="mt-0.5 text-xs text-gray-400">
                                            {timeAgo(notification.created_at)}
                                        </p>
                                    </div>
                                    {!notification.is_read && (
                                        <span className="h-2.5 w-2.5 shrink-0 rounded-full bg-orange-600" aria-label="Non lue" />
                                    )}
                                </>
                            );

                            return (
                                <div
                                    key={notification.id}
                                    className={`flex items-start gap-3 px-4 py-3 ${
                                        notification.is_read ? '' : 'bg-orange-50/60'
                                    }`}
                                >
                                    {link ? (
                                        <Link
                                            href={link}
                                            onClick={() => markRead(notification)}
                                            className="flex min-w-0 flex-1 items-center gap-3"
                                        >
                                            {body}
                                        </Link>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => markRead(notification)}
                                            className="flex min-w-0 flex-1 items-center gap-3 text-left"
                                        >
                                            {body}
                                        </button>
                                    )}

                                    <div className="flex shrink-0 flex-col items-end gap-1">
                                        {notification.type === 'friend_request' && !notification.is_read && (
                                            <span className="flex gap-1">
                                                <button
                                                    type="button"
                                                    onClick={() => answerFriendRequest(notification, 'accept')}
                                                    className="rounded-full bg-orange-600 px-3 py-1 text-xs font-semibold text-white hover:bg-orange-700"
                                                >
                                                    Accepter
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => answerFriendRequest(notification, 'decline')}
                                                    className="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-200"
                                                >
                                                    Refuser
                                                </button>
                                            </span>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() => removeNotification(notification)}
                                            className="text-xs text-gray-400 hover:text-red-600"
                                            title="Supprimer"
                                        >
                                            ×
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}

                {nextCursor && (
                    <button
                        type="button"
                        onClick={loadMore}
                        disabled={loading}
                        className="w-full rounded-lg bg-white py-3 text-sm font-semibold text-orange-600 shadow-sm transition hover:bg-orange-50 disabled:opacity-50"
                    >
                        {loading ? 'Chargement…' : 'Charger plus'}
                    </button>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
