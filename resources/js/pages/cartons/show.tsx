import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import {
    ArrowDownToLine,
    ArrowLeft,
    ArrowUpFromLine,
    History,
    Package,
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

type Product = {
    id: number;
    article_number: string;
    designation: string;
};

type Stock = {
    id: number;
    product_id: number;
    product_article_number: string;
    product_designation: string;
    color_id: number;
    color: string;
    size_id: number;
    size: string;
    quantity: number;
};

type ProductOption = {
    id: number;
    article_number: string;
    designation: string;
};

type AssociatedProduct = {
    id: number;
    article_number: string;
    designation: string;
};

type CatalogItem = {
    id: number;
    name: string;
};

type Movement = {
    id: number;
    type: 'entry' | 'exit';
    quantity_delta: number;
    product: string;
    quantity_before: number;
    quantity_after: number;
    reason: string | null;
    created_at: string | null;
    color: string;
    size: string;
    user: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    product: Product | null;
    products: ProductOption[];
    associatedProducts: AssociatedProduct[];
    availableProducts: ProductOption[];
    carton: {
        id: number;
        code: string;
        total_quantity: number;
        stocks: Stock[];
    };
    colors: CatalogItem[];
    sizes: CatalogItem[];
    movements: {
        data: Movement[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        total: number;
    };
};

const selectClassName =
    'h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/50';

export default function CartonsShow({
    product,
    carton,
    products,
    associatedProducts,
    availableProducts,
    colors,
    sizes,
    movements,
}: Props) {
    const cartonPath = product
        ? `/products/${product.id}/cartons/${carton.id}`
        : `/cartons/${carton.id}`;
    const availableStocks = carton.stocks.filter((stock) => stock.quantity > 0);
    const detachProduct = (associatedProduct: AssociatedProduct) => {
        if (
            !window.confirm(
                `Retirer ${associatedProduct.designation} de ce carton ? Cette action sera refusée si le produit possède encore du stock ou un historique de mouvements dans ce carton.`,
            )
        ) {
            return;
        }

        router.delete(`${cartonPath}/products/${associatedProduct.id}`);
    };
    const [selectedStockId, setSelectedStockId] = useState(
        String(availableStocks[0]?.id ?? ''),
    );

    const [selectedProductId, setSelectedProductId] = useState(
        String(products[0]?.id ?? ''),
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

    const selectedStock = availableStocks.find(
        (stock) => String(stock.id) === selectedStockId,
    );

    const formatDate = (date: string | null) => {
        if (!date) {
            return 'Date inconnue';
        }

        return new Date(date).toLocaleString('fr-CH', {
            dateStyle: 'short',
            timeStyle: 'short',
        });
    };

    const formatPaginationLabel = (label: string) => {
        return label
            .replaceAll('&laquo;', '«')
            .replaceAll('&raquo;', '»')
            .replaceAll('&amp;', '&');
    };

    return (
        <>
            <Head title={`Carton ${carton.code}`} />

            <div className="space-y-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div className="flex items-start gap-3">
                        <Button variant="outline" size="icon" asChild>
                            <Link
                                href={
                                    product
                                        ? `/products/${product.id}`
                                        : '/cartons'
                                }
                            >
                                <ArrowLeft />
                            </Link>
                        </Button>

                        <Heading
                            variant="small"
                            title={`Carton ${carton.code}`}
                            description={
                                product
                                    ? `${product.designation} · Référence ${product.article_number}`
                                    : `${associatedProducts.length} produit(s) associé(s)`
                            }
                        />
                    </div>

                    <Badge
                        variant={
                            carton.total_quantity > 0 ? 'secondary' : 'outline'
                        }
                    >
                        {carton.total_quantity > 0 ? 'En stock' : 'Carton vide'}
                    </Badge>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-sm font-medium text-muted-foreground">
                                <Package className="size-4" />
                                Code du carton
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold">{carton.code}</p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                Stock total
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold tabular-nums">
                                {carton.total_quantity}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                unité(s)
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
                                {carton.stocks.length}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                combinaison(s) couleur / taille
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Stock par couleur et taille</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {carton.stocks.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            <th className="py-3 font-medium">
                                                Produit
                                            </th>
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
                                        {carton.stocks.map((stock) => (
                                            <tr
                                                key={stock.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-3">
                                                    <Link
                                                        href={`/products/${stock.product_id}`}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {
                                                            stock.product_designation
                                                        }
                                                        <span className="block text-xs text-muted-foreground">
                                                            {
                                                                stock.product_article_number
                                                            }
                                                        </span>
                                                    </Link>
                                                </td>
                                                <td className="py-3">
                                                    {stock.color}
                                                </td>
                                                <td className="py-3">
                                                    {stock.size}
                                                </td>
                                                <td className="py-3 text-right font-semibold tabular-nums">
                                                    {stock.quantity}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Aucune variante enregistrée dans ce carton.
                            </p>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Produits associés à ce carton</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {associatedProducts.length > 0 ? (
                            <div className="space-y-2">
                                {associatedProducts.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                                    >
                                        <Link
                                            href={`/products/${item.id}`}
                                            className="font-medium hover:underline"
                                        >
                                            {item.designation}
                                            <span className="block text-xs text-muted-foreground">
                                                {item.article_number}
                                            </span>
                                        </Link>

                                        <Button
                                            type="button"
                                            variant="destructive"
                                            size="sm"
                                            onClick={() => detachProduct(item)}
                                        >
                                            <Trash2 />
                                            Dissocier
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Aucun produit n'est encore associé à ce carton.
                            </p>
                        )}

                        <div className="border-t pt-4">
                            <h3 className="mb-3 font-medium">
                                Associer un produit existant
                            </h3>

                            {availableProducts.length > 0 ? (
                                <Form
                                    action={`${cartonPath}/products`}
                                    method="post"
                                    className="flex flex-col gap-3 sm:flex-row sm:items-end"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid flex-1 gap-2">
                                                <Label htmlFor="associate-product">
                                                    Produit
                                                </Label>
                                                <select
                                                    id="associate-product"
                                                    name="product_id"
                                                    className={selectClassName}
                                                    defaultValue=""
                                                    required
                                                >
                                                    <option value="" disabled>
                                                        Choisir un produit
                                                    </option>
                                                    {availableProducts.map(
                                                        (item) => (
                                                            <option
                                                                key={item.id}
                                                                value={item.id}
                                                            >
                                                                {
                                                                    item.article_number
                                                                }{' '}
                                                                —{' '}
                                                                {
                                                                    item.designation
                                                                }
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                                <InputError
                                                    message={errors.product_id}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                <Plus />
                                                Associer
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Tous les produits de l'équipe sont déjà
                                    associés à ce carton.
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ArrowDownToLine className="size-5" />
                                Entrée de stock
                            </CardTitle>
                        </CardHeader>

                        <CardContent>
                            <Form
                                action={`${cartonPath}/movements`}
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
                                        <div className="grid gap-2">
                                            <Label htmlFor="entry-product">
                                                Produit
                                            </Label>
                                            <select
                                                id="entry-product"
                                                name="product_id"
                                                className={selectClassName}
                                                value={selectedProductId}
                                                onChange={(event) =>
                                                    setSelectedProductId(
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            >
                                                {products.map((item) => (
                                                    <option
                                                        key={item.id}
                                                        value={item.id}
                                                    >
                                                        {item.article_number} —{' '}
                                                        {item.designation}
                                                    </option>
                                                ))}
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
                                                className={selectClassName}
                                                value={
                                                    colorMode === 'new'
                                                        ? 'new'
                                                        : selectedColorId
                                                }
                                                onChange={(event) => {
                                                    if (
                                                        event.target.value ===
                                                        'new'
                                                    ) {
                                                        setColorMode('new');
                                                    } else {
                                                        setColorMode(
                                                            'existing',
                                                        );
                                                        setSelectedColorId(
                                                            event.target.value,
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
                                                    placeholder="Nom de la nouvelle couleur"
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
                                                className={selectClassName}
                                                value={
                                                    sizeMode === 'new'
                                                        ? 'new'
                                                        : selectedSizeId
                                                }
                                                onChange={(event) => {
                                                    if (
                                                        event.target.value ===
                                                        'new'
                                                    ) {
                                                        setSizeMode('new');
                                                    } else {
                                                        setSizeMode('existing');
                                                        setSelectedSizeId(
                                                            event.target.value,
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
                                                    placeholder="Nom de la nouvelle taille"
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
                                                className={`${selectClassName} h-auto py-2`}
                                            />
                                            <InputError
                                                message={errors.reason}
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            className="w-full"
                                            disabled={processing}
                                        >
                                            <ArrowDownToLine />
                                            Enregistrer l'entrée
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ArrowUpFromLine className="size-5" />
                                Sortie de stock
                            </CardTitle>
                        </CardHeader>

                        <CardContent>
                            {availableStocks.length > 0 ? (
                                <Form
                                    action={`${cartonPath}/movements`}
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
                                                value={
                                                    selectedStock?.product_id ??
                                                    ''
                                                }
                                            />
                                            <div className="grid gap-2">
                                                <Label htmlFor="exit-variant">
                                                    Variante
                                                </Label>
                                                <select
                                                    id="exit-variant"
                                                    className={selectClassName}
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
                                                                    stock.product_article_number
                                                                }{' '}
                                                                —{' '}
                                                                {
                                                                    stock.product_designation
                                                                }{' '}
                                                                {stock.color} ·{' '}
                                                                {stock.size} (
                                                                {stock.quantity}{' '}
                                                                disponible(s))
                                                            </option>
                                                        ),
                                                    )}
                                                </select>

                                                {selectedStock && (
                                                    <>
                                                        <input
                                                            type="hidden"
                                                            name="color_id"
                                                            value={
                                                                selectedStock.color_id
                                                            }
                                                        />
                                                        <input
                                                            type="hidden"
                                                            name="size_id"
                                                            value={
                                                                selectedStock.size_id
                                                            }
                                                        />
                                                    </>
                                                )}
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
                                                    max={
                                                        selectedStock?.quantity
                                                    }
                                                    step="1"
                                                    required
                                                />
                                                <p className="text-xs text-muted-foreground">
                                                    Disponible :{' '}
                                                    {selectedStock?.quantity ??
                                                        0}{' '}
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
                                                    className={`${selectClassName} h-auto py-2`}
                                                />
                                                <InputError
                                                    message={errors.reason}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                className="w-full"
                                                disabled={
                                                    processing || !selectedStock
                                                }
                                            >
                                                <ArrowUpFromLine />
                                                Enregistrer la sortie
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="py-6 text-center text-sm text-muted-foreground">
                                    Aucune variante disponible pour effectuer
                                    une sortie de stock.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <History className="size-5" />
                            Historique des mouvements
                        </CardTitle>
                    </CardHeader>

                    <CardContent>
                        {movements.data.length > 0 ? (
                            <>
                                <div className="space-y-3">
                                    {movements.data.map((movement) => (
                                        <div
                                            key={movement.id}
                                            className="flex flex-col gap-3 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="space-y-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Badge
                                                        variant={
                                                            movement.type ===
                                                            'entry'
                                                                ? 'secondary'
                                                                : 'destructive'
                                                        }
                                                    >
                                                        {movement.type ===
                                                        'entry'
                                                            ? 'Entrée'
                                                            : 'Sortie'}
                                                    </Badge>
                                                    <span className="font-medium">
                                                        {movement.product} ·{' '}
                                                        {movement.color} ·{' '}
                                                        {movement.size}
                                                    </span>
                                                </div>

                                                <p className="text-xs text-muted-foreground">
                                                    {formatDate(
                                                        movement.created_at,
                                                    )}
                                                    {movement.user
                                                        ? ` · ${movement.user}`
                                                        : ''}
                                                </p>

                                                {movement.reason && (
                                                    <p className="text-sm text-muted-foreground">
                                                        {movement.reason}
                                                    </p>
                                                )}
                                            </div>

                                            <div className="flex items-center gap-4 sm:text-right">
                                                <div>
                                                    <p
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
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {
                                                            movement.quantity_before
                                                        }{' '}
                                                        →{' '}
                                                        {
                                                            movement.quantity_after
                                                        }
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                                    <p className="text-sm text-muted-foreground">
                                        {movements.total} mouvement(s) · Page{' '}
                                        {movements.current_page} sur{' '}
                                        {movements.last_page}
                                    </p>

                                    <div className="flex flex-wrap gap-1">
                                        {movements.links.map((link, index) =>
                                            link.url ? (
                                                <Button
                                                    key={index}
                                                    variant={
                                                        link.active
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={link.url}>
                                                        <span>
                                                            {formatPaginationLabel(
                                                                link.label,
                                                            )}
                                                        </span>
                                                    </Link>
                                                </Button>
                                            ) : (
                                                <Button
                                                    key={index}
                                                    variant="outline"
                                                    size="sm"
                                                    disabled
                                                >
                                                    <span>
                                                        {formatPaginationLabel(
                                                            link.label,
                                                        )}
                                                    </span>
                                                </Button>
                                            ),
                                        )}
                                    </div>
                                </div>
                            </>
                        ) : (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Aucun mouvement enregistré pour ce carton.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

CartonsShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Cartons', href: '/cartons' },
        {
            title: `Carton ${props.carton.code}`,
            href: props.product
                ? `/products/${props.product.id}/cartons/${props.carton.id}`
                : `/cartons/${props.carton.id}`,
        },
    ],
});
