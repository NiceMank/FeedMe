import EmptyState from '@/Components/EmptyState';
import PostCard from '@/Components/PostCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useCursorPagination } from '@/lib/useCursorPagination';
import { Head } from '@inertiajs/react';

export default function Hashtag({ tagName, usageCount, posts }) {
    const { items, setItems, nextCursor, loading, loadMore } =
        useCursorPagination('/posts', { hashtag: tagName }, posts);

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    #{tagName}{' '}
                    <span className="text-sm font-normal text-gray-500">
                        {usageCount} publication{usageCount > 1 ? 's' : ''}
                    </span>
                </h2>
            }
        >
            <Head title={`#${tagName}`} />

            <div className="mx-auto max-w-2xl space-y-4 px-4 py-6 sm:px-0">
                {items.length === 0 && !loading && (
                    <EmptyState
                        icon="#️⃣"
                        title="Aucune publication visible"
                        subtitle={`Aucun post public avec #${tagName} pour le moment.`}
                    />
                )}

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
            </div>
        </AuthenticatedLayout>
    );
}
