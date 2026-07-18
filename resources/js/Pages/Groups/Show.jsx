import Avatar from '@/Components/Avatar';
import Modal from '@/Components/Modal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import api from '@/lib/api';
import { timeAgo } from '@/lib/time';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function Show({ group }) {
    const [isMember, setIsMember] = useState(group.is_member);
    const [myRole, setMyRole] = useState(group.my_role);
    const [membersCount, setMembersCount] = useState(group.members_count);
    const [members, setMembers] = useState(null);
    const [busy, setBusy] = useState(false);
    const [editing, setEditing] = useState(false);
    const canManage = myRole === 'owner' || myRole === 'admin';

    useEffect(() => {
        api.get(`/groups/${group.id}/members`).then(({ data }) =>
            setMembers(data.data),
        );
    }, [group.id, membersCount]);

    const join = async () => {
        setBusy(true);
        try {
            const { data } = await api.post(`/groups/${group.id}/join`);
            setIsMember(true);
            setMyRole('member');
            setMembersCount(data.members_count);
        } catch (error) {
            window.alert(
                error.response?.data?.message ?? 'Impossible de rejoindre ce groupe.',
            );
        } finally {
            setBusy(false);
        }
    };

    const leave = async () => {
        if (!window.confirm('Quitter ce groupe ?')) return;
        setBusy(true);
        try {
            const { data } = await api.post(`/groups/${group.id}/leave`);
            setIsMember(false);
            setMyRole(null);
            setMembersCount(data.members_count);
        } catch (error) {
            window.alert(error.response?.data?.message ?? 'Action impossible.');
        } finally {
            setBusy(false);
        }
    };

    const destroyGroup = async () => {
        if (!window.confirm('Supprimer définitivement ce groupe ?')) return;
        await api.delete(`/groups/${group.id}`);
        router.visit(route('groups.index'));
    };

    return (
        <AuthenticatedLayout>
            <Head title={group.name} />

            <div className="mx-auto max-w-2xl px-4 py-6 sm:px-0">
                <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                    <div className="h-40 bg-gradient-to-r from-orange-400 to-rose-400">
                        {group.cover_image_url && (
                            <img
                                src={group.cover_image_url}
                                alt=""
                                className="h-full w-full object-cover"
                            />
                        )}
                    </div>

                    <div className="p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h1 className="text-2xl font-bold text-gray-900">
                                    {group.name}
                                    {group.privacy === 'private' && ' 🔒'}
                                </h1>
                                <p className="mt-1 text-sm text-gray-500">
                                    {membersCount} membre{membersCount > 1 ? 's' : ''} ·
                                    créé par @{group.creator?.username}
                                </p>
                            </div>

                            <div className="flex shrink-0 gap-2">
                                {!isMember && group.privacy === 'public' && (
                                    <button
                                        type="button"
                                        onClick={join}
                                        disabled={busy}
                                        className="rounded-full bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                                    >
                                        Rejoindre
                                    </button>
                                )}
                                {isMember && myRole !== 'owner' && (
                                    <button
                                        type="button"
                                        onClick={leave}
                                        disabled={busy}
                                        className="rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200 disabled:opacity-50"
                                    >
                                        Quitter
                                    </button>
                                )}
                                {canManage && (
                                    <button
                                        type="button"
                                        onClick={() => setEditing(true)}
                                        className="rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200"
                                    >
                                        Modifier
                                    </button>
                                )}
                                {myRole === 'owner' && (
                                    <button
                                        type="button"
                                        onClick={destroyGroup}
                                        className="rounded-full bg-red-50 px-4 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-100"
                                    >
                                        Supprimer
                                    </button>
                                )}
                            </div>
                        </div>

                        {group.description && (
                            <p className="mt-4 whitespace-pre-wrap text-gray-700">
                                {group.description}
                            </p>
                        )}
                    </div>
                </div>

                <section className="mt-6 rounded-lg bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-gray-900">Membres</h2>

                    {!members ? (
                        <p className="mt-3 text-sm text-gray-400">Chargement…</p>
                    ) : members.length === 0 ? (
                        <p className="mt-3 text-sm text-gray-400">Aucun membre.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-gray-100">
                            {members.map((member) => (
                                <li key={member.user.id} className="flex items-center gap-3 py-2.5">
                                    <Link href={`/u/${member.user.username}`}>
                                        <Avatar user={member.user} />
                                    </Link>
                                    <div className="min-w-0 flex-1">
                                        <Link
                                            href={`/u/${member.user.username}`}
                                            className="block truncate font-medium text-gray-900 hover:underline"
                                        >
                                            {member.user.full_name}
                                        </Link>
                                        <p className="text-xs text-gray-500">
                                            @{member.user.username} · membre depuis {timeAgo(member.joined_at)}
                                        </p>
                                    </div>
                                    <MemberBadges
                                        member={member}
                                        canManage={canManage}
                                        group={group}
                                        onChanged={(role) =>
                                            setMembers((prev) =>
                                                prev.map((m) =>
                                                    m.user.id === member.user.id ? { ...m, role } : m,
                                                ),
                                            )
                                        }
                                        onRemoved={() =>
                                            setMembers((prev) =>
                                                prev.filter((m) => m.user.id !== member.user.id),
                                            )
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <EditGroupModal
                show={editing}
                onClose={() => setEditing(false)}
                group={group}
            />
        </AuthenticatedLayout>
    );
}

function MemberBadges({ member, canManage, group, onChanged, onRemoved }) {
    const [busy, setBusy] = useState(false);

    if (member.role === 'owner') {
        return (
            <span className="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">
                Propriétaire
            </span>
        );
    }

    const toggleRole = async () => {
        setBusy(true);
        const role = member.role === 'admin' ? 'member' : 'admin';
        try {
            await api.patch(`/groups/${group.id}/members/${member.user.id}`, { role });
            onChanged(role);
        } finally {
            setBusy(false);
        }
    };

    const remove = async () => {
        if (!window.confirm(`Exclure @${member.user.username} du groupe ?`)) return;
        setBusy(true);
        try {
            await api.delete(`/groups/${group.id}/members/${member.user.id}`);
            onRemoved();
        } catch (error) {
            window.alert(error.response?.data?.message ?? 'Action impossible.');
            setBusy(false);
        }
    };

    return (
        <span className="flex items-center gap-2">
            <span
                className={`rounded-full px-3 py-1 text-xs font-semibold ${
                    member.role === 'admin'
                        ? 'bg-blue-100 text-blue-700'
                        : 'bg-gray-100 text-gray-600'
                }`}
            >
                {member.role === 'admin' ? 'Admin' : 'Membre'}
            </span>
            {canManage && (
                <>
                    <button
                        type="button"
                        onClick={toggleRole}
                        disabled={busy}
                        className="text-xs font-medium text-gray-500 hover:text-orange-600 disabled:opacity-50"
                    >
                        {member.role === 'admin' ? 'Rétrograder' : 'Promouvoir'}
                    </button>
                    <button
                        type="button"
                        onClick={remove}
                        disabled={busy}
                        className="text-xs font-medium text-gray-500 hover:text-red-600 disabled:opacity-50"
                    >
                        Exclure
                    </button>
                </>
            )}
        </span>
    );
}

function EditGroupModal({ show, onClose, group }) {
    const [form, setForm] = useState({
        name: group.name,
        description: group.description ?? '',
        privacy: group.privacy,
        cover_image: null,
    });
    const [sending, setSending] = useState(false);
    const [errors, setErrors] = useState({});

    useEffect(() => {
        if (show) {
            setForm({
                name: group.name,
                description: group.description ?? '',
                privacy: group.privacy,
                cover_image: null,
            });
            setErrors({});
        }
    }, [show, group]);

    const submit = async (e) => {
        e.preventDefault();
        if (sending) return;
        setSending(true);
        setErrors({});

        const data = new FormData();
        data.append('_method', 'patch');
        data.append('name', form.name);
        data.append('description', form.description);
        data.append('privacy', form.privacy);
        if (form.cover_image) data.append('cover_image', form.cover_image);

        try {
            await api.post(`/groups/${group.id}`, data, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            router.reload({ only: ['group'] });
            onClose();
        } catch (error) {
            setErrors(error.response?.data?.errors ?? {});
        } finally {
            setSending(false);
        }
    };

    return (
        <Modal show={show} onClose={onClose} maxWidth="lg">
            <form onSubmit={submit} className="p-6">
                <h3 className="text-lg font-semibold text-gray-900">
                    Modifier le groupe
                </h3>

                <div className="mt-4 space-y-4">
                    <input
                        type="text"
                        value={form.name}
                        onChange={(e) => setForm({ ...form, name: e.target.value })}
                        className="block w-full rounded-md border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                        maxLength={255}
                        required
                        placeholder="Nom du groupe"
                    />
                    {errors.name && <p className="text-sm text-red-600">{errors.name[0]}</p>}

                    <textarea
                        value={form.description}
                        onChange={(e) => setForm({ ...form, description: e.target.value })}
                        rows={3}
                        maxLength={2000}
                        className="block w-full rounded-md border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                        placeholder="Description"
                    />

                    <div className="flex gap-4">
                        <select
                            value={form.privacy}
                            onChange={(e) => setForm({ ...form, privacy: e.target.value })}
                            className="block flex-1 rounded-md border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                        >
                            <option value="public">🌍 Public</option>
                            <option value="private">🔒 Privé</option>
                        </select>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) => setForm({ ...form, cover_image: e.target.files[0] ?? null })}
                            className="block flex-1 text-sm text-gray-500 file:me-3 file:rounded-md file:border-0 file:bg-orange-600 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white"
                        />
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
                        disabled={sending}
                        className="rounded-full bg-orange-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                    >
                        {sending ? 'Enregistrement…' : 'Enregistrer'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
