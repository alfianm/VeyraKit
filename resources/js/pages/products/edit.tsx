import { Head } from '@inertiajs/react';
import type { GeneratedSelectOptions } from '@/components/builder/generated-resource-form';
import ProductForm from '@/pages/products/form';
import type { Product } from '@/types/product';

type Props = {
    item: Product;
    selectOptions: GeneratedSelectOptions;
};

export default function EditProduct({ item, selectOptions }: Props) {
    return (
        <>
            <Head title={`Edit Product #${item.id}`} />
            <ProductForm
                item={item}
                title={`Edit Product #${item.id}`}
                description="Update this Product record."
                selectOptions={selectOptions}
            />
        </>
    );
}

EditProduct.layout = {
    breadcrumbs: [
        {
            title: 'Products',
            href: '/products',
        },
        {
            title: 'Edit Product',
            href: '/products',
        },
    ],
};
