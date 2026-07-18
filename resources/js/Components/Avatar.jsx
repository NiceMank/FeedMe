const SIZES = {
    xs: 'h-6 w-6 text-[10px]',
    sm: 'h-8 w-8 text-xs',
    md: 'h-10 w-10 text-sm',
    lg: 'h-14 w-14 text-lg',
    xl: 'h-24 w-24 text-3xl',
};

export default function Avatar({ user, size = 'md', className = '' }) {
    const classes = `${SIZES[size]} ${className}`;

    if (user?.avatar_url) {
        return (
            <img
                src={user.avatar_url}
                alt={user.username}
                className={`${classes} shrink-0 rounded-full object-cover`}
            />
        );
    }

    return (
        <div
            className={`${classes} flex shrink-0 items-center justify-center rounded-full bg-orange-100 font-semibold text-orange-600`}
        >
            {(user?.username ?? '?').charAt(0).toUpperCase()}
        </div>
    );
}
