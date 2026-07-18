export default function ApplicationLogo(props) {
    return (
        <svg
            {...props}
            viewBox="0 0 64 64"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            {/* Bulle de discussion FeedMe */}
            <path
                d="M32 6C17.64 6 6 16.05 6 29c0 7.4 3.9 14 9.9 18.3-.6 3.5-2.5 7.1-5.1 9.8-.5.5-.1 1.4.6 1.3 5.5-.6 10.4-2.6 13.9-5 2.2.5 4.5.7 6.7.7 14.36 0 26-10.05 26-23S46.36 6 32 6Z"
                fill="currentColor"
            />
            <text
                x="32"
                y="38"
                textAnchor="middle"
                fontFamily="system-ui, sans-serif"
                fontSize="26"
                fontWeight="800"
                fill="#fff"
            >
                F
            </text>
        </svg>
    );
}
