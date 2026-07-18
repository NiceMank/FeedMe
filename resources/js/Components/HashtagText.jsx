import { Link } from '@inertiajs/react';

/**
 * Rend un texte en transformant les #hashtags en liens vers leur page.
 */
export default function HashtagText({ text, className = '' }) {
    if (!text) return null;

    const parts = text.split(/(#[\p{L}\p{N}_]+)/gu);

    return (
        <p className={`whitespace-pre-wrap break-words ${className}`}>
            {parts.map((part, index) =>
                part.startsWith('#') ? (
                    <Link
                        key={index}
                        href={`/hashtags/${encodeURIComponent(part.slice(1).toLowerCase())}`}
                        className="font-medium text-orange-600 hover:underline"
                    >
                        {part}
                    </Link>
                ) : (
                    <span key={index}>{part}</span>
                ),
            )}
        </p>
    );
}
