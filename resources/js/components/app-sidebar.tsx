import { Link, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    LayoutGrid,
    Package,
    Users,
    Boxes,
    ScanBarcode,
    CreditCard,
    ShieldCheck,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage().props;
    const mainNavItems: NavItem[] = [
        {
            title: 'Tableau de bord',
            href: '/dashboard',
            icon: LayoutGrid,
        },
        {
            title: 'Scanner',
            href: '/scanner',
            icon: ScanBarcode,
        },
        {
            title: 'Produits',
            href: '/products',
            icon: Package,
        },
        {
            title: 'Cartons',
            href: '/cartons',
            icon: Boxes,
        },
        {
            title: 'Inventaire',
            href: '/inventory',
            icon: ClipboardList,
        },
        {
            title: 'Abonnement',
            href: '/subscription',
            icon: CreditCard,
        },
        {
            title: 'Équipes',
            href: '/settings/teams',
            icon: Users,
        },
    ];
    if (auth.user?.is_admin) {
        mainNavItems.push({
            title: 'Administration',
            href: '/admin/teams',
            icon: ShieldCheck,
        });
    }
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
