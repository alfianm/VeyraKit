import { GeneratedResourceForm } from '@/components/builder/generated-resource-form';
import type { GeneratedSelectOptions } from '@/components/builder/generated-resource-form';
import type { Product } from '@/types/product';

type Props = {
    item?: Product;
    title: string;
    description: string;
    selectOptions: GeneratedSelectOptions;
};

const fields = [
    {
        "name": "name",
        "label": "Nama Produk",
        "type": "string",
        "inList": true,
        "inForm": true,
        "required": true,
        "relationName": null,
        "options": null
    }
];

export default function ProductForm({
    item,
    title,
    description,
    selectOptions,
}: Props) {
    return (
        <GeneratedResourceForm
            item={item}
            title={title}
            description={description}
            routePrefix="products"
            indexLabel="Products"
            submitLabel={item ? 'Save changes' : 'Create Product'}
            fields={fields}
            selectOptions={selectOptions}
        />
    );
}
