import { Form, Head, Link } from '@inertiajs/react';
import { Package, Plus } from 'lucide-react';

import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Product = {
    id: number;
    article_number: string;
    designation: string;
    quantity: number;
};

type Carton = {
    id: number;
    code: string;
    total_quantity: number;
    products_count: number;
    products: Product[];
};

type Props = {
    cartons: Carton[];
};

export default function CartonsIndex({ cartons }: Props) {
    return (
        <>
            <Head title="Cartons" />

            <div className="space-y-6">
                <div>
                    <Heading
                        title="Cartons"
                        description="Gérez vos cartons et consultez leur contenu."
                    />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Plus className="size-5" />
                            Créer un carton
                        </CardTitle>
                    </CardHeader>

                    <CardContent>
                        <Form
                            action="/cartons"
                            method="post"
                            className="flex flex-col gap-4 sm:flex-row sm:items-end"
                            resetOnSuccess
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid flex-1 gap-2">
                                        <Label htmlFor="code">
                                            Code du carton
                                        </Label>
                                        <Input
                                            id="code"
                                            name="code"
                                            placeholder="Ex. : C001"
                                            required
                                            maxLength={255}
                                        />
                                        <InputError message={errors.code} />
                                    </div>

                                    <Button type="submit" disabled={processing}>
                                        <Plus className="size-4" />
                                        Créer le carton
                                    </Button>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>

                <div className="flex items-center justify-between">
                    <Heading
                        variant="small"
                        title="Liste des cartons"
                        description={`${cartons.length} carton(s)`}
                    />
                </div>

                {cartons.length > 0 ? (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {cartons.map((carton) => (
                            <Card key={carton.id}>
                                <CardHeader>
                                    <div className="flex items-center justify-between gap-2">
                                        <CardTitle className="flex items-center gap-2">
                                            <Package className="size-5" />
                                            {carton.code}
                                        </CardTitle>

                                        <Badge
                                            variant={
                                                carton.total_quantity > 0
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                        >
                                            {carton.total_quantity > 0
                                                ? 'En stock'
                                                : 'Vide'}
                                        </Badge>
                                    </div>
                                </CardHeader>

                                <CardContent className="space-y-4">
                                    <div className="grid grid-cols-2 gap-3">
                                        <div>
                                            <p className="text-sm text-muted-foreground">
                                                Quantité totale
                                            </p>
                                            <p className="text-2xl font-bold tabular-nums">
                                                {carton.total_quantity}
                                            </p>
                                        </div>

                                        <div>
                                            <p className="text-sm text-muted-foreground">
                                                Produits
                                            </p>
                                            <p className="text-2xl font-bold tabular-nums">
                                                {carton.products_count}
                                            </p>
                                        </div>
                                    </div>

                                    {carton.products.length > 0 ? (
                                        <div className="space-y-2 border-t pt-3">
                                            {carton.products.map((product) => (
                                                <div
                                                    key={product.id}
                                                    className="flex justify-between gap-2 text-sm"
                                                >
                                                    <span className="min-w-0 truncate">
                                                        {product.designation}
                                                    </span>
                                                    <span className="shrink-0 font-medium tabular-nums">
                                                        {product.quantity}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    ) : (
                                        <p className="border-t pt-3 text-sm text-muted-foreground">
                                            Aucun produit dans ce carton.
                                        </p>
                                    )}

                                    <Button
                                        asChild
                                        variant="outline"
                                        className="w-full"
                                    >
                                        <Link href={`/cartons/${carton.id}`}>
                                            Consulter le carton
                                        </Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                ) : (
                    <Card>
                        <CardContent className="py-12 text-center">
                            <Package className="mx-auto mb-3 size-10 text-muted-foreground" />
                            <p className="font-medium">
                                Aucun carton pour le moment
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Créez votre premier carton ci-dessus.
                            </p>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

CartonsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Cartons',
            href: '/cartons',
        },
    ],
};
