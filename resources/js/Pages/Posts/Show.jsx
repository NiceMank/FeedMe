import PostCard from '@/Components/PostCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Show({ post }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Publication de {post.user?.full_name}
                </h2>
            }
        >
            <Head title={`Publication de @${post.user?.username}`} />

            <div className="mx-auto max-w-2xl px-4 py-6 sm:px-0">
                <PostCard post={post} expandComments />
            </div>
        </AuthenticatedLayout>
    );
}
