import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-gradient-to-b from-orange-50 to-white px-4 pt-6 sm:justify-center sm:pt-0">
            <div>
                <Link href="/" className="flex items-center gap-2">
                    <ApplicationLogo className="h-12 w-12 fill-current text-orange-600" />
                    <span className="text-2xl font-bold text-orange-600">FeedMe</span>
                </Link>
            </div>

            <div className="mt-6 w-full overflow-hidden bg-white px-6 py-6 shadow-md sm:max-w-md sm:rounded-2xl">
                {children}
            </div>

            <p className="mt-6 text-center text-xs text-gray-400">
                FeedMe — le réseau social pour tous
            </p>
        </div>
    );
}
