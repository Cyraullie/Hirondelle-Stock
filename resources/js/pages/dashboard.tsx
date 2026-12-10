import { Head, Link } from '@inertiajs/react';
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
import type { DashboardInvitation } from '@/types';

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
