import Avatar from '@/Components/Avatar';
import api from '@/lib/api';
import { usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function PostComposer({ onCreated }) {
    const me = usePage().props.auth.user;
    const fileInput = useRef(null);

    const [content, setContent] = useState('');
    const [privacy, setPrivacy] = useState('public');
    const [files, setFiles] = useState([]);
    const [previews, setPreviews] = useState([]);
    const [sending, setSending] = useState(false);
    const [errors, setErrors] = useState({});

    const pickFiles = (event) => {
        const selected = Array.from(event.target.files ?? []).slice(0, 5);
        setFiles(selected);
        setPreviews(selected.map((file) => URL.createObjectURL(file)));
    };

    const removeFile = (index) => {
        setFiles((prev) => prev.filter((_, i) => i !== index));
        setPreviews((prev) => {
            URL.revokeObjectURL(prev[index]);
            return prev.filter((_, i) => i !== index);
        });
    };

    const submit = async (e) => {
        e.preventDefault();
        if (sending || (!content.trim() && files.length === 0)) return;

        setSending(true);
        setErrors({});

        const formData = new FormData();
        formData.append('content', content);
        formData.append('privacy', privacy);
        files.forEach((file) => formData.append('images[]', file));

        try {
            const { data } = await api.post('/posts', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setContent('');
            setFiles([]);
            setPreviews((prev) => {
                prev.forEach(URL.revokeObjectURL);
                return [];
            });
            if (fileInput.current) fileInput.current.value = '';
            onCreated?.(data.data);
        } catch (error) {
            setErrors(error.response?.data?.errors ?? {});
        } finally {
            setSending(false);
        }
    };

    return (
        <section className="rounded-lg bg-white p-4 shadow-sm">
            <form onSubmit={submit}>
                <div className="flex gap-3">
                    <Avatar user={me} />
                    <textarea
                        value={content}
                        onChange={(e) => setContent(e.target.value)}
                        placeholder="Qu'avez-vous cuisiné aujourd'hui, ou mangé de bon ? #hashtag"
                        rows={3}
                        maxLength={5000}
                        className="min-w-0 flex-1 resize-none rounded-lg border-gray-300 text-[15px] focus:border-orange-500 focus:ring-orange-500"
                    />
                </div>

                {errors.content && (
                    <p className="mt-1 text-sm text-red-600">
                        {errors.content[0]}
                    </p>
                )}

                {previews.length > 0 && (
                    <div className="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5">
                        {previews.map((src, index) => (
                            <div key={src} className="relative">
                                <img
                                    src={src}
                                    alt={`Aperçu ${index + 1}`}
                                    className="aspect-square w-full rounded-md object-cover"
                                />
                                <button
                                    type="button"
                                    onClick={() => removeFile(index)}
                                    className="absolute -right-1.5 -top-1.5 rounded-full bg-gray-900 px-1.5 text-xs font-bold text-white"
                                    aria-label="Retirer cette image"
                                >
                                    ×
                                </button>
                            </div>
                        ))}
                    </div>
                )}

                <div className="mt-3 flex items-center gap-2 border-t border-gray-100 pt-3">
                    <input
                        ref={fileInput}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        className="hidden"
                        onChange={pickFiles}
                    />
                    <button
                        type="button"
                        onClick={() => fileInput.current?.click()}
                        className="flex items-center gap-1.5 rounded-full px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100"
                    >
                        📷 Photo{files.length > 1 ? 's' : ''}{' '}
                        {files.length > 0 && `(${files.length}/5)`}
                    </button>

                    <select
                        value={privacy}
                        onChange={(e) => setPrivacy(e.target.value)}
                        className="rounded-full border-gray-300 py-1.5 text-sm focus:border-orange-500 focus:ring-orange-500"
                        aria-label="Confidentialité"
                    >
                        <option value="public">🌍 Public</option>
                        <option value="friends">👥 Amis</option>
                        <option value="private">🔒 Privé</option>
                    </select>

                    <span className="flex-1" />

                    <button
                        type="submit"
                        disabled={sending || (!content.trim() && files.length === 0)}
                        className="rounded-full bg-orange-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-700 disabled:opacity-50"
                    >
                        {sending ? 'Publication…' : 'Publier'}
                    </button>
                </div>
            </form>
        </section>
    );
}
