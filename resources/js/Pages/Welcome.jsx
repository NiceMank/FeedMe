import ApplicationLogo from '@/Components/ApplicationLogo';
import { Head, Link } from '@inertiajs/react';

export default function Welcome({ canLogin, canRegister }) {
    return (
        <div className="flex min-h-screen flex-col bg-gradient-to-b from-orange-50 to-white">
            <Head title="Bienvenue" />

            <header className="flex items-center justify-between px-6 py-4">
                <div className="flex items-center gap-2">
                    <ApplicationLogo className="h-9 w-auto fill-current text-orange-600" />
                    <span className="text-xl font-bold text-orange-600">FeedMe</span>
                </div>

                {canLogin && (
                    <nav className="flex items-center gap-3">
                        <Link
                            href={route('login')}
                            className="rounded-full px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-orange-100"
                        >
                            Connexion
                        </Link>
                        {canRegister && (
                            <Link
                                href={route('register')}
                                className="rounded-full bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700"
                            >
                                Inscription
                            </Link>
                        )}
                    </nav>
                )}
            </header>

            <main className="flex flex-1 flex-col items-center justify-center px-6 text-center">
                <span className="text-7xl" aria-hidden="true">🍜</span>

                <h1 className="mt-6 max-w-2xl text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl">
                    Partagez ce que vous{' '}
                    <span className="text-orange-600">cuisinez</span>, découvrez
                    ce que le monde <span className="text-orange-600">mange</span>
                </h1>

                <p className="mt-4 max-w-xl text-lg text-gray-600">
                    Publiez vos plats, suivez des gourmands, rejoignez des
                    groupes et échangez vos meilleures recettes en privé.
                </p>

                {canRegister && (
                    <div className="mt-8 flex gap-4">
                        <Link
                            href={route('register')}
                            className="rounded-full bg-orange-600 px-8 py-3 text-base font-semibold text-white shadow-lg shadow-orange-600/30 transition hover:-translate-y-0.5 hover:bg-orange-700"
                        >
                            Rejoindre FeedMe
                        </Link>
                        <Link
                            href={route('login')}
                            className="rounded-full bg-white px-8 py-3 text-base font-semibold text-gray-700 shadow transition hover:-translate-y-0.5"
                        >
                            J'ai déjà un compte
                        </Link>
                    </div>
                )}

                <div className="mt-14 grid max-w-3xl grid-cols-1 gap-6 sm:grid-cols-3">
                    {[
                        { icon: '📸', title: 'Publiez', text: 'Photos, recettes et hashtags pour inspirer la communauté.' },
                        { icon: '🤝', title: 'Connectez', text: 'Amis, groupes thématiques et fil personnalisé.' },
                        { icon: '💬', title: 'Échangez', text: 'Messages privés pour partager vos secrets de cuisine.' },
                    ].map((feature) => (
                        <div key={feature.title} className="rounded-2xl bg-white p-6 shadow-sm">
                            <span className="text-3xl" aria-hidden="true">{feature.icon}</span>
                            <h2 className="mt-2 font-semibold text-gray-900">{feature.title}</h2>
                            <p className="mt-1 text-sm text-gray-500">{feature.text}</p>
                        </div>
                    ))}
                </div>
            </main>

            <footer className="py-6 text-center text-sm text-gray-400">
                FeedMe — le réseau des gourmands 🍰
            </footer>
        </div>
    );
}
