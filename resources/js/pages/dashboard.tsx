import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowDownToLine,
    ArrowUpFromLine,
    History,
    Package,
    PackageOpen,
    Warehouse,
} from 'lucide-react';
import { useState } from 'react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { DashboardInvitation, PlanUsage } from '@/types';

type Movement = {
    id: number;
    type: 'entry' | 'exit' | 'adjustment';
    quantity_delta: number;
    color: string;
    size: string;
    carton_code: string;
    product_id: number;
    product_designation: string;
    created_at: string | null;
    user: string | null;
    carton_id: number;
};

type Props = {
    pendingInvitations?: DashboardInvitation[];
    stats: {
        products: number;
        cartons: number;
        quantity: number;
    };
    recentMovements: Movement[];
};

function formatDate(date: string | null) {
    if (!date) {
        return 'Date inconnue';
    }

    return new Date(date).toLocaleString('fr-CH', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

export default function Dashboard({
    pendingInvitations = [],
    stats,
    recentMovements,
}: Props) {
    const [invitationsOpen, setInvitationsOpen] = useState(
        pendingInvitations.length > 0,
    );
    const { planUsage } = usePage<{ planUsage: PlanUsage }>().props;
    return (
        <>
            <Head title="Tableau de bord" />

            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={invitationsOpen}
                onOpenChange={setInvitationsOpen}
            />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Tableau de bord"
                    description="Vue d'ensemble de votre stock."
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Produits
                            </CardTitle>
                            <Package className="size-5 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {stats.products}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                Références enregistrées
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Cartons
                            </CardTitle>
                            <PackageOpen className="size-5 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {stats.cartons}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                Cartons enregistrés
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Quantité en stock
                            </CardTitle>
                            <Warehouse className="size-5 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {stats.quantity.toLocaleString('fr-CH')}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                Unités disponibles
                            </p>
                        </CardContent>
                    </Card>
                </div>
                {planUsage && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center justify-between">
                                <span>
                                    Votre formule : {planUsage.plan.name}
                                </span>
                                <Badge variant="secondary">Abonnement</Badge>
                            </CardTitle>
                        </CardHeader>

                        <CardContent className="grid gap-6 sm:grid-cols-3">
                            {(
                                [
                                    ['products', 'Produits'],
                                    ['cartons', 'Cartons'],
                                    ['users', 'Utilisateurs'],
                                ] as const
                            ).map(([key, label]) => {
                                const used = planUsage.usage[key];
                                const limit = planUsage.limits[key];
                                const unlimited = limit === null;
                                const percentage = unlimited
                                    ? 0
                                    : Math.min((used / limit) * 100, 100);

                                return (
                                    <div key={key} className="space-y-2">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-sm font-medium">
                                                {label}
                                            </span>

                                            <span className="text-sm text-muted-foreground tabular-nums">
                                                {used} /{' '}
                                                {unlimited ? 'Illimité' : limit}
                                            </span>
                                        </div>

                                        {!unlimited && (
                                            <div className="h-2 overflow-hidden rounded-full bg-muted">
                                                <div
                                                    className={`h-full rounded-full transition-all ${
                                                        percentage >= 100
                                                            ? 'bg-destructive'
                                                            : 'bg-primary'
                                                    }`}
                                                    style={{
                                                        width: `${percentage}%`,
                                                    }}
                                                />
                                            </div>
                                        )}

                                        {unlimited && (
                                            <p className="text-xs text-muted-foreground">
                                                Aucune limite
                                            </p>
                                        )}
                                    </div>
                                );
                            })}
                        </CardContent>
                    </Card>
                )}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <History className="size-5" />
                            Derniers mouvements
                        </CardTitle>
                    </CardHeader>

                    <CardContent>
                        {recentMovements.length > 0 ? (
                            <div className="space-y-3">
                                {recentMovements.map((movement) => {
                                    const isEntry = movement.type === 'entry';
                                    const isAdjustment =
                                        movement.type === 'adjustment';

                                    return (
                                        <div
                                            key={movement.id}
                                            className="flex flex-col gap-3 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0 space-y-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Badge
                                                        variant={
                                                            isEntry
                                                                ? 'secondary'
                                                                : isAdjustment
                                                                  ? 'outline'
                                                                  : 'destructive'
                                                        }
                                                    >
                                                        {isEntry
                                                            ? 'Entrée'
                                                            : isAdjustment
                                                              ? 'Ajustement'
                                                              : 'Sortie'}
                                                    </Badge>

                                                    <span className="font-medium">
                                                        {
                                                            movement.product_designation
                                                        }
                                                    </span>
                                                </div>

                                                <p className="text-sm text-muted-foreground">
                                                    {movement.color} ·{' '}
                                                    {movement.size} · Carton{' '}
                                                    {movement.carton_code}
                                                </p>

                                                <p className="text-xs text-muted-foreground">
                                                    {formatDate(
                                                        movement.created_at,
                                                    )}
                                                    {movement.user
                                                        ? ` · ${movement.user}`
                                                        : ''}
                                                </p>
                                            </div>

                                            <div className="flex items-center justify-between gap-4 sm:justify-end">
                                                <div className="flex items-center gap-2">
                                                    {isEntry ? (
                                                        <ArrowDownToLine className="size-4 text-green-600" />
                                                    ) : (
                                                        <ArrowUpFromLine className="size-4 text-muted-foreground" />
                                                    )}

                                                    <span
                                                        className={`text-lg font-bold tabular-nums ${
                                                            movement.quantity_delta >
                                                            0
                                                                ? 'text-green-600'
                                                                : 'text-destructive'
                                                        }`}
                                                    >
                                                        {movement.quantity_delta >
                                                        0
                                                            ? '+'
                                                            : ''}
                                                        {
                                                            movement.quantity_delta
                                                        }
                                                    </span>
                                                </div>

                                                <Link
                                                    href={`/products/${movement.product_id}/cartons/${movement.carton_id}`}
                                                    className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                                                >
                                                    Carton
                                                </Link>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                Aucun mouvement de stock enregistré pour le
                                moment.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Dashboard.layout = () => ({
    breadcrumbs: [
        {
            title: 'Tableau de bord',
            href: '/dashboard',
        },
    ],
});
