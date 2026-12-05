import { Form, Head, Link } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, create, show } from '@/routes/products';

type Product = {
    id: number;
    article_number: string;
    designation: string;
    description: string | null;
    cartons_count: number;
    total_quantity: number;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    products: {
        data: Product[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search: string;
    };
};

export default function ProductsIndex({ products, filters }: Props) {
    return (
        <>
            <Head title="Produits" />

            <div className="space-y-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <Heading
                        variant="small"
                        title="Produits"
                        description="Consultez et gérez les produits de votre stock."
                    />

                    <Button asChild>
                        <Link href={create()}>
                            <Plus />
                            Nouveau produit
                        </Link>
                    </Button>
                </div>

                <Form
                    {...index.form()}
                    className="flex flex-col gap-2 sm:flex-row"
                >
                    <div className="relative flex-1">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Rechercher par référence ou désignation..."
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="outline">
                        Rechercher
                    </Button>
                    {filters.search && (
                        <Button variant="ghost" asChild>
                            <Link href={index()}>Effacer</Link>
                        </Button>
                    )}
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
                                    <th className="px-4 py-3 text-right font-medium">
                                        Cartons
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Quantité totale
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Détail
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {products.data.map((product) => (
                                    <tr
                                        key={product.id}
                                        className="border-t transition-colors hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-mono">
                                            {product.article_number}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {product.designation}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {product.cartons_count}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Badge variant="secondary">
                                                {product.total_quantity}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={show(product.id)}>
                                                    Consulter
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}

                                {products.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-12 text-center text-muted-foreground"
                                        >
                                            {filters.search
                                                ? 'Aucun produit ne correspond à cette recherche.'
                                                : 'Aucun produit enregistré pour le moment.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <p className="text-sm text-muted-foreground">
                        {products.from ?? 0} à {products.to ?? 0} sur{' '}
                        {products.total} produit(s)
                    </p>

                    <div className="flex flex-wrap gap-1">
                        {products.links.map((link, index) => (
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
                </div>
            </div>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Produits', href: index() }],
};
