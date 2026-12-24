import { Head, Link, useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type Plan = {
    id: number;
    name: string;
    slug: string;
    max_products: number | null;
    max_cartons: number | null;
    max_users: number | null;
    monthly_price_cents: number;
    yearly_price_cents: number;
    is_public: boolean;
};

type Team = {
    id: number;
    name: string;
    slug: string;
    is_personal: boolean;
    memberships_count: number;
    plan: Plan | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    adminTeams: {
        data: Team[];
        current_page: number;
        last_page: number;
        total: number;
        links: PaginationLink[];
    };
    plans: Plan[];
};

function formatLimit(value: number | null): string {
    return value === null ? 'Illimité' : value.toString();
}

function TeamCard({ team, plans }: { team: Team; plans: Plan[] }) {
    const initialPlanId = team.plan?.id ?? plans[0]?.id ?? 0;

    const { data, setData, patch, processing } = useForm({
        plan_id: initialPlanId,
    });

    const selectedPlan = plans.find((plan) => plan.id === data.plan_id);

    function updatePlan(planId: string) {
        const nextPlanId = Number(planId);

        if (!nextPlanId || nextPlanId === team.plan?.id) {
            setData('plan_id', team.plan?.id ?? plans[0]?.id ?? 0);
            return;
        }

        const nextPlan = plans.find((plan) => plan.id === nextPlanId);

        if (!nextPlan) {
            return;
        }

        const confirmed = window.confirm(
            `Confirmer le passage de l'équipe « ${team.name} » vers la formule « ${nextPlan.name} » ?`,
        );

        if (!confirmed) {
            setData('plan_id', team.plan?.id ?? plans[0]?.id ?? 0);
            return;
        }

        setData('plan_id', nextPlanId);

        patch(`/admin/teams/${encodeURIComponent(team.slug)}/plan`, {
            preserveScroll: true,
            onError: () => {
                setData('plan_id', team.plan?.id ?? plans[0]?.id ?? 0);
            },
        });
    }

    return (
        <Card>
            <CardHeader>
                <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div className="space-y-1">
                        <CardTitle className="text-lg">{team.name}</CardTitle>
                        <CardDescription>
                            {team.is_personal ? 'Équipe personnelle' : 'Équipe'}
                            {' · '}
                            {team.memberships_count} membre(s)
                        </CardDescription>
                    </div>

                    {team.plan && (
                        <Badge variant="secondary">{team.plan.name}</Badge>
                    )}
                </div>
            </CardHeader>

            <CardContent className="space-y-4">
                <div className="grid grid-cols-3 gap-2 text-sm">
                    <div>
                        <p className="text-muted-foreground">Produits</p>
                        {team.plan ? formatLimit(team.plan.max_products) : '—'}
                    </div>
                    <div>
                        <p className="text-muted-foreground">Cartons</p>
                        {team.plan ? formatLimit(team.plan.max_cartons) : '—'}
                    </div>
                    <div>
                        <p className="text-muted-foreground">Utilisateurs</p>
                        {team.plan ? formatLimit(team.plan.max_users) : '—'}
                    </div>
                </div>

                <div className="space-y-2 border-t pt-4">
                    <label
                        htmlFor={`plan-${team.id}`}
                        className="text-sm font-medium"
                    >
                        Modifier la formule
                    </label>

                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Select
                            value={String(data.plan_id)}
                            onValueChange={updatePlan}
                            disabled={processing}
                        >
                            <SelectTrigger
                                id={`plan-${team.id}`}
                                className="w-full"
                            >
                                <SelectValue placeholder="Choisir une formule" />
                            </SelectTrigger>
                            <SelectContent>
                                {plans.map((plan) => (
                                    <SelectItem
                                        key={plan.id}
                                        value={String(plan.id)}
                                    >
                                        {plan.name}
                                        {!plan.is_public ? ' (interne)' : ''}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        {processing && (
                            <span className="text-sm text-muted-foreground">
                                Enregistrement…
                            </span>
                        )}
                    </div>

                    {selectedPlan && (
                        <p className="text-xs text-muted-foreground">
                            {formatLimit(selectedPlan.max_products)} produits
                            {' · '}
                            {formatLimit(selectedPlan.max_cartons)} cartons
                            {' · '}
                            {formatLimit(selectedPlan.max_users)} utilisateurs
                        </p>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

export default function AdminTeamsIndex({ adminTeams, plans }: Props) {
    return (
        <>
            <Head title="Administration des équipes" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Administration des équipes"
                    description="Consultez les équipes et gérez manuellement leurs abonnements."
                />

                <Card>
                    <CardContent className="flex items-center gap-3 pt-6">
                        <ShieldCheck className="size-8 text-muted-foreground" />
                        <div>
                            <p className="font-medium">
                                Administration des abonnements
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {adminTeams.total} équipe(s) enregistrée(s). Les
                                changements de formule sont immédiats.
                            </p>
                        </div>
                    </CardContent>
                </Card>

                {adminTeams.data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Aucune équipe à afficher.
                    </p>
                ) : (
                    <div className="grid gap-4 lg:grid-cols-2">
                        {adminTeams.data.map((team) => (
                            <TeamCard key={team.id} team={team} plans={plans} />
                        ))}
                    </div>
                )}

                {adminTeams.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-center gap-2">
                        {adminTeams.links.map((link, index) => (
                            <Button
                                key={index}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={!link.url}
                                asChild={Boolean(link.url)}
                            >
                                {link.url ? (
                                    <Link
                                        href={link.url}
                                        preserveScroll
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ) : (
                                    <span
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                )}
                            </Button>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

AdminTeamsIndex.layout = {
    breadcrumbs: [
        { title: 'Administration', href: '/admin/teams' },
        { title: 'Équipes', href: '/admin/teams' },
    ],
};
