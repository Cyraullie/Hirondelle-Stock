import type { Auth } from '@/types/auth';
import type { Team } from '@/types/teams';
import type { PlanUsage } from '@/types/teams';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            planUsage: PlanUsage | null;
            teams: Team[];
            [key: string]: unknown;
        };
    }
}
