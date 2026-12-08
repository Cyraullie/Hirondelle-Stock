import { Form, Head, Link } from '@inertiajs/react';
import { ClipboardList, Search } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/inventory';

type Stock = {
    id: number;
    quantity: number;
    product_id: number;
    article_number: string;
    designation: string;
    carton_id: number;
    carton_code: string;
    color: string;
    size: string;
};

type Option = {
    id: number;
    name?: string;
    article_number?: string;
    designation?: string;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    stocks: {
        data: Stock[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    totalQuantity: number;
    filters: {
        search: string;
        product_id: number | null;
        color_id: number | null;
        size_id: number | null;
    };
    products: Option[];
    colors: Option[];
    sizes: Option[];
};

function paginationLabel(label: string): string {
    return label
        .replaceAll('&laquo;', '«')
        .replaceAll('&raquo;', '»')
        .replaceAll('&amp;', '&');
}

export default function InventoryIndex({
    stocks,
    totalQuantity,
    filters,
    products,
    colors,
    sizes,
}: Props) {
    const hasFilters =
        filters.search !== '' ||
        filters.product_id !== null ||
        filters.color_id !== null ||
        filters.size_id !== null;

    return (
        <>
            <Head title="Inventaire" />

            <div className="space-y-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <Heading
                        variant="small"
                        title="Inventaire global"
                        description="Consultez toutes les quantités disponibles dans votre stock."
                    />

                    <div className="flex items-center gap-2 rounded-lg border bg-card px-4 py-3">
                        <ClipboardList className="h-5 w-5 text-muted-foreground" />
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Quantité totale filtrée
                            </p>
                            <p className="text-xl font-semibold tabular-nums">
                                {totalQuantity.toLocaleString('fr-CH')}
                            </p>
                        </div>
                    </div>
                </div>

                <Form
                    {...index.form()}
                    className="space-y-3 rounded-lg border p-4"
                >
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Référence, désignation ou carton..."
                            className="pl-9"
                        />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <select
                            name="product_id"
                            defaultValue={filters.product_id ?? ''}
                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">Tous les produits</option>
                            {products.map((product) => (
                                <option key={product.id} value={product.id}>
                                    {product.article_number} —{' '}
                                    {product.designation}
                                </option>
                            ))}
                        </select>

                        <select
                            name="color_id"
                            defaultValue={filters.color_id ?? ''}
                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">Toutes les couleurs</option>
                            {colors.map((color) => (
                                <option key={color.id} value={color.id}>
                                    {color.name}
                                </option>
                            ))}
                        </select>

                        <select
                            name="size_id"
                            defaultValue={filters.size_id ?? ''}
                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">Toutes les tailles</option>
                            {sizes.map((size) => (
                                <option key={size.id} value={size.id}>
                                    {size.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button type="submit">
                            <Search />
                            Filtrer
                        </Button>

                        {hasFilters && (
                            <Button variant="outline" asChild>
                                <Link href={index()}>Effacer les filtres</Link>
                            </Button>
                        )}
                    </div>
                </Form>

                <div className="overflow-hidden rounded-lg border">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Référence
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Désignation
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Carton
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Couleur
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Taille
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Quantité
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                {stocks.data.map((stock) => (
                                    <tr
                                        key={stock.id}
                                        className="border-t transition-colors hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-mono">
                                            {stock.article_number}
                                        </td>

                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={`/products/${stock.product_id}`}
                                                className="hover:underline"
                                            >
                                                {stock.designation}
                                            </Link>
                                        </td>

                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/products/${stock.product_id}/cartons/${stock.carton_id}`}
                                                className="font-medium text-primary hover:underline"
                                            >
                                                {stock.carton_code}
                                            </Link>
                                        </td>

                                        <td className="px-4 py-3">
                                            {stock.color}
                                        </td>

                                        <td className="px-4 py-3">
                                            {stock.size}
                                        </td>

                                        <td className="px-4 py-3 text-right">
                                            <Badge variant="secondary">
                                                {stock.quantity}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}

                                {stocks.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-12 text-center text-muted-foreground"
                                        >
                                            {hasFilters
                                                ? 'Aucun stock ne correspond aux filtres sélectionnés.'
                                                : 'Aucun stock disponible pour le moment.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <p className="text-sm text-muted-foreground">
                        {stocks.from ?? 0} à {stocks.to ?? 0} sur {stocks.total}{' '}
                        ligne(s) de stock
                    </p>

                    <div className="flex flex-wrap gap-1">
                        {stocks.links.map((link, index) => (
                            <Button
                                key={index}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={!link.url}
                                asChild={Boolean(link.url)}
                            >
                                {link.url ? (
                                    <Link href={link.url}>
                                        {paginationLabel(link.label)}
                                    </Link>
                                ) : (
                                    <span>{paginationLabel(link.label)}</span>
                                )}
                            </Button>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

InventoryIndex.layout = {
    breadcrumbs: [{ title: 'Inventaire', href: index() }],
};
