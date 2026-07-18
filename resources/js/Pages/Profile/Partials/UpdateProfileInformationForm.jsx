import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Transition } from '@headlessui/react';
import { Link, useForm, usePage } from '@inertiajs/react';

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
    className = '',
}) {
    const user = usePage().props.auth.user;

    const { data, setData, post, errors, processing, recentlySuccessful } =
        useForm({
            _method: 'patch',
            username: user.username ?? '',
            first_name: user.first_name ?? '',
            last_name: user.last_name ?? '',
            email: user.email ?? '',
            bio: user.bio ?? '',
            location: user.location ?? '',
            website: user.website ?? '',
            birth_date: user.birth_date ? String(user.birth_date).substring(0, 10) : '',
            privacy_level: user.privacy_level ?? 'public',
            avatar: null,
        });

    const submit = (e) => {
        e.preventDefault();

        // POST + _method=patch : nécessaire pour l'upload de fichiers
        // (PHP ne parse pas les corps multipart en PATCH).
        post(route('profile.update'), {
            forceFormData: true,
        });
    };

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    Informations du profil
                </h2>

                <p className="mt-1 text-sm text-gray-600">
                    Mettez à jour votre profil public, votre adresse email et
                    vos préférences de confidentialité.
                </p>
            </header>

            <form onSubmit={submit} className="mt-6 space-y-6">
                <div className="flex items-center gap-6">
                    <div className="shrink-0">
                        {user.avatar_url ? (
                            <img
                                src={user.avatar_url}
                                alt={user.username}
                                className="h-20 w-20 rounded-full object-cover"
                            />
                        ) : (
                            <div className="flex h-20 w-20 items-center justify-center rounded-full bg-gray-200 text-2xl font-semibold text-gray-500">
                                {(user.username ?? '?').charAt(0).toUpperCase()}
                            </div>
                        )}
                    </div>

                    <div className="flex-1">
                        <InputLabel htmlFor="avatar" value="Photo de profil" />

                        <input
                            id="avatar"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            className="mt-1 block w-full text-sm text-gray-500 file:me-4 file:rounded-md file:border-0 file:bg-gray-800 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-gray-700"
                            onChange={(e) =>
                                setData('avatar', e.target.files[0] ?? null)
                            }
                        />

                        <InputError className="mt-2" message={errors.avatar} />
                    </div>
                </div>

                <div>
                    <InputLabel htmlFor="username" value="Nom d'utilisateur" />

                    <TextInput
                        id="username"
                        className="mt-1 block w-full"
                        value={data.username}
                        onChange={(e) => setData('username', e.target.value)}
                        required
                        autoComplete="username"
                    />

                    <InputError className="mt-2" message={errors.username} />
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel htmlFor="first_name" value="Prénom" />

                        <TextInput
                            id="first_name"
                            className="mt-1 block w-full"
                            value={data.first_name}
                            onChange={(e) =>
                                setData('first_name', e.target.value)
                            }
                            required
                            autoComplete="given-name"
                        />

                        <InputError
                            className="mt-2"
                            message={errors.first_name}
                        />
                    </div>

                    <div>
                        <InputLabel htmlFor="last_name" value="Nom" />

                        <TextInput
                            id="last_name"
                            className="mt-1 block w-full"
                            value={data.last_name}
                            onChange={(e) =>
                                setData('last_name', e.target.value)
                            }
                            required
                            autoComplete="family-name"
                        />

                        <InputError
                            className="mt-2"
                            message={errors.last_name}
                        />
                    </div>
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Email" />

                    <TextInput
                        id="email"
                        type="email"
                        className="mt-1 block w-full"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                        autoComplete="email"
                    />

                    <InputError className="mt-2" message={errors.email} />
                </div>

                <div>
                    <InputLabel htmlFor="bio" value="Bio" />

                    <textarea
                        id="bio"
                        rows={3}
                        maxLength={500}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        value={data.bio}
                        onChange={(e) => setData('bio', e.target.value)}
                        placeholder="Parlez-nous de votre cuisine…"
                    />

                    <InputError className="mt-2" message={errors.bio} />
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel htmlFor="location" value="Localisation" />

                        <TextInput
                            id="location"
                            className="mt-1 block w-full"
                            value={data.location}
                            onChange={(e) =>
                                setData('location', e.target.value)
                            }
                            autoComplete="address-level2"
                        />

                        <InputError
                            className="mt-2"
                            message={errors.location}
                        />
                    </div>

                    <div>
                        <InputLabel htmlFor="website" value="Site web" />

                        <TextInput
                            id="website"
                            type="url"
                            className="mt-1 block w-full"
                            value={data.website}
                            onChange={(e) =>
                                setData('website', e.target.value)
                            }
                            placeholder="https://…"
                        />

                        <InputError className="mt-2" message={errors.website} />
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel
                            htmlFor="birth_date"
                            value="Date de naissance"
                        />

                        <TextInput
                            id="birth_date"
                            type="date"
                            className="mt-1 block w-full"
                            value={data.birth_date}
                            onChange={(e) =>
                                setData('birth_date', e.target.value)
                            }
                        />

                        <InputError
                            className="mt-2"
                            message={errors.birth_date}
                        />
                    </div>

                    <div>
                        <InputLabel
                            htmlFor="privacy_level"
                            value="Confidentialité du compte"
                        />

                        <select
                            id="privacy_level"
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            value={data.privacy_level}
                            onChange={(e) =>
                                setData('privacy_level', e.target.value)
                            }
                        >
                            <option value="public">Public</option>
                            <option value="friends">Amis uniquement</option>
                            <option value="private">Privé</option>
                        </select>

                        <InputError
                            className="mt-2"
                            message={errors.privacy_level}
                        />
                    </div>
                </div>

                {mustVerifyEmail && user.email_verified_at === null && (
                    <div>
                        <p className="mt-2 text-sm text-gray-800">
                            Votre adresse email n'est pas vérifiée.
                            <Link
                                href={route('verification.send')}
                                method="post"
                                as="button"
                                className="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Cliquez ici pour renvoyer l'email de
                                vérification.
                            </Link>
                        </p>

                        {status === 'verification-link-sent' && (
                            <div className="mt-2 text-sm font-medium text-green-600">
                                Un nouveau lien de vérification a été envoyé à
                                votre adresse email.
                            </div>
                        )}
                    </div>
                )}

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>
                        Enregistrer
                    </PrimaryButton>

                    <Transition
                        show={recentlySuccessful}
                        enter="transition ease-in-out"
                        enterFrom="opacity-0"
                        leave="transition ease-in-out"
                        leaveTo="opacity-0"
                    >
                        <p className="text-sm text-gray-600">Enregistré.</p>
                    </Transition>
                </div>
            </form>
        </section>
    );
}
