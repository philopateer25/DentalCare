import React, { useState, useEffect } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    Users,
    Activity,
    CreditCard,
    ShieldCheck,
    Package,
    FlaskConical,
    Calendar,
    BarChart3,
    LifeBuoy,
    Home,
    Lock,
    PanelLeftClose,
    PanelLeftOpen,
    Sun,
    Moon,
    ExternalLink,
    LogOut,
    X,
} from 'lucide-react';
import { BrandMark, Wordmark } from './Marketing/BrandLogo';
import { useTheme } from '../Contexts/ThemeContext';
import { __ } from '../i18n';
import { logout } from '../utils/logout';

const DESKTOP_QUERY = '(min-width: 1024px)';

function useIsDesktop() {
    const [isDesktop, setIsDesktop] = useState(() =>
        typeof window !== 'undefined' && window.matchMedia ? window.matchMedia(DESKTOP_QUERY).matches : true
    );

    useEffect(() => {
        if (!window.matchMedia) return undefined;
        const mql = window.matchMedia(DESKTOP_QUERY);
        const onChange = (e) => setIsDesktop(e.matches);
        mql.addEventListener('change', onChange);
        return () => mql.removeEventListener('change', onChange);
    }, []);

    return isDesktop;
}

const navigationItems = [
    { name: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
    { name: 'Patients', href: '/patients', icon: Users },
    { name: 'Operations', href: '/operations', icon: Activity },
    { name: 'Finance', href: '/finance', icon: CreditCard, feature: 'finance' },
    { name: 'Insurance', href: '/insurance', icon: ShieldCheck, feature: 'insurance' },
    { name: 'Inventory', href: '/inventory', icon: Package, feature: 'inventory' },
    { name: 'Labs', href: '/labs', icon: FlaskConical, feature: 'labs' },
    { name: 'Calendar', href: '/calendar', icon: Calendar },
    { name: 'Analytics', href: '/analytics', icon: BarChart3 },
    { name: 'Support', href: '/support', icon: LifeBuoy },
    { name: 'Home Portal', href: '/', icon: Home, exact: true },
];

const itemBase =
    'group relative flex items-center gap-3.5 rounded-xl text-sm font-medium transition-colors duration-150 border-2';
const itemIdle =
    'border-transparent text-neutral-600 hover:text-black hover:bg-neutral-100/80 dark:text-slate-400 dark:hover:text-white dark:hover:bg-slate-900/70';
const itemActive =
    'bg-white text-black border-black dark:bg-slate-900 dark:text-white dark:border-white font-semibold';

function Tooltip({ show, children }) {
    if (!show) return null;
    return (
        <span className="pointer-events-none absolute start-full ms-3 px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-neutral-900 text-white dark:bg-white dark:text-black shadow-lg opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity z-50 whitespace-nowrap">
            {children}
        </span>
    );
}

export default function Sidebar({ isMobileOpen = false, onMobileClose = () => {} }) {
    const { url, props } = usePage();
    const features = props?.features;
    const { theme, toggleTheme } = useTheme();
    const isDesktop = useIsDesktop();

    const [isCollapsed, setIsCollapsed] = useState(() => {
        try {
            return localStorage.getItem('sidebar_collapsed') === 'true';
        } catch {
            return false;
        }
    });

    useEffect(() => {
        try {
            localStorage.setItem('sidebar_collapsed', String(isCollapsed));
        } catch {
            /* storage unavailable */
        }
    }, [isCollapsed]);

    // Close the mobile drawer with Escape and lock page scroll while it is open.
    useEffect(() => {
        if (!isMobileOpen || isDesktop) return undefined;
        const onKey = (e) => e.key === 'Escape' && onMobileClose();
        const prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKey);
        return () => {
            document.body.style.overflow = prevOverflow;
            window.removeEventListener('keydown', onKey);
        };
    }, [isMobileOpen, isDesktop, onMobileClose]);

    // The icon-only mode only applies on desktop; the mobile drawer is always full width.
    const collapsed = isDesktop && isCollapsed;
    const pad = collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2.5';

    const isActive = (item) => {
        const path = url.split('?')[0];
        return item.exact ? path === item.href : path === item.href || path.startsWith(`${item.href}/`);
    };

    const visibleItems = navigationItems.filter(
        (item) => !item.feature || !Array.isArray(features) || features.includes(item.feature)
    );

    return (
        <>
            {/* Mobile backdrop */}
            <div
                aria-hidden="true"
                onClick={onMobileClose}
                className={`fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden transition-opacity duration-300 ${
                    isMobileOpen ? 'opacity-100' : 'opacity-0 pointer-events-none'
                }`}
            />

            <aside
                aria-label={__('Main navigation')}
                className={`
                    fixed lg:sticky top-0 start-0 z-50 h-dvh shrink-0
                    bg-white dark:bg-slate-950
                    border-e border-neutral-200 dark:border-slate-800
                    flex flex-col
                    transition-[width,transform] duration-300 ease-in-out select-none
                    shadow-xl lg:shadow-none
                    ${isMobileOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full'} lg:translate-x-0 lg:rtl:translate-x-0
                    ${collapsed ? 'w-20' : 'w-72 max-w-[85vw] lg:w-64'}
                `}
            >
                {/* Brand + collapse / close */}
                <div
                    className={`h-16 sm:h-20 shrink-0 flex items-center border-b border-neutral-100 dark:border-slate-800/80 ${
                        collapsed ? 'justify-center px-2' : 'justify-between px-4'
                    }`}
                >
                    {!collapsed && (
                        <Link
                            href="/"
                            className="flex items-center gap-3 min-w-0 text-neutral-900 dark:text-white"
                        >
                            <BrandMark className="w-9 h-auto shrink-0" title="DOXamigo" />
                            <Wordmark className="text-lg whitespace-nowrap truncate" />
                        </Link>
                    )}

                    {isDesktop ? (
                        <button
                            type="button"
                            onClick={() => setIsCollapsed((c) => !c)}
                            aria-label={isCollapsed ? __('Expand sidebar') : __('Make minimal (icons only)')}
                            aria-expanded={!isCollapsed}
                            title={isCollapsed ? __('Expand sidebar') : __('Make minimal (icons only)')}
                            className="p-2 rounded-lg text-neutral-500 hover:text-black dark:text-slate-400 dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-slate-800/70 transition-colors focus-visible:outline-2 focus-visible:outline-teal-500"
                        >
                            {isCollapsed ? (
                                <PanelLeftOpen className="w-5 h-5 rtl:-scale-x-100" />
                            ) : (
                                <PanelLeftClose className="w-5 h-5 rtl:-scale-x-100" />
                            )}
                        </button>
                    ) : (
                        <button
                            type="button"
                            onClick={onMobileClose}
                            aria-label={__('Close sidebar menu')}
                            className="p-2 rounded-lg text-neutral-500 hover:text-black dark:text-slate-400 dark:hover:text-white hover:bg-neutral-100 dark:hover:bg-slate-800/70 transition-colors"
                        >
                            <X className="w-5 h-5" />
                        </button>
                    )}
                </div>

                {/* Navigation */}
                <nav className={`flex-1 min-h-0 p-3 space-y-1.5 ${collapsed ? 'overflow-visible' : 'overflow-y-auto'}`}>
                    {visibleItems.map((item) => {
                        const active = isActive(item);
                        const Icon = item.icon;
                        return (
                            <Link
                                key={item.name}
                                href={item.href}
                                onClick={onMobileClose}
                                aria-current={active ? 'page' : undefined}
                                aria-label={collapsed ? __(item.name) : undefined}
                                className={`${itemBase} ${pad} ${active ? itemActive : itemIdle}`}
                            >
                                <Icon
                                    className={`w-5 h-5 shrink-0 ${
                                        active
                                            ? 'text-black dark:text-white'
                                            : 'text-neutral-500 group-hover:text-black dark:text-slate-400 dark:group-hover:text-white'
                                    }`}
                                />
                                {!collapsed && <span className="truncate">{__(item.name)}</span>}
                                <Tooltip show={collapsed}>{__(item.name)}</Tooltip>
                            </Link>
                        );
                    })}
                </nav>

                {/* Footer actions */}
                <div className="shrink-0 p-3 border-t border-neutral-100 dark:border-slate-800/80 space-y-1.5">
                    <a href="/admin" className={`${itemBase} ${pad} ${itemIdle}`} aria-label={collapsed ? __('Filament Admin') : undefined}>
                        <Lock className="w-5 h-5 shrink-0" />
                        {!collapsed && (
                            <span className="flex items-center gap-1.5 truncate">
                                {__('Filament Admin')}
                                <ExternalLink className="w-3.5 h-3.5 text-neutral-400" />
                            </span>
                        )}
                        <Tooltip show={collapsed}>{__('Filament Admin')}</Tooltip>
                    </a>

                    <button
                        type="button"
                        onClick={toggleTheme}
                        className={`w-full ${itemBase} ${pad} ${itemIdle}`}
                        aria-label={theme === 'dark' ? __('Switch to Light Mode') : __('Switch to Dark Mode')}
                    >
                        {theme === 'dark' ? (
                            <Sun className="w-5 h-5 shrink-0 text-amber-400" />
                        ) : (
                            <Moon className="w-5 h-5 shrink-0" />
                        )}
                        {!collapsed && <span className="truncate">{theme === 'dark' ? __('Light Mode') : __('Dark Mode')}</span>}
                        <Tooltip show={collapsed}>{theme === 'dark' ? __('Light Mode') : __('Dark Mode')}</Tooltip>
                    </button>

                    <button
                        type="button"
                        onClick={logout}
                        className={`w-full ${itemBase} ${pad} border-transparent text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10`}
                        aria-label={__('Log out')}
                    >
                        <LogOut className="w-5 h-5 shrink-0 rtl:-scale-x-100" />
                        {!collapsed && <span className="truncate">{__('Log out')}</span>}
                        <Tooltip show={collapsed}>{__('Log out')}</Tooltip>
                    </button>
                </div>
            </aside>
        </>
    );
}
