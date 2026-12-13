import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ProductFormProps = {
    form: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    product?: {
        article_number: string;
        designation: string;
        description: string | null;
    };
    submitLabel: string;
};

export default function ProductForm({
    form,
    product,
    submitLabel,
}: ProductFormProps) {
    return (
        <Form {...form} className="max-w-2xl space-y-6">
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="article_number">
                            Référence fournisseur
                        </Label>
                        <Input
                            id="article_number"
                            name="article_number"
                            defaultValue={product?.article_number ?? ''}
                            placeholder="Ex. : 001234"
                            required
                            maxLength={255}
                        />
                        <InputError message={errors.article_number} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="designation">Désignation</Label>
                        <Input
                            id="designation"
                            name="designation"
                            defaultValue={product?.designation ?? ''}
                            placeholder="Ex. : T-shirt manches courtes"
                            required
                            maxLength={255}
                        />
                        <InputError message={errors.designation} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">Description</Label>
                        <textarea
                            id="description"
                            name="description"
                            defaultValue={product?.description ?? ''}
                            placeholder="Description facultative du produit..."
                            rows={5}
                            maxLength={10000}
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError message={errors.description} />
                    </div>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Enregistrement...' : submitLabel}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
