import React, { useId } from 'react';
import { __ } from '../../i18n';

/** DOXamigo ring mark: teal → navy, heavier on the right (brand kit "Icon & Watermark"). */
export function BrandMark({ className = 'h-7 w-auto', title }) {
    const gid = useId().replace(/:/g, '');
    return (
        <svg
            viewBox="0 0 100 46"
            className={className}
            role={title ? 'img' : undefined}
            aria-hidden={title ? undefined : true}
            aria-label={title}
        >
            <defs>
                <linearGradient id={`ring-${gid}`} x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stopColor="#009e83" />
                    <stop offset="0.55" stopColor="#1d6fa3" />
                    <stop offset="1" stopColor="#003da5" />
                </linearGradient>
            </defs>
            <path
                fillRule="evenodd"
                fill={`url(#ring-${gid})`}
                d="M50 1C24.6 1 4 10.4 4 23s20.6 22 46 22 46-9.4 46-22S75.4 1 50 1Zm-5 7C24.6 8 9 14.7 9 23s15.6 15 36 15 37-6.7 37-15S65.4 8 45 8Z"
            />
        </svg>
    );
}

/** Full lockup: ring above the DOX/amigo wordmark. */
export default function BrandLogo({ className = '', compact = false }) {
    if (compact) {
        return (
            <span className={`inline-flex items-center gap-2 ${className}`}>
                <BrandMark className="h-6 w-auto" />
                <Wordmark className="text-[1.35rem]" />
            </span>
        );
    }
    return (
        <span className={`inline-flex flex-col items-center ${className}`}>
            <BrandMark className="h-12 w-auto" />
            <Wordmark className="text-4xl" />
        </span>
    );
}

export function Wordmark({ className = '' }) {
    return (
        <span className={`font-brand leading-none tracking-tight ${className}`} translate="no">
            <span className="font-normal text-brand-ink dark:text-white">{__("DOX")}</span>
            <span className="font-bold text-brand-red">{__("amigo")}</span>
        </span>
    );
}
