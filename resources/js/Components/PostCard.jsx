import Avatar from '@/Components/Avatar';
import HashtagText from '@/Components/HashtagText';
import api from '@/lib/api';
import { timeAgo } from '@/lib/time';
import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

const PRIVACY_LABELS = {
    public: '🌍 Public',
    friends: '👥 Amis',
    private: '🔒 Privé',
};

export default function PostCard({ post, expandComments = false, onDeleted }) {
    const me = usePage().props.auth.user;

    const [liked, setLiked] = useState(post.is_liked);
    const [likesCount, setLikesCount] = useState(post.likes_count ?? 0);
    const [saved, setSaved] = useState(post.is_saved);
    const [commentsCount, setCommentsCount] = useState(post.comments_count ?? 0);
    const [imageIndex, setImageIndex] = useState(0);
    const [copied, setCopied] = useState(false);

    const isOwner = me?.id === post.user?.id;
    const images = post.images ?? [];

    const toggleLike = async () => {
        const previousLiked = liked;
        const previousCount = likesCount;

        // Optimistic UI : on inverse immédiatement, on corrige au retour API.
        setLiked(!previousLiked);
        setLikesCount(previousLiked ? previousCount - 1 : previousCount + 1);

        try {
            const { data } = await api.post(`/posts/${post.id}/like`);
            setLiked(data.liked);
            setLikesCount(data.likes_count);
        } catch {
            setLiked(previousLiked);
            setLikesCount(previousCount);
        }
    };

    const toggleSave = async () => {
        const previous = saved;
        setSaved(!previous);

        try {
            const { data } = await api.post(`/posts/${post.id}/save`);
            setSaved(data.saved);
        } catch {
            setSaved(previous);
        }
    };

    const copyLink = async () => {
        try {
            await navigator.clipboard.writeText(
                `${window.location.origin}/posts/${post.id}`,
            );
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        } catch {
            // clipboard indisponible : silencieux
        }
    };

    const removePost = async () => {
        if (!window.confirm('Supprimer cette publication ?')) return;

        try {
            await api.delete(`/posts/${post.id}`);
            if (onDeleted) {
                onDeleted(post.id);
            } else {
                router.visit(route('feed'));
            }
        } catch {
            window.alert('Suppression impossible.');
        }
    };

    return (
        <article className="overflow-hidden rounded-lg bg-white shadow-sm">
            {/* En-tête */}
            <header className="flex items-center gap-3 px-4 py-3">
                <Link href={`/u/${post.user?.username}`}>
                    <Avatar user={post.user} />
                </Link>
                <div className="min-w-0 flex-1">
                    <Link
                        href={`/u/${post.user?.username}`}
                        className="block truncate font-semibold text-gray-900 hover:underline"
                    >
                        {post.user?.full_name}
                    </Link>
                    <div className="flex items-center gap-2 text-xs text-gray-500">
                        <span>@{post.user?.username}</span>
                        <span aria-hidden="true">·</span>
                        <Link
                            href={`/posts/${post.id}`}
                            className="hover:underline"
                        >
                            {timeAgo(post.created_at)}
                        </Link>
                        <span aria-hidden="true">·</span>
                        <span title="Confidentialité">
                            {PRIVACY_LABELS[post.privacy] ?? post.privacy}
                        </span>
                    </div>
                </div>
                {isOwner && (
                    <button
                        type="button"
                        onClick={removePost}
                        className="rounded-full p-2 text-gray-400 transition hover:bg-red-50 hover:text-red-600"
                        title="Supprimer"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="h-5 w-5">
                            <path strokeLinecap="round" strokeLinejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </button>
                )}
            </header>

            {/* Contenu */}
            {post.content && (
                <div className="px-4 pb-3">
                    <HashtagText
                        text={post.content}
                        className="text-[15px] text-gray-800"
                    />
                </div>
            )}

            {/* Carousel d'images */}
            {images.length > 0 && (
                <div className="relative bg-gray-100">
                    <Link href={`/posts/${post.id}`}>
                        <img
                            src={images[imageIndex]?.url}
                            alt={images[imageIndex]?.alt_text ?? 'Photo de la publication'}
                            className="aspect-square w-full object-cover sm:aspect-[4/3]"
                            loading="lazy"
                        />
                    </Link>
                    {images.length > 1 && (
                        <>
                            <button
                                type="button"
                                onClick={() =>
                                    setImageIndex(
                                        (imageIndex - 1 + images.length) %
                                            images.length,
                                    )
                                }
                                className="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-black/50 px-3 py-1 text-white transition hover:bg-black/70"
                                aria-label="Image précédente"
                            >
                                ‹
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    setImageIndex((imageIndex + 1) % images.length)
                                }
                                className="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-black/50 px-3 py-1 text-white transition hover:bg-black/70"
                                aria-label="Image suivante"
                            >
                                ›
                            </button>
                            <span className="absolute right-2 top-2 rounded-full bg-black/60 px-2 py-0.5 text-xs text-white">
                                {imageIndex + 1}/{images.length}
                            </span>
                        </>
                    )}
                </div>
            )}

            {/* Actions */}
            <div className="flex items-center gap-1 border-t border-gray-100 px-2 py-1">
                <button
                    type="button"
                    onClick={toggleLike}
                    className={`flex items-center gap-1.5 rounded-full px-3 py-2 text-sm font-medium transition ${
                        liked
                            ? 'text-red-600'
                            : 'text-gray-600 hover:bg-gray-100'
                    }`}
                    aria-pressed={liked}
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" fill={liked ? 'currentColor' : 'none'} className="h-5 w-5">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                    {likesCount}
                </button>

                <CommentsSection
                    post={post}
                    commentsCount={commentsCount}
                    onCountChange={setCommentsCount}
                    defaultOpen={expandComments}
                />

                <span className="flex-1" />

                <button
                    type="button"
                    onClick={copyLink}
                    className="flex items-center gap-1.5 rounded-full px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100"
                >
                    {copied ? '✓ Lien copié' : '🔗 Partager'}
                </button>

                <button
                    type="button"
                    onClick={toggleSave}
                    className={`flex items-center gap-1.5 rounded-full px-3 py-2 text-sm font-medium transition ${
                        saved
                            ? 'text-orange-600'
                            : 'text-gray-600 hover:bg-gray-100'
                    }`}
                    aria-pressed={saved}
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" fill={saved ? 'currentColor' : 'none'} className="h-5 w-5">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                    </svg>
                    <span className="hidden sm:inline">
                        {saved ? 'Sauvegardé' : 'Sauvegarder'}
                    </span>
                </button>
            </div>
        </article>
    );
}

