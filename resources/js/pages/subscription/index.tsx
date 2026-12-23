import { Head, router, usePage } from '@inertiajs/react';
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
import { Button } from '@/components/ui/button';

type Props = {
    planUsage: PlanUsage | null;
    plans: AvailablePlan[];
};

type AvailablePlan = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    max_products: number | null;
    max_cartons: number | null;
    max_users: number | null;
    monthly_price_cents: number;
    yearly_price_cents: number;
};

const resources = [
    { key: 'products', label: 'Produits' },
    { key: 'cartons', label: 'Cartons' },
    { key: 'users', label: 'Utilisateurs' },
] as const;

export default function SubscriptionIndex() {
    const { planUsage, plans } = usePage<Props>().props;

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

                            <Badge variant="secondary">
                                {planUsage.plan.is_active
                                    ? 'Formule active'
                                    : 'Formule inactive'}
                            </Badge>
                        </div>
                    </CardHeader>

                    <CardContent>
                        <p className="text-sm text-muted-foreground">
                            {!planUsage.plan.is_active
                                ? 'Votre formule est inactive. Veuillez contacter l’administration.'
                                : Object.values(planUsage.limits).every(
                                        (limit) => limit === null,
                                    )
                                  ? 'Votre formule ne comporte aucune limite de ressources.'
                                  : 'Votre formule vous permet de gérer vos produits, cartons et utilisateurs dans les limites indiquées ci-dessous.'}
                        </p>
                    </CardContent>
                </Card>
                <div className="space-y-3">
                    <Heading
                        variant="small"
                        title="Nos formules"
                        description="Choisissez la formule adaptée à votre activité."
                    />

                    <div className="grid gap-4 md:grid-cols-3">
                        {plans.map((plan) => {
                            const isCurrent =
                                planUsage?.plan.slug === plan.slug;
                            const canPurchase =
                                plan.monthly_price_cents > 0 &&
                                plan.yearly_price_cents > 0;

                            const checkout = (
                                billingInterval: 'monthly' | 'yearly',
                            ) => {
                                router.post(
                                    '/subscription/checkout',
                                    {
                                        plan_id: plan.id,
                                        billing_interval: billingInterval,
                                    },
                                    {
                                        preserveScroll: true,
                                    },
                                );
                            };
                            const formatLimit = (value: number | null) =>
                                value === null ? 'Illimité' : value.toString();

                            return (
                                <Card
                                    key={plan.id}
                                    className={
                                        isCurrent ? 'border-primary' : ''
                                    }
                                >
                                    <CardHeader>
                                        <div className="flex items-center justify-between gap-2">
                                            <CardTitle>{plan.name}</CardTitle>

                                            {isCurrent && (
                                                <Badge variant="default">
                                                    Votre formule
                                                </Badge>
                                            )}
                                        </div>

                                        <CardDescription>
                                            {plan.description}
                                        </CardDescription>
                                    </CardHeader>

                                    <CardContent className="space-y-4">
                                        <div>
                                            <span className="text-3xl font-bold">
                                                {plan.monthly_price_cents === 0
                                                    ? 'Gratuit'
                                                    : new Intl.NumberFormat(
                                                          'fr-CH',
                                                          {
                                                              style: 'currency',
                                                              currency: 'CHF',
                                                          },
                                                      ).format(
                                                          plan.monthly_price_cents /
                                                              100,
                                                      )}
                                            </span>

                                            {plan.monthly_price_cents > 0 && (
                                                <span className="text-sm text-muted-foreground">
                                                    {' '}
                                                    / mois
                                                </span>
                                            )}
                                            {plan.yearly_price_cents > 0 && (
                                                <div className="border-t pt-3">
                                                    <p className="text-lg font-semibold">
                                                        {new Intl.NumberFormat(
                                                            'fr-CH',
                                                            {
                                                                style: 'currency',
                                                                currency: 'CHF',
                                                                maximumFractionDigits: 0,
                                                            },
                                                        ).format(
                                                            plan.yearly_price_cents /
                                                                100,
                                                        )}{' '}
                                                        / an
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Paiement unique annuel
                                                    </p>
                                                </div>
                                            )}
                                        </div>

                                        <div className="space-y-2 text-sm">
                                            <p>
                                                <strong>
                                                    {formatLimit(
                                                        plan.max_products,
                                                    )}
                                                </strong>{' '}
                                                produits
                                            </p>
                                            <p>
                                                <strong>
                                                    {formatLimit(
                                                        plan.max_cartons,
                                                    )}
                                                </strong>{' '}
                                                cartons
                                            </p>
                                            <p>
                                                <strong>
                                                    {formatLimit(
                                                        plan.max_users,
                                                    )}
                                                </strong>{' '}
                                                utilisateurs
                                            </p>
                                        </div>
                                        {canPurchase && (
                                            <div className="flex flex-col gap-2 border-t pt-4">
                                                <Button
                                                    className="w-full"
                                                    onClick={() =>
                                                        checkout('monthly')
                                                    }
                                                >
                                                    Payer au mois
                                                </Button>

                                                <Button
                                                    className="w-full"
                                                    variant="outline"
                                                    onClick={() =>
                                                        checkout('yearly')
                                                    }
                                                >
                                                    Payer à l'année
                                                </Button>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                </div>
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
            </div>
        </>
    );
}

SubscriptionIndex.layout = {
    breadcrumbs: [{ title: 'Abonnement', href: '/subscription' }],
};
