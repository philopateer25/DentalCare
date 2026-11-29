import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import Navbar from '../Components/Navbar';
import WelcomeNavbar from '../Components/WelcomeNavbar';
import Sidebar from '../Components/Sidebar';
import Footer from '../Components/Footer';
import LicenseBanners from '../Components/LicenseBanners';

export default function AppLayout({ title, auth, appName = 'DentalCare', children, isWelcome = false, customNavbar = null }) {
    const [isSidebarOpen, setIsSidebarOpen] = useState(false);
    const showSidebar = !isWelcome && !customNavbar;

    return (
        <div className="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 selection:bg-teal-500 selection:text-white font-sans antialiased overflow-x-hidden flex transition-colors">
            <Head title={title} />

            {/* Ambient Background Glows */}
            <div className="fixed inset-0 pointer-events-none overflow-hidden z-0">
                <div className="absolute -top-40 left-1/2 -translate-x-1/2 w-[1000px] h-[500px] bg-gradient-to-tr from-teal-500/20 via-cyan-500/10 to-indigo-500/20 blur-[130px] rounded-full" />
                <div className="absolute top-1/3 -end-60 w-[600px] h-[600px] bg-teal-500/10 blur-[150px] rounded-full" />
                <div className="absolute bottom-10 -start-40 w-[600px] h-[600px] bg-blue-600/10 blur-[150px] rounded-full" />
            </div>

            {/* Side Bar */}
            {showSidebar && (
                <Sidebar
                    appName={appName}
                    isMobileOpen={isSidebarOpen}
                    onMobileClose={() => setIsSidebarOpen(false)}
                />
            )}

            <div className="flex-1 min-w-0 flex flex-col justify-between">
                {/* Navigation Header */}
                {customNavbar ? (
                    customNavbar
                ) : isWelcome ? (
                    <WelcomeNavbar auth={auth} appName={appName} />
                ) : (
                    <Navbar auth={auth} appName={appName} onMenuClick={() => setIsSidebarOpen(true)} />
                )}

                <LicenseBanners />

                {/* Page Content */}
                <main className="relative z-10 flex-grow">
                    {children}
                </main>

                {/* Footer */}
                <Footer appName={appName} />
            </div>
        </div>
    );
}
