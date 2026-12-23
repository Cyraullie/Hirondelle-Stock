import { Head, usePage } from '@inertiajs/react';
import { CreditCard, Infinity as InfinityIcon } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { PlanUsage } from '@/types';

type Props = {
    planUsage: PlanUsage | null;
};

const resources = [
    { key: 'products', label: 'Produits' },
    { key: 'cartons', label: 'Cartons' },
    { key: 'users', label: 'Utilisateurs' },
] as const;

export default function SubscriptionIndex() {
    const { planUsage } = usePage<Props>().props;

    if (!planUsage) {
        return (
            <>
                <Head title="Abonnement" />
                <Heading
                    variant="small"
                    title="Abonnement"
                    description="Informations sur votre formule."
                />
                <p className="text-sm text-muted-foreground">
                    Aucune formule n'est actuellement associée à cette équipe.
                </p>
            </>
        );
    }

    return (
        <>
            <Head title="Abonnement" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Abonnement"
                    description="Consultez votre formule et l'utilisation de vos ressources."
                />

                <Card>
                    <CardHeader>
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div className="space-y-1">
                                <CardDescription>
                                    Votre formule actuelle
                                </CardDescription>
                                <CardTitle className="flex items-center gap-2 text-2xl">
                                    <CreditCard className="size-6" />
                                    {planUsage.plan.name}
                                </CardTitle>
                            </div>

                            <Badge variant="secondary">Formule active</Badge>
                        </div>
                    </CardHeader>

                    <CardContent>
                        <p className="text-sm text-muted-foreground">
                            {Object.values(planUsage.limits).every(
                                (limit) => limit === null,
                            )
                                ? 'Votre formule ne comporte aucune limite de ressources.'
                                : 'Votre formule gratuite vous permet de gérer vos produits, cartons et utilisateurs dans les limites indiquées ci-dessous.'}
                        </p>
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    <Heading
                        variant="small"
                        title="Utilisation de votre formule"
                        description="Suivez votre consommation de ressources pour cette équipe."
                    />

                    <div className="grid gap-4 md:grid-cols-3">
                        {resources.map(({ key, label }) => {
                            const used = planUsage.usage[key];
                            const limit = planUsage.limits[key];
                            const unlimited = limit === null;
                            const percentage = unlimited
                                ? 0
                                : Math.min((used / limit) * 100, 100);

                            return (
                                <Card key={key}>
                                    <CardHeader className="pb-3">
                                        <CardTitle className="text-base">
                                            {label}
                                        </CardTitle>
                                    </CardHeader>

                                    <CardContent className="space-y-3">
                                        <div className="flex items-baseline gap-1">
                                            <span className="text-3xl font-bold tabular-nums">
                                                {used}
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                / {unlimited ? '∞' : limit}
                                            </span>
                                        </div>

                                        {unlimited ? (
                                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                                <InfinityIcon className="size-4" />
                                                Aucune limite
                                            </div>
                                        ) : (
                                            <>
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

                                                <p className="text-xs text-muted-foreground">
                                                    {Math.max(limit - used, 0)}{' '}
                                                    disponible(s) restant(s)
                                                </p>
                                            </>
                                        )}
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Évolution de votre abonnement</CardTitle>
                        <CardDescription>
                            Les fonctionnalités de paiement et de changement de
                            formule seront disponibles prochainement.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm text-muted-foreground">
                            Vous pourrez prochainement choisir une formule
                            adaptée à la croissance de votre entreprise.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

SubscriptionIndex.layout = {
    breadcrumbs: [{ title: 'Abonnement', href: '/subscription' }],
};
