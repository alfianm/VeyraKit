import { Head } from '@inertiajs/react';
import type { GeneratedSelectOptions } from '@/components/builder/generated-resource-form';
import ProductForm from '@/pages/products/form';

type Props = {
    selectOptions: GeneratedSelectOptions;
};

export default function CreateProduct({ selectOptions }: Props) {
    return (
        <>
            <Head title="Create Product" />
            <ProductForm
                title="Create Product"
                description="Create a new Product record."
                selectOptions={selectOptions}
            />
        </>
    );
}

CreateProduct.layout = {
    breadcrumbs: [
        {
            title: 'Products',
            href: '/products',
        },
        {
            title: 'Create Product',
            href: '/products/create',
        },
    ],
};
