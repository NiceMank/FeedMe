import Avatar from '@/Components/Avatar';
import EmptyState from '@/Components/EmptyState';
import PostCard from '@/Components/PostCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { useCursorPagination } from '@/lib/useCursorPagination';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Show({
    profileUser,
    stats,
    viewerRelation,
    posts,
    isOwnProfile,
}) {
    const [relation, setRelation] = useState(viewerRelation);
    const [busy, setBusy] = useState(false);

    const { items, setItems, nextCursor, loading, loadMore } =
        useCursorPagination('/posts', { user_id: profileUser.id }, posts ?? { data: [] });

    const sendFriendRequest = async () => {
        setBusy(true);
        try {
            const { data } = await api.post(`/users/${profileUser.id}/friend-request`);
            setRelation((prev) => ({
                ...prev,
                friendship_id: data.friendship_id,
                friendship_status: 'pending',
                friendship_direction: 'outgoing',
            }));
        } catch (error) {
            window.alert(error.response?.data?.message ?? 'Action impossible.');
        } finally {
            setBusy(false);
        }
    };

    const cancelOrUnfriend = async () => {
        if (!relation.friendship_id) return;

        const message =
            relation.friendship_status === 'accepted'
                ? `Retirer @${profileUser.username} de vos amis ?`
                : 'Annuler cette demande ?';

        if (!window.confirm(message)) return;
        setBusy(true);
        try {
            await api.delete(`/friendships/${relation.friendship_id}`);
            setRelation((prev) => ({
                ...prev,
                is_friend: false,
                friendship_id: null,
                friendship_status: null,
                friendship_direction: null,
            }));
        } finally {
            setBusy(false);
        }
    };

    const answerRequest = async (action) => {
        if (!relation.friendship_id) return;
        setBusy(true);
        try {
            await api.post(`/friendships/${relation.friendship_id}/${action}`);
            if (action === 'accept') {
                setRelation((prev) => ({
                    ...prev,
                    is_friend: true,
                    friendship_status: 'accepted',
                }));
            } else {
                setRelation((prev) => ({
                    ...prev,
                    friendship_id: null,
                    friendship_status: null,
                    friendship_direction: null,
                }));
            }
        } finally {
            setBusy(false);
        }
    };

    const openConversation = async () => {
        setBusy(true);
        try {
            const { data } = await api.post('/conversations', {
                type: 'direct',
                user_id: profileUser.id,
            });
            router.visit(`/messages/${data.data.id}`);
        } finally {
            setBusy(false);
        }
    };

    const isPrivate = relation.is_private_account;

    return (
        <AuthenticatedLayout>
            <Head title={`@${profileUser.username}`} />

            <div className="mx-auto max-w-2xl space-y-6 px-4 py-6 sm:px-0">
                {/* En-tête du profil */}
                <section className="rounded-lg bg-white p-6 shadow-sm">
                    <div className="flex items-start gap-5">
                        <Avatar user={profileUser} size="xl" />

                        <div className="min-w-0 flex-1">
                            <h1 className="text-2xl font-bold text-gray-900">
                                {profileUser.full_name}
                                {profileUser.is_verified && ' ✔️'}
                            </h1>
                            <p className="text-gray-500">@{profileUser.username}</p>

                            {profileUser.bio && (
                                <p className="mt-3 whitespace-pre-wrap text-gray-700">
                                    {profileUser.bio}
                                </p>
                            )}

                            {profileUser.location && (
                                <p className="mt-1 text-sm text-gray-500">
                                    📍 {profileUser.location}
                                </p>
                            )}

                            <div className="mt-3 flex gap-5 text-sm">
                                <span>
                                    <strong className="text-gray-900">{stats.posts_count}</strong>{' '}
                                    <span className="text-gray-500">publication{stats.posts_count > 1 ? 's' : ''}</span>
                                </span>
                                {stats.friends_count !== null && (
                                    <span>
                                        <strong className="text-gray-900">{stats.friends_count}</strong>{' '}
                                        <span className="text-gray-500">ami{stats.friends_count > 1 ? 's' : ''}</span>
                                    </span>
                                )}
                                {isPrivate && (
                                    <span className="text-gray-400">🔒 Compte privé</span>
                                )}
                            </div>

                            <div className="mt-4 flex flex-wrap gap-2">
                                {isOwnProfile ? (
                                    <Link
                                        href={route('profile.edit')}
                                        className="rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200"
                                    >
                                        Modifier mon profil
                                    </Link>
                                ) : (
                                    <>
                                        <FriendshipButton
                                            relation={relation}
                                            busy={busy}
                                            onSend={sendFriendRequest}
                                            onCancel={cancelOrUnfriend}
                                            onAccept={() => answerRequest('accept')}
                                            onDecline={() => answerRequest('decline')}
                                        />
                                        <button
                                            type="button"
                                            onClick={openConversation}
                                            disabled={busy}
                                            className="rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200 disabled:opacity-50"
                                        >
                                            ✉️ Message
                                        </button>
                                    </>
                                )}
                            </div>
                        </div>
                    </div>
                </section>

                {/* Publications */}
                {isPrivate ? (
                    <EmptyState
                        icon="🔒"
                        title="Compte privé"
                        subtitle={`Seuls les amis de @${profileUser.username} peuvent voir ses publications.`}
                    />
                ) : items.length === 0 && !loading ? (
                    <EmptyState
                        title="Aucune publication"
                        subtitle={
                            isOwnProfile
                                ? 'Partagez votre première publication depuis le fil !'
                                : `@${profileUser.username} n'a encore rien publié.`
                        }
                    />
                ) : (
                    <>
                        {items.map((post) => (
                            <PostCard
                                key={post.id}
                                post={post}
                                onDeleted={(id) =>
                                    setItems((prev) => prev.filter((p) => p.id !== id))
                                }
                            />
                        ))}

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
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}

function FriendshipButton({ relation, busy, onSend, onCancel, onAccept, onDecline }) {
    if (relation.friendship_status === 'accepted') {
        return (
            <button
                type="button"
                onClick={onCancel}
                disabled={busy}
                className="rounded-full bg-green-100 px-4 py-2 text-sm font-semibold text-green-700 transition hover:bg-green-200 disabled:opacity-50"
            >
                ✓ Amis
            </button>
        );
    }

    if (relation.friendship_status === 'pending') {
        if (relation.friendship_direction === 'outgoing') {
            return (
                <button
                    type="button"
                    onClick={onCancel}
                    disabled={busy}
                    className="rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-200 disabled:opacity-50"
                >
                    Demande envoyée · Annuler
                </button>
            );
        }

        return (
            <span className="flex gap-2">
                <button
                    type="button"
                    onClick={onAccept}
                    disabled={busy}
                    className="rounded-full bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                >
                    Accepter
                </button>
                <button
                    type="button"
                    onClick={onDecline}
                    disabled={busy}
                    className="rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-200 disabled:opacity-50"
                >
                    Refuser
                </button>
            </span>
        );
    }

    return (
        <button
            type="button"
            onClick={onSend}
            disabled={busy}
            className="rounded-full bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
        >
            + Ajouter en ami
        </button>
    );
}
