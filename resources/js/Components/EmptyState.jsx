export default function EmptyState({ icon = '🍽️', title, subtitle, children }) {
    return (
        <div className="flex flex-col items-center justify-center rounded-lg border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
            <span className="text-5xl" aria-hidden="true">
                {icon}
            </span>
            <h3 className="mt-4 text-lg font-semibold text-gray-900">{title}</h3>
            {subtitle && (
                <p className="mt-1 max-w-sm text-sm text-gray-500">{subtitle}</p>
            )}
            {children && <div className="mt-4">{children}</div>}
        </div>
    );
}
