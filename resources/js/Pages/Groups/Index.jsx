import EmptyState from '@/Components/EmptyState';
import Modal from '@/Components/Modal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ groups, filters }) {
    const [creating, setCreating] = useState(false);

    const items = groups.data ?? [];

    const switchFilter = (filter) =>
        router.get(
            route('groups.index'),
            filter ? { filter } : {},
            { preserveState: true, preserveScroll: true },
        );

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Groupes
                    </h2>
                    <button
                        type="button"
                        onClick={() => setCreating(true)}
                        className="rounded-full bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700"
                    >
                        + Créer un groupe
                    </button>
                </div>
            }
        >
            <Head title="Groupes" />

            <div className="mx-auto max-w-2xl space-y-4 px-4 py-6 sm:px-0">
                <div className="flex gap-2">
                    {[
                        { key: '', label: 'Découvrir' },
                        { key: 'mine', label: 'Mes groupes' },
                    ].map((tab) => (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => switchFilter(tab.key)}
                            className={`rounded-full px-4 py-1.5 text-sm font-medium transition ${
                                (filters.filter ?? '') === tab.key
                                    ? 'bg-orange-600 text-white'
                                    : 'bg-white text-gray-600 shadow-sm hover:bg-orange-50'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>

                {items.length === 0 ? (
                    <EmptyState
                        icon="👥"
                        title={
                            filters.filter === 'mine'
                                ? "Vous n'êtes membre d'aucun groupe"
                                : 'Aucun groupe pour le moment'
                        }
                        subtitle="Créez le premier groupe de la communauté !"
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {items.map((group) => (
                            <GroupCard key={group.id} group={group} />
                        ))}
                    </div>
                )}
            </div>

            <CreateGroupModal
                show={creating}
                onClose={() => setCreating(false)}
            />
        </AuthenticatedLayout>
    );
}

function GroupCard({ group }) {
    return (
        <Link
            href={`/groups/${group.id}`}
            className="overflow-hidden rounded-lg bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow"
        >
            <div className="h-24 bg-gradient-to-r from-orange-400 to-rose-400">
                {group.cover_image_url && (
                    <img
                        src={group.cover_image_url}
                        alt=""
                        className="h-full w-full object-cover"
                    />
                )}
            </div>
            <div className="p-4">
                <p className="font-semibold text-gray-900">
                    {group.name}
                    {group.privacy === 'private' && ' 🔒'}
                </p>
                <p className="mt-0.5 line-clamp-2 text-sm text-gray-500">
                    {group.description}
                </p>
                <p className="mt-2 text-xs text-gray-400">
                    {group.members_count} membre
                    {group.members_count > 1 ? 's' : ''}
                    {group.is_member && ` · Vous êtes ${group.my_role === 'owner' ? 'propriétaire' : group.my_role === 'admin' ? 'admin' : 'membre'}`}
                </p>
            </div>
        </Link>
    );
}

function CreateGroupModal({ show, onClose }) {
    const [form, setForm] = useState({
        name: '',
        description: '',
        privacy: 'public',
        cover_image: null,
    });
    const [sending, setSending] = useState(false);
    const [errors, setErrors] = useState({});

    const submit = async (e) => {
        e.preventDefault();
        if (sending) return;
        setSending(true);
        setErrors({});

        const data = new FormData();
        data.append('name', form.name);
        data.append('description', form.description);
        data.append('privacy', form.privacy);
        if (form.cover_image) data.append('cover_image', form.cover_image);

        try {
            const { data: response } = await api.post('/groups', data, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            router.visit(`/groups/${response.data.id}`);
        } catch (error) {
            setErrors(error.response?.data?.errors ?? {});
            setSending(false);
        }
    };

    return (
        <Modal show={show} onClose={onClose} maxWidth="lg">
            <form onSubmit={submit} className="p-6">
                <h3 className="text-lg font-semibold text-gray-900">
                    Créer un groupe
                </h3>

                <div className="mt-4 space-y-4">
                    <div>
                        <label className="text-sm font-medium text-gray-700" htmlFor="group-name">
                            Nom du groupe
                        </label>
                        <input
                            id="group-name"
                            type="text"
                            value={form.name}
                            onChange={(e) => setForm({ ...form, name: e.target.value })}
                            className="mt-1 block w-full rounded-md border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                            maxLength={255}
                            required
                        />
                        {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name[0]}</p>}
                    </div>

                    <div>
                        <label className="text-sm font-medium text-gray-700" htmlFor="group-description">
                            Description
                        </label>
                        <textarea
                            id="group-description"
                            value={form.description}
                            onChange={(e) => setForm({ ...form, description: e.target.value })}
                            rows={3}
                            maxLength={2000}
                            className="mt-1 block w-full rounded-md border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                        />
                        {errors.description && <p className="mt-1 text-sm text-red-600">{errors.description[0]}</p>}
                    </div>

                    <div className="flex gap-4">
                        <div className="flex-1">
                            <label className="text-sm font-medium text-gray-700" htmlFor="group-privacy">
                                Confidentialité
                            </label>
                            <select
                                id="group-privacy"
                                value={form.privacy}
                                onChange={(e) => setForm({ ...form, privacy: e.target.value })}
                                className="mt-1 block w-full rounded-md border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                            >
                                <option value="public">🌍 Public</option>
                                <option value="private">🔒 Privé</option>
                            </select>
                        </div>

                        <div className="flex-1">
                            <label className="text-sm font-medium text-gray-700" htmlFor="group-cover">
                                Image de couverture
                            </label>
                            <input
                                id="group-cover"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(e) => setForm({ ...form, cover_image: e.target.files[0] ?? null })}
                                className="mt-1 block w-full text-sm text-gray-500 file:me-3 file:rounded-md file:border-0 file:bg-orange-600 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white"
                            />
                            {errors.cover_image && <p className="mt-1 text-sm text-red-600">{errors.cover_image[0]}</p>}
                        </div>
                    </div>
                </div>

                <div className="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-full px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100"
                    >
                        Annuler
                    </button>
                    <button
                        type="submit"
                        disabled={sending || !form.name.trim()}
                        className="rounded-full bg-orange-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                    >
                        {sending ? 'Création…' : 'Créer'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
