import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import ProductForm from '@/components/products/product-form';
import { index, update } from '@/routes/products';

type Product = {
    id: number;
    article_number: string;
    designation: string;
    description: string | null;
};

type Props = {
    product: Product;
};

export default function ProductsEdit({ product }: Props) {
    return (
        <>
            <Head title={`Modifier ${product.designation}`} />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Modifier le produit"
                    description={`Modification de ${product.article_number} — ${product.designation}`}
                />

                <ProductForm
                    form={update.form(product.id)}
                    product={product}
                    submitLabel="Enregistrer les modifications"
                />
            </div>
        </>
    );
}

ProductsEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Produits', href: index() },
        {
            title: props.product.designation,
            href: '#',
        },
        { title: 'Modifier', href: '#' },
    ],
});
