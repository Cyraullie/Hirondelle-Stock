import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import ProductForm from '@/components/products/product-form';
import { store, index } from '@/routes/products';

export default function ProductsCreate() {
    return (
        <>
            <Head title="Nouveau produit" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Nouveau produit"
                    description="Enregistrez un nouveau produit dans le catalogue."
                />

                <ProductForm
                    form={store.form()}
                    submitLabel="Créer le produit"
                />
            </div>
        </>
    );
}

ProductsCreate.layout = {
    breadcrumbs: [
        { title: 'Produits', href: index() },
        { title: 'Nouveau produit', href: '#' },
    ],
};
