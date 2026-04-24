import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 48 48"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <rect
                x="7"
                y="7"
                width="34"
                height="34"
                rx="10"
                fill="none"
                stroke="currentColor"
                strokeWidth="3"
            />
            <path
                d="M16 31.5L23.5 15L32 31.5M19 26.5H29"
                fill="none"
                stroke="currentColor"
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="3.2"
            />
            <path
                d="M8 18H40M18 8V40"
                fill="none"
                stroke="currentColor"
                strokeDasharray="2 5"
                strokeLinecap="round"
                strokeWidth="1.6"
                opacity="0.55"
            />
        </svg>
    );
}
