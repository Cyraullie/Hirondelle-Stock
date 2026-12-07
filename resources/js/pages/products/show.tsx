import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, index, destroy } from '@/routes/products';

type Carton = {
    id: number;
    code: string;
    quantity: number;
};

type Product = {
    id: number;
    article_number: string;
    designation: string;
    description: string | null;
    total_quantity: number;
    cartons: Carton[];
    variants: {
        color: string;
        size: string;
        quantity: number;
    }[];
};

type Props = {
    product: Product;
};

export default function ProductsShow({ product }: Props) {
    const deleteProduct = () => {
        if (
            !window.confirm(
                'Voulez-vous vraiment supprimer ce produit ? Cette action est irréversible.',
            )
        ) {
            return;
        }

        router.delete(destroy(product.id).url);
    };

    const deleteCarton = (carton: Carton) => {
        if (
            !window.confirm(
                `Voulez-vous vraiment supprimer le carton ${carton.code} ?`,
            )
        ) {
            return;
        }

        router.delete(`/products/${product.id}/cartons/${carton.id}`);
    };

    return (
        <>
            <Head title={product.designation} />

            <div className="space-y-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div className="flex items-start gap-3">
                        <Button variant="outline" size="icon" asChild>
                            <Link href={index()}>
                                <ArrowLeft />
                            </Link>
                        </Button>

                        <Heading
                            variant="small"
                            title={product.designation}
                            description={`Référence fournisseur : ${product.article_number}`}
                        />
                    </div>

                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={edit(product.id)}>
                                <Pencil />
                                Modifier
                            </Link>
                        </Button>

                        <Button
                            variant="destructive"
                            onClick={deleteProduct}
                            disabled={product.cartons.length > 0}
                            title={
                                product.cartons.length > 0
                                    ? 'Impossible de supprimer un produit associé à des cartons.'
                                    : 'Supprimer le produit'
                            }
                        >
                            <Trash2 />
                            Supprimer
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Stock total
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {product.total_quantity}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                unité(s)
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Cartons associés
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {product.cartons.length}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                carton(s)
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Variantes
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {product.variants.length}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                combinaison(s) couleur / taille
                            </p>
                        </CardContent>
                    </Card>
                </div>

                {product.description && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Description</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm whitespace-pre-wrap text-muted-foreground">
                                {product.description}
                            </p>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Stock par couleur et taille</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {product.variants.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            <th className="py-3 font-medium">
                                                Couleur
                                            </th>
                                            <th className="py-3 font-medium">
                                                Taille
                                            </th>
                                            <th className="py-3 text-right font-medium">
                                                Quantité
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {product.variants.map(
                                            (variant, index) => (
                                                <tr
                                                    key={`${variant.color}-${variant.size}-${index}`}
                                                    className="border-b last:border-0"
                                                >
                                                    <td className="py-3">
                                                        {variant.color}
                                                    </td>
                                                    <td className="py-3">
                                                        {variant.size}
                                                    </td>
                                                    <td className="py-3 text-right font-medium tabular-nums">
                                                        {variant.quantity}
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Aucune variante en stock pour ce produit.
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Ajouter un carton</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Form
                            action={`/products/${product.id}/cartons`}
                            method="post"
                            className="flex flex-col items-start gap-3 sm:flex-row sm:items-end"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid w-full gap-2 sm:max-w-sm">
                                        <Label htmlFor="new-carton-code">
                                            Code du carton
                                        </Label>
                                        <Input
                                            id="new-carton-code"
                                            name="code"
                                            placeholder="Ex. : C001"
                                            required
                                            maxLength={255}
                                        />
                                        <InputError message={errors.code} />
                                    </div>
                                    <Button type="submit" disabled={processing}>
                                        <Plus />
                                        Ajouter
                                    </Button>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Cartons associés</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {product.cartons.length > 0 ? (
                            <div className="space-y-4">
                                {product.cartons.map((carton) => (
                                    <div
                                        key={carton.id}
                                        className="rounded-lg border p-4"
                                    >
                                        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <p className="font-medium">
                                                    {carton.code}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {carton.quantity} unité(s)
                                                </p>
                                            </div>

                                            <div className="flex items-center gap-2">
                                                <Badge
                                                    variant={
                                                        carton.quantity > 0
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {carton.quantity > 0
                                                        ? 'En stock'
                                                        : 'Vide'}
                                                </Badge>

                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={`/products/${product.id}/cartons/${carton.id}`}
                                                    >
                                                        <ExternalLink />
                                                        Ouvrir
                                                    </Link>
                                                </Button>
                                            </div>
                                        </div>

                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                                            <Form
                                                action={`/products/${product.id}/cartons/${carton.id}`}
                                                method="put"
                                                className="flex flex-1 flex-col gap-2 sm:flex-row sm:items-end"
                                            >
                                                {({ processing, errors }) => (
                                                    <>
                                                        <div className="grid flex-1 gap-2">
                                                            <Label
                                                                htmlFor={`carton-code-${carton.id}`}
                                                            >
                                                                Modifier le code
                                                            </Label>
                                                            <Input
                                                                id={`carton-code-${carton.id}`}
                                                                name="code"
                                                                defaultValue={
                                                                    carton.code
                                                                }
                                                                required
                                                                maxLength={255}
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.code
                                                                }
                                                            />
                                                        </div>
                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            <Pencil />
                                                            Enregistrer
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>

                                            <Button
                                                type="button"
                                                variant="destructive"
                                                onClick={() =>
                                                    deleteCarton(carton)
                                                }
                                                disabled={carton.quantity > 0}
                                                title={
                                                    carton.quantity > 0
                                                        ? 'Ce carton contient encore du stock.'
                                                        : 'Supprimer le carton'
                                                }
                                            >
                                                <Trash2 />
                                                Supprimer
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Aucun carton associé à ce produit.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ProductsShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Produits', href: index() },
        {
            title: props.product.designation,
            href: edit(props.product.id),
        },
    ],
});
