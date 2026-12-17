import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { ArrowDownToLine, ArrowLeft, ArrowUpFromLine } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type CatalogItem = {
    id: number;
    name: string;
};

type Carton = {
    id: number;
    code: string;
};

type Stock = {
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
    barcode: string;
    total_quantity: number;
};

type Props = {
    product: Product;
    cartons: Carton[];
    stocks: Stock[];
    colors: CatalogItem[];
    sizes: CatalogItem[];
};

export default function StockMovement({
    product,
    cartons,
    stocks,
    colors,
    sizes,
}: Props) {
    const [type, setType] = useState<'entry' | 'exit'>('entry');
    const [cartonId, setCartonId] = useState(String(cartons[0]?.id ?? ''));
    const [colorValue, setColorValue] = useState(
        colors.length > 0 ? String(colors[0].id) : 'new',
    );
    const [sizeValue, setSizeValue] = useState(
        sizes.length > 0 ? String(sizes[0].id) : 'new',
    );
    const [stockId, setStockId] = useState('');

    const cartonStocks = stocks.filter(
        (stock) => String(stock.carton_id) === cartonId,
    );

    const selectedStock =
        cartonStocks.find((stock) => String(stock.id) === stockId) ??
        cartonStocks[0];

    const changeCarton = (value: string) => {
        setCartonId(value);
        setStockId('');
    };

    return (
        <>
            <Head title={`Mouvement de stock - ${product.designation}`} />

            <div className="space-y-6">
                <div className="flex items-start gap-3">
                    <Button variant="outline" size="icon" asChild>
                        <Link href="/scanner">
                            <ArrowLeft />
                        </Link>
                    </Button>

                    <Heading
                        title={product.designation}
                        description={`Référence : ${product.article_number} · Code : ${product.barcode}`}
                    />
                </div>

                <Card>
                    <CardContent className="flex items-center justify-between py-5">
                        <div>
                            <p className="text-sm text-muted-foreground">
                                Stock total
                            </p>
                            <p className="text-3xl font-bold tabular-nums">
                                {product.total_quantity}
                            </p>
                        </div>

                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant={
                                    type === 'entry' ? 'default' : 'outline'
                                }
                                onClick={() => setType('entry')}
                            >
                                <ArrowDownToLine />
                                Entrée
                            </Button>

                            <Button
                                type="button"
                                variant={
                                    type === 'exit' ? 'destructive' : 'outline'
                                }
                                onClick={() => setType('exit')}
                            >
                                <ArrowUpFromLine />
                                Sortie
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                {cartons.length === 0 ? (
                    <Card>
                        <CardContent className="py-6 text-sm text-muted-foreground">
                            Aucun carton n'est disponible. Crée d'abord un
                            carton avant d'enregistrer un mouvement.
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {type === 'entry'
                                    ? 'Entrée de stock'
                                    : 'Sortie de stock'}
                            </CardTitle>
                        </CardHeader>

                        <CardContent>
                            <div className="mb-5 grid gap-2">
                                <Label htmlFor="movement-carton">Carton</Label>
                                <select
                                    id="movement-carton"
                                    value={cartonId}
                                    onChange={(event) =>
                                        changeCarton(event.target.value)
                                    }
                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                    required
                                >
                                    {cartons.map((carton) => (
                                        <option
                                            key={carton.id}
                                            value={carton.id}
                                        >
                                            {carton.code}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            {type === 'entry' ? (
                                <Form
                                    action={`/products/${product.id}/stock-movement`}
                                    method="post"
                                    className="space-y-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value={product.id}
                                            />
                                            <input
                                                type="hidden"
                                                name="carton_id"
                                                value={cartonId}
                                            />
                                            <input
                                                type="hidden"
                                                name="type"
                                                value="entry"
                                            />

                                            <div className="grid gap-2">
                                                <Label htmlFor="entry-color">
                                                    Couleur
                                                </Label>
                                                <select
                                                    id="entry-color"
                                                    value={colorValue}
                                                    onChange={(event) =>
                                                        setColorValue(
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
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

                                                {colorValue === 'new' ? (
                                                    <Input
                                                        name="new_color"
                                                        placeholder="Nom de la couleur"
                                                        required
                                                        maxLength={255}
                                                    />
                                                ) : (
                                                    <input
                                                        type="hidden"
                                                        name="color_id"
                                                        value={colorValue}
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
                                                    value={sizeValue}
                                                    onChange={(event) =>
                                                        setSizeValue(
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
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

                                                {sizeValue === 'new' ? (
                                                    <Input
                                                        name="new_size"
                                                        placeholder="Nom de la taille"
                                                        required
                                                        maxLength={255}
                                                    />
                                                ) : (
                                                    <input
                                                        type="hidden"
                                                        name="size_id"
                                                        value={sizeValue}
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
                                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                    placeholder="Ex. : Réception de marchandise"
                                                />
                                                <InputError
                                                    message={errors.reason}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                className="w-full"
                                                disabled={
                                                    processing || !cartonId
                                                }
                                            >
                                                <ArrowDownToLine />
                                                Enregistrer l'entrée
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : cartonStocks.length > 0 && selectedStock ? (
                                <Form
                                    action={`/products/${product.id}/stock-movement`}
                                    method="post"
                                    className="space-y-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value={product.id}
                                            />
                                            <input
                                                type="hidden"
                                                name="carton_id"
                                                value={cartonId}
                                            />
                                            <input
                                                type="hidden"
                                                name="type"
                                                value="exit"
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
                                                    Couleur et taille
                                                </Label>
                                                <select
                                                    id="exit-variant"
                                                    value={String(
                                                        selectedStock.id,
                                                    )}
                                                    onChange={(event) =>
                                                        setStockId(
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                                >
                                                    {cartonStocks.map(
                                                        (stock) => (
                                                            <option
                                                                key={stock.id}
                                                                value={stock.id}
                                                            >
                                                                {stock.color} ·{' '}
                                                                {stock.size}
                                                                {' — '}
                                                                {
                                                                    stock.quantity
                                                                }{' '}
                                                                disponible(s)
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
                                                    {selectedStock.quantity}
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
                                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                    placeholder="Ex. : Préparation d'une commande"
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
                                    Ce carton ne contient actuellement aucune
                                    variante de ce produit à retirer.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
