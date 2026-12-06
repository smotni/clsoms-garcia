import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

export default function AppSidebarLayout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    const { flash } = usePage<SharedData>().props;

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {flash?.success && (
                    <Alert className="mx-4 mt-4 border-emerald-200 bg-emerald-50 text-emerald-900 md:mx-8 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}
                {flash?.error && (
                    <Alert variant="destructive" className="mx-4 mt-4 md:mx-8">
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}
                {children}
            </AppContent>
        </AppShell>
    );
}
