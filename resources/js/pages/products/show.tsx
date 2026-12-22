import { Form, Head, Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import JsBarcode from 'jsbarcode';
import {
    ArrowDownToLine,
    ArrowLeft,
    ArrowUpFromLine,
    ExternalLink,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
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

type CartonOption = {
    id: number;
    code: string;
};

type CatalogItem = {
    id: number;
    name: string;
};

type StockOption = {
    id: number;
    carton_id: number;
    carton_code: string;
    color_id: number;
    color: string;
    size_id: number;
    size: string;
    quantity: number;
};

type Product = {
    id: number;
    article_number: string;
    designation: string;
    description: string | null;
    barcode: string;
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
    availableCartons: CartonOption[];
    movementCartons: CartonOption[];
    availableStocks: StockOption[];
    colors: CatalogItem[];
    sizes: CatalogItem[];
};

export default function ProductsShow({
    product,
    availableCartons,
    movementCartons,
    availableStocks,
    colors,
    sizes,
}: Props) {
    const barcodeRef = useRef<SVGSVGElement | null>(null);

    useEffect(() => {
        if (barcodeRef.current) {
            JsBarcode(barcodeRef.current, product.barcode, {
                format: 'CODE128',
                displayValue: true,
                lineColor: '#000000',
                background: '#ffffff',
                height: 100,
                width: 3,
                margin: 20,
                fontSize: 18,
            });
        }
    }, [product.barcode]);
    const [selectedCartonId, setSelectedCartonId] = useState(
        String(movementCartons[0]?.id ?? ''),
    );

    const [colorMode, setColorMode] = useState(
        colors.length > 0 ? 'existing' : 'new',
    );

    const [sizeMode, setSizeMode] = useState(
        sizes.length > 0 ? 'existing' : 'new',
    );

    const [selectedColorId, setSelectedColorId] = useState(
        String(colors[0]?.id ?? ''),
    );

    const [selectedSizeId, setSelectedSizeId] = useState(
        String(sizes[0]?.id ?? ''),
    );

    const [selectedStockId, setSelectedStockId] = useState(
        String(availableStocks[0]?.id ?? ''),
    );

    const selectedStock = availableStocks.find(
        (stock) => String(stock.id) === selectedStockId,
    );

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
                `Voulez-vous vraiment supprimer le carton ${carton.code} ? Cette action est impossible si le carton contient du stock ou possède un historique.`,
            )
        ) {
            return;
        }

        router.delete(`/products/${product.id}/cartons/${carton.id}`);
    };

    const detachCarton = (carton: Carton) => {
        if (
            !window.confirm(
                `Retirer l'association avec le carton ${carton.code} ? Cette action sera refusée si le carton contient encore du stock ou possède un historique de mouvements pour ce produit.`,
            )
        ) {
            return;
        }

        router.delete(
            `/products/${product.id}/cartons/${carton.id}/products/${product.id}`,
        );
    };

    return (
        <>
            <style>{`
                @media print {
                    @page {
                        margin: 0;
                    }
            
                    body * {
                        visibility: hidden;
                    }
            
                    .barcode-print-area,
                    .barcode-print-area * {
                        visibility: visible;
                    }
            
                    .barcode-print-area {
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 70mm;
                        padding: 5mm;
                        border: none;
                        background: white;
                    }
                }
            `}</style>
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
                                Cartons contenant ce produit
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
                            <CardTitle>Associer un carton existant</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {availableCartons.length > 0 ? (
                                <Form
                                    action={`/products/${product.id}/carton-associations`}
                                    method="post"
                                    className="flex flex-col gap-3 xl:flex-row xl:items-end"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid min-w-0 flex-1 gap-2">
                                                <Label htmlFor="existing-carton">
                                                    Carton
                                                </Label>
                                                <select
                                                    id="existing-carton"
                                                    name="carton_id"
                                                    className="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs"
                                                    required
                                                    defaultValue=""
                                                >
                                                    <option value="" disabled>
                                                        Choisir un carton
                                                    </option>
                                                    {availableCartons.map(
                                                        (carton) => (
                                                            <option
                                                                key={carton.id}
                                                                value={
                                                                    carton.id
                                                                }
                                                            >
                                                                {carton.code}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <InputError
                                                    message={errors.carton_id}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                className="sm:shrink-0"
                                            >
                                                <Plus />
                                                Associer
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Aucun autre carton disponible pour cette
                                    association.
                                </p>
                            )}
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
                                combinaison(s) produit / couleur / taille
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
                        <CardTitle>Code-barres du produit</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="barcode-print-area rounded-md border bg-white p-4">
                            <svg
                                ref={barcodeRef}
                                className="mx-auto h-auto w-full max-w-2xl"
                            />
                            <p className="mt-2 text-center text-sm font-medium text-black">
                                {product.article_number} - {product.designation}
                            </p>
                        </div>

                        <p className="text-center text-sm text-muted-foreground">
                            Identifiant : {product.barcode}
                        </p>

                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => window.print()}
                        >
                            Imprimer le code-barres
                        </Button>
                    </CardContent>
                </Card>
                <div className="grid gap-6 lg:grid-cols-2">
                    {/* ENTREE DE STOCK */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ArrowDownToLine className="size-5" />
                                Entrée de stock
                            </CardTitle>
                        </CardHeader>

                        <CardContent>
                            {movementCartons.length > 0 ? (
                                <Form
                                    action={`/products/${product.id}/cartons/${selectedCartonId}/movements`}
                                    method="post"
                                    className="space-y-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="type"
                                                value="entry"
                                            />

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value={product.id}
                                            />

                                            <div className="grid gap-2">
                                                <Label htmlFor="entry-carton">
                                                    Carton
                                                </Label>

                                                <select
                                                    id="entry-carton"
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                    value={selectedCartonId}
                                                    onChange={(event) =>
                                                        setSelectedCartonId(
                                                            event.target.value,
                                                        )
                                                    }
                                                    required
                                                >
                                                    {movementCartons.map(
                                                        (carton) => (
                                                            <option
                                                                key={carton.id}
                                                                value={
                                                                    carton.id
                                                                }
                                                            >
                                                                {carton.code}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>

                                                <InputError
                                                    message={errors.product_id}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="entry-color">
                                                    Couleur
                                                </Label>

                                                <select
                                                    id="entry-color"
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                    value={
                                                        colorMode === 'new'
                                                            ? 'new'
                                                            : selectedColorId
                                                    }
                                                    onChange={(event) => {
                                                        if (
                                                            event.target
                                                                .value === 'new'
                                                        ) {
                                                            setColorMode('new');
                                                        } else {
                                                            setColorMode(
                                                                'existing',
                                                            );
                                                            setSelectedColorId(
                                                                event.target
                                                                    .value,
                                                            );
                                                        }
                                                    }}
                                                >
                                                    {colors.map((color) => (
                                                        <option
                                                            key={color.id}
                                                            value={color.id}
                                                        >
                                                            {color.name}
                                                        </option>
                                                    ))}

                                                    <option value="new">
                                                        + Nouvelle couleur
                                                    </option>
                                                </select>

                                                {colorMode === 'existing' ? (
                                                    <input
                                                        type="hidden"
                                                        name="color_id"
                                                        value={selectedColorId}
                                                    />
                                                ) : (
                                                    <Input
                                                        name="new_color"
                                                        placeholder="Nom de la couleur"
                                                        required
                                                        maxLength={255}
                                                    />
                                                )}

                                                <InputError
                                                    message={errors.color_id}
                                                />
                                                <InputError
                                                    message={errors.new_color}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="entry-size">
                                                    Taille
                                                </Label>

                                                <select
                                                    id="entry-size"
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                    value={
                                                        sizeMode === 'new'
                                                            ? 'new'
                                                            : selectedSizeId
                                                    }
                                                    onChange={(event) => {
                                                        if (
                                                            event.target
                                                                .value === 'new'
                                                        ) {
                                                            setSizeMode('new');
                                                        } else {
                                                            setSizeMode(
                                                                'existing',
                                                            );
                                                            setSelectedSizeId(
                                                                event.target
                                                                    .value,
                                                            );
                                                        }
                                                    }}
                                                >
                                                    {sizes.map((size) => (
                                                        <option
                                                            key={size.id}
                                                            value={size.id}
                                                        >
                                                            {size.name}
                                                        </option>
                                                    ))}

                                                    <option value="new">
                                                        + Nouvelle taille
                                                    </option>
                                                </select>

                                                {sizeMode === 'existing' ? (
                                                    <input
                                                        type="hidden"
                                                        name="size_id"
                                                        value={selectedSizeId}
                                                    />
                                                ) : (
                                                    <Input
                                                        name="new_size"
                                                        placeholder="Nom de la taille"
                                                        required
                                                        maxLength={255}
                                                    />
                                                )}

                                                <InputError
                                                    message={errors.size_id}
                                                />
                                                <InputError
                                                    message={errors.new_size}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="entry-quantity">
                                                    Quantité à ajouter
                                                </Label>

                                                <Input
                                                    id="entry-quantity"
                                                    name="quantity"
                                                    type="number"
                                                    min="1"
                                                    step="1"
                                                    required
                                                />

                                                <InputError
                                                    message={errors.quantity}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="entry-reason">
                                                    Motif (facultatif)
                                                </Label>

                                                <textarea
                                                    id="entry-reason"
                                                    name="reason"
                                                    rows={2}
                                                    maxLength={2000}
                                                    placeholder="Ex. : Réception de marchandise"
                                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                />

                                                <InputError
                                                    message={errors.reason}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                className="w-full"
                                                disabled={
                                                    processing ||
                                                    !selectedCartonId
                                                }
                                            >
                                                <ArrowDownToLine />
                                                Enregistrer l'entrée
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Aucun carton disponible. Crée d'abord un
                                    carton pour enregistrer une entrée.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    {/* SORTIE DE STOCK */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ArrowUpFromLine className="size-5" />
                                Sortie de stock
                            </CardTitle>
                        </CardHeader>

                        <CardContent>
                            {availableStocks.length > 0 && selectedStock ? (
                                <Form
                                    action={`/products/${product.id}/cartons/${selectedStock.carton_id}/movements`}
                                    method="post"
                                    className="space-y-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="type"
                                                value="exit"
                                            />

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value={product.id}
                                            />

                                            <input
                                                type="hidden"
                                                name="color_id"
                                                value={selectedStock.color_id}
                                            />

                                            <input
                                                type="hidden"
                                                name="size_id"
                                                value={selectedStock.size_id}
                                            />

                                            <div className="grid gap-2">
                                                <Label htmlFor="exit-variant">
                                                    Carton, couleur et taille
                                                </Label>

                                                <select
                                                    id="exit-variant"
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                    value={selectedStockId}
                                                    onChange={(event) =>
                                                        setSelectedStockId(
                                                            event.target.value,
                                                        )
                                                    }
                                                    required
                                                >
                                                    {availableStocks.map(
                                                        (stock) => (
                                                            <option
                                                                key={stock.id}
                                                                value={stock.id}
                                                            >
                                                                {
                                                                    stock.carton_code
                                                                }
                                                                {' — '}
                                                                {stock.color}
                                                                {' · '}
                                                                {stock.size}
                                                                {' ('}
                                                                {stock.quantity}
                                                                {
                                                                    ' disponible(s))'
                                                                }
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="exit-quantity">
                                                    Quantité à retirer
                                                </Label>

                                                <Input
                                                    id="exit-quantity"
                                                    name="quantity"
                                                    type="number"
                                                    min="1"
                                                    max={selectedStock.quantity}
                                                    step="1"
                                                    required
                                                />

                                                <p className="text-xs text-muted-foreground">
                                                    Disponible :{' '}
                                                    {selectedStock.quantity}{' '}
                                                    unité(s)
                                                </p>

                                                <InputError
                                                    message={errors.quantity}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="exit-reason">
                                                    Motif (facultatif)
                                                </Label>

                                                <textarea
                                                    id="exit-reason"
                                                    name="reason"
                                                    rows={2}
                                                    maxLength={2000}
                                                    placeholder="Ex. : Préparation d'une commande"
                                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                />

                                                <InputError
                                                    message={errors.reason}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                className="w-full"
                                                disabled={processing}
                                            >
                                                <ArrowUpFromLine />
                                                Enregistrer la sortie
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Aucune variante en stock pour ce produit.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>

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
                        <CardTitle>Créer un carton vide</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="mb-4 text-sm text-muted-foreground">
                            Le carton sera créé sans stock. Tu pourras ensuite y
                            ajouter ce produit ou d'autres produits depuis sa
                            fiche.
                        </p>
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
                        <CardTitle>Cartons contenant ce produit</CardTitle>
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
                                                <Button
                                                    type="button"
                                                    variant="destructive"
                                                    size="sm"
                                                    onClick={() =>
                                                        detachCarton(carton)
                                                    }
                                                >
                                                    <Trash2 />
                                                    Dissocier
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
                                                title="La suppression sera refusée si le carton contient du stock ou possède un historique."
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
                                Aucun carton ne contient encore ce produit.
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
