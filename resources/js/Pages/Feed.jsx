import EmptyState from '@/Components/EmptyState';
import PostCard from '@/Components/PostCard';
import PostComposer from '@/Components/PostComposer';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useCursorPagination } from '@/lib/useCursorPagination';
import { Head } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

export default function Feed({ posts }) {
    const { items, setItems, nextCursor, loading, loadMore } =
        useCursorPagination('/posts', {}, posts);

    // Chargement automatique à l'approche du bas de page.
    const sentinel = useRef(null);

    useEffect(() => {
        const element = sentinel.current;
        if (!element) return;

        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting) loadMore();
        });
        observer.observe(element);

        return () => observer.disconnect();
    }, [loadMore]);

    const prepend = (post) => setItems((prev) => [post, ...prev]);
    const remove = (postId) =>
        setItems((prev) => prev.filter((post) => post.id !== postId));

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Fil d'actualité
                </h2>
            }
        >
            <Head title="Fil d'actualité" />

            <div className="mx-auto max-w-2xl space-y-4 px-4 py-6 sm:px-0">
                <PostComposer onCreated={prepend} />

                {items.length === 0 && !loading && (
                    <EmptyState
                        title="Votre fil est vide"
                        subtitle="Publiez votre premier message ou découvrez d'autres membres pour garnir votre fil !"
                    />
                )}

                {items.map((post) => (
                    <PostCard key={post.id} post={post} onDeleted={remove} />
                ))}

                {loading && (
                    <p className="py-4 text-center text-sm text-gray-400">
                        Chargement…
                    </p>
                )}

                <div ref={sentinel} className="h-1" />

                {!nextCursor && items.length > 0 && (
                    <p className="py-6 text-center text-sm text-gray-400">
                        — Vous êtes à jour ✨ —
                    </p>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
