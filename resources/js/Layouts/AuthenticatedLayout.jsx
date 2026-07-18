import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const NAV_ITEMS = [
    { name: 'Fil', href: '/feed', route: 'feed', icon: '🏠' },
    { name: 'Découvrir', href: '/explore', route: 'explore', icon: '🧭' },
    { name: 'Groupes', href: '/groups', route: 'groups.index', icon: '👥' },
    { name: 'Messages', href: '/messages', route: 'messages.index', icon: '💬' },
    { name: 'Notifications', href: '/notifications', route: 'notifications.index', icon: '🔔' },
];

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const unreadCount = usePage().props.unread_notifications_count ?? 0;

    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    // Badge de notifications en temps réel : nouvelle notification → rechargement
    // du compteur partagé via le canal privé de l'utilisateur.
    useEffect(() => {
        if (!window.Echo || !user?.id) return undefined;

        const channelName = `user.${user.id}`;
        const channel = window.Echo.private(channelName);

        channel.listen('.NotificationCreated', () => {
            router.reload({ only: ['unread_notifications_count'] });
        });

        return () => {
            window.Echo.leave(channelName);
        };
    }, [user?.id]);

    const isActive = (item) =>
        route().current(item.route) || route().current(item.route + '.*') ||
        (item.route === 'messages.index' && route().current('messages.show')) ||
        (item.route === 'groups.index' && route().current('groups.show'));

    return (
        <div className="min-h-screen bg-orange-50/40 pb-16 sm:pb-0">
            <nav className="border-b border-orange-100 bg-white">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between">
                        <div className="flex">
                            <div className="flex shrink-0 items-center">
                                <Link href="/" className="flex items-center gap-2">
                                    <ApplicationLogo className="block h-9 w-auto fill-current text-orange-600" />
                                    <span className="text-lg font-bold text-orange-600">FeedMe</span>
                                </Link>
                            </div>

                            <div className="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex">
                                {NAV_ITEMS.map((item) => (
                                    <NavLink
                                        key={item.route}
                                        href={item.href}
                                        active={isActive(item)}
                                    >
                                        <span className="relative inline-flex items-center gap-1.5">
                                            <span aria-hidden="true">{item.icon}</span>
                                            {item.name}
                                            {item.route === 'notifications.index' && unreadCount > 0 && (
                                                <span className="absolute -right-5 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                                                    {unreadCount > 99 ? '99+' : unreadCount}
                                                </span>
                                            )}
                                        </span>
                                    </NavLink>
                                ))}
                            </div>
                        </div>

                        <div className="hidden sm:ms-6 sm:flex sm:items-center">
                            <div className="relative ms-3">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <span className="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                className="inline-flex items-center gap-2 rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {user.avatar_url ? (
                                                    <img
                                                        src={user.avatar_url}
                                                        alt={user.username}
                                                        className="h-6 w-6 rounded-full object-cover"
                                                    />
                                                ) : null}
                                                {user.username}

                                                <svg
                                                    className="-me-0.5 ms-1 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414L5.293 7.293z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </Dropdown.Trigger>

                                    <Dropdown.Content>
                                        <Dropdown.Link href={`/u/${user.username}`}>
                                            Mon profil
                                        </Dropdown.Link>
                                        <Dropdown.Link href={route('profile.edit')}>
                                            Paramètres
                                        </Dropdown.Link>
                                        <Dropdown.Link
                                            href={route('logout')}
                                            method="post"
                                            as="button"
                                        >
                                            Déconnexion
                                        </Dropdown.Link>
                                    </Dropdown.Content>
                                </Dropdown>
                            </div>
                        </div>

                        <div className="-me-2 flex items-center sm:hidden">
                            <button
                                onClick={() =>
                                    setShowingNavigationDropdown(
                                        (previousState) => !previousState,
                                    )
                                }
                                className="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:outline-none"
                                aria-label="Menu"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        className={
                                            !showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        className={
                                            showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    className={
                        (showingNavigationDropdown ? 'block' : 'hidden') +
                        ' sm:hidden'
                    }
                >
                    <div className="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink href={`/u/${user.username}`}>
                            Mon profil
                        </ResponsiveNavLink>
                    </div>

                    <div className="border-t border-gray-200 pb-1 pt-4">
                        <div className="px-4">
                            <div className="text-base font-medium text-gray-800">
                                {user.full_name}
                            </div>
                            <div className="text-sm font-medium text-gray-500">
                                {user.email}
                            </div>
                        </div>

                        <div className="mt-3 space-y-1">
                            <ResponsiveNavLink href={route('profile.edit')}>
                                Paramètres
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                method="post"
                                href={route('logout')}
                                as="button"
                            >
                                Déconnexion
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow">
                    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main>{children}</main>

            {/* Navigation mobile (barre inférieure) */}
            <nav className="fixed inset-x-0 bottom-0 z-40 flex justify-around border-t border-gray-200 bg-white py-1 sm:hidden">
                {NAV_ITEMS.map((item) => (
                    <Link
                        key={item.route}
                        href={item.href}
                        className={`relative flex flex-col items-center gap-0.5 px-3 py-2 text-[11px] ${
                            isActive(item)
                                ? 'font-semibold text-orange-600'
                                : 'text-gray-500'
                        }`}
                    >
                        <span className="text-lg" aria-hidden="true">
                            {item.icon}
                        </span>
                        {item.name}
                        {item.route === 'notifications.index' && unreadCount > 0 && (
                            <span className="absolute right-1 top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                                {unreadCount > 99 ? '99+' : unreadCount}
                            </span>
                        )}
                    </Link>
                ))}
            </nav>
        </div>
    );
}
