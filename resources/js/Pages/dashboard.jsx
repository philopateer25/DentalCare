import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Users, Activity, CreditCard, ShieldCheck, Package, FlaskConical, Calendar, BarChart3, LifeBuoy, ArrowRight } from 'lucide-react';
import AppLayout from '../Layouts/AppLayout';
import Card from '../Components/Card';
import { __ } from '../i18n';

const modules = [
    { name: 'Patients', href: '/patients', icon: Users },
    { name: 'Operations', href: '/operations', icon: Activity },
    { name: 'Calendar', href: '/calendar', icon: Calendar },
    { name: 'Finance', href: '/finance', icon: CreditCard, feature: 'finance' },
    { name: 'Insurance', href: '/insurance', icon: ShieldCheck, feature: 'insurance' },
    { name: 'Inventory', href: '/inventory', icon: Package, feature: 'inventory' },
    { name: 'Labs', href: '/labs', icon: FlaskConical, feature: 'labs' },
    { name: 'Analytics', href: '/analytics', icon: BarChart3 },
    { name: 'Support', href: '/support', icon: LifeBuoy },
];

export default function Dashboard({ auth }) {
    const { props } = usePage();
    const features = props?.features;
    const user = auth?.user ?? props?.auth?.user;
    const visible = modules.filter((m) => !m.feature || !Array.isArray(features) || features.includes(m.feature));

    return (
        <AppLayout title={__('Dashboard')} auth={auth}>
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8">
                <div>
                    <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        {user?.name ? __('Welcome back, :name', { name: user.name }) : __('Dashboard')}
                    </h1>
                    <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">{__('Jump into any module of your clinic.')}</p>
                </div>

                <div className="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 gap-4">
                    {visible.map(({ name, href, icon: Icon }) => (
                        <Link key={href} href={href} className="group focus-visible:outline-2 focus-visible:outline-teal-500 rounded-3xl">
                            <Card hover className="p-5 sm:p-6 h-full flex items-center gap-4">
                                <span className="w-11 h-11 shrink-0 rounded-2xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                                    <Icon className="w-5 h-5" />
                                </span>
                                <span className="flex-1 min-w-0 font-semibold text-slate-900 dark:text-white truncate">{__(name)}</span>
                                <ArrowRight className="w-4 h-4 text-slate-400 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1 transition-transform" />
                            </Card>
                        </Link>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