function CommentsSection({ post, commentsCount, onCountChange, defaultOpen }) {
    const [open, setOpen] = useState(defaultOpen);
    const [comments, setComments] = useState([]);
    const [nextCursor, setNextCursor] = useState(null);
    const [loading, setLoading] = useState(false);
    const [draft, setDraft] = useState('');
    const [sending, setSending] = useState(false);
    const [loaded, setLoaded] = useState(false);

    const load = async (cursor = null) => {
        setLoading(true);
        try {
            const { data } = await api.get(`/posts/${post.id}/comments`, {
                params: cursor ? { cursor } : {},
            });
            setComments((prev) => (cursor ? [...prev, ...data.data] : data.data));
            setNextCursor(data.meta?.next_cursor ?? null);
            setLoaded(true);
        } finally {
            setLoading(false);
        }
    };

    const toggleOpen = () => {
        const next = !open;
        setOpen(next);
        if (next && !loaded) load();
    };

    const submit = async (e) => {
        e.preventDefault();
        const content = draft.trim();
        if (!content || sending) return;
        setSending(true);

        try {
            const { data } = await api.post(`/posts/${post.id}/comments`, {
                content,
            });
            setComments((prev) => [...prev, data.data]);
            onCountChange(commentsCount + 1);
            setDraft('');
        } finally {
            setSending(false);
        }
    };

    return (
        <div className="contents">
            <button
                type="button"
                onClick={toggleOpen}
                className="flex items-center gap-1.5 rounded-full px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100"
                aria-expanded={open}
            >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="h-5 w-5">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641a4.483 4.483 0 0 1-.923 1.785A5.969 5.969 0 0 0 6 21c1.282 0 2.47-.402 3.445-1.087.81.22 1.668.337 2.555.337Z" />
                </svg>
                {commentsCount}
            </button>

            {open && (
                <div className="w-full basis-full border-t border-gray-100 px-4 py-3">
                    {comments.map((comment) => (
                        <div key={comment.id} className="flex gap-2 py-1.5">
                            <Avatar user={comment.user} size="sm" />
                            <div className="min-w-0 rounded-2xl bg-gray-100 px-3 py-2">
                                <Link
                                    href={`/u/${comment.user?.username}`}
                                    className="text-xs font-semibold text-gray-900 hover:underline"
                                >
                                    @{comment.user?.username}
                                </Link>
                                <p className="whitespace-pre-wrap break-words text-sm text-gray-800">
                                    {comment.content}
                                </p>
                            </div>
                        </div>
                    ))}

                    {loading && (
                        <p className="py-2 text-sm text-gray-400">Chargement…</p>
                    )}

                    {nextCursor && !loading && (
                        <button
                            type="button"
                            onClick={() => load(nextCursor)}
                            className="py-1 text-sm font-medium text-orange-600 hover:underline"
                        >
                            Charger plus de commentaires
                        </button>
                    )}

                    {!loading && comments.length === 0 && (
                        <p className="py-1 text-sm text-gray-400">
                            Soyez le premier à commenter 🍴
                        </p>
                    )}

                    <form onSubmit={submit} className="mt-2 flex gap-2">
                        <input
                            type="text"
                            value={draft}
                            onChange={(e) => setDraft(e.target.value)}
                            placeholder="Ajouter un commentaire…"
                            className="min-w-0 flex-1 rounded-full border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                            maxLength={2000}
                        />
                        <button
                            type="submit"
                            disabled={sending || !draft.trim()}
                            className="rounded-full bg-orange-600 px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                        >
                            Envoyer
                        </button>
                    </form>
                </div>
            )}
        </div>
    );
}
