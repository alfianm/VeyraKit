import { Form, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { GeneratedField } from '@/components/builder/generated-resource-index';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type GeneratedSelectOptions = Record<
    string,
    Array<{ value: string; label: string }>
>;

type GeneratedItem = {
    id: number;
    [key: string]: unknown;
};

type Props = {
    item?: GeneratedItem;
    title: string;
    description: string;
    routePrefix: string;
    indexLabel: string;
    submitLabel: string;
    fields: GeneratedField[];
    selectOptions: GeneratedSelectOptions;
};

function inputType(field: GeneratedField): string {
    if (field.type === 'integer' || field.type === 'decimal') {
        return 'number';
    }

    if (field.type === 'date') {
        return 'date';
    }

    if (field.type === 'datetime') {
        return 'datetime-local';
    }

    return 'text';
}

function defaultValue(item: GeneratedItem | undefined, field: GeneratedField) {
    const value = item?.[field.name];

    if (value === null || value === undefined) {
        return '';
    }

    return String(value);
}

export function GeneratedResourceForm({
    item,
    title,
    description,
    routePrefix,
    indexLabel,
    submitLabel,
    fields,
    selectOptions,
}: Props) {
    const isEditing = Boolean(item);
    const action = isEditing ? `/${routePrefix}/${item?.id}` : `/${routePrefix}`;
    const method = isEditing ? 'patch' : 'post';

    return (
        <div className="p-4 sm:p-6 lg:p-8">
            <div className="admin-card space-y-6 rounded-2xl p-6 sm:p-8">
                <div>
                    <Link
                        href={`/${routePrefix}`}
                        className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to {indexLabel}
                    </Link>
                    <h1 className="mt-4 text-3xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                </div>

                <Form action={action} method={method} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 md:grid-cols-2">
                                {fields
                                    .filter((field) => field.inForm)
                                    .map((field) => {
                                        const error = errors[field.name];

                                        if (field.type === 'boolean') {
                                            return (
                                                <label
                                                    key={field.name}
                                                    className="admin-panel flex items-start gap-3 rounded-xl p-4"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name={field.name}
                                                        value="0"
                                                    />
                                                    <input
                                                        type="checkbox"
                                                        name={field.name}
                                                        value="1"
                                                        defaultChecked={Boolean(
                                                            item?.[field.name],
                                                        )}
                                                        className="mt-1 size-4 rounded border-border text-primary focus:ring-primary"
                                                    />
                                                    <span>
                                                        <span className="block text-sm font-medium">
                                                            {field.label}
                                                        </span>
                                                        <InputError
                                                            message={error}
                                                        />
                                                    </span>
                                                </label>
                                            );
                                        }

                                        if (
                                            field.type === 'text' ||
                                            field.type === 'rich_text'
                                        ) {
                                            return (
                                                <div
                                                    key={field.name}
                                                    className="grid gap-2 md:col-span-2"
                                                >
                                                    <Label
                                                        htmlFor={field.name}
                                                    >
                                                        {field.label}
                                                    </Label>
                                                    <textarea
                                                        id={field.name}
                                                        name={field.name}
                                                        defaultValue={defaultValue(
                                                            item,
                                                            field,
                                                        )}
                                                        required={
                                                            field.required
                                                        }
                                                        className="min-h-32 rounded-xl border border-input bg-background px-3 py-2 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                    />
                                                    <InputError
                                                        message={error}
                                                    />
                                                </div>
                                            );
                                        }

                                        if (
                                            field.type === 'select' ||
                                            field.type ===
                                                'relation_belongs_to'
                                        ) {
                                            const options =
                                                field.type === 'select'
                                                    ? (field.options ?? [])
                                                    : (selectOptions[
                                                          field.name
                                                      ] ?? []);

                                            return (
                                                <div
                                                    key={field.name}
                                                    className="grid gap-2"
                                                >
                                                    <Label
                                                        htmlFor={field.name}
                                                    >
                                                        {field.label}
                                                    </Label>
                                                    <select
                                                        id={field.name}
                                                        name={field.name}
                                                        defaultValue={defaultValue(
                                                            item,
                                                            field,
                                                        )}
                                                        required={
                                                            field.required
                                                        }
                                                        className="h-11 rounded-xl border border-input bg-background px-3 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                    >
                                                        <option value="">
                                                            Select {field.label}
                                                        </option>
                                                        {options.map(
                                                            (option) => (
                                                                <option
                                                                    key={
                                                                        option.value
                                                                    }
                                                                    value={
                                                                        option.value
                                                                    }
                                                                >
                                                                    {
                                                                        option.label
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                    <InputError
                                                        message={error}
                                                    />
                                                </div>
                                            );
                                        }

                                        return (
                                            <div
                                                key={field.name}
                                                className="grid gap-2"
                                            >
                                                <Label htmlFor={field.name}>
                                                    {field.label}
                                                </Label>
                                                <Input
                                                    id={field.name}
                                                    name={field.name}
                                                    type={inputType(field)}
                                                    step={
                                                        field.type ===
                                                        'decimal'
                                                            ? '0.01'
                                                            : undefined
                                                    }
                                                    defaultValue={defaultValue(
                                                        item,
                                                        field,
                                                    )}
                                                    required={field.required}
                                                />
                                                <InputError message={error} />
                                            </div>
                                        );
                                    })}
                            </div>

                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <Button type="submit" disabled={processing}>
                                    {submitLabel}
                                </Button>
                                <Link
                                    href={`/${routePrefix}`}
                                    className="inline-flex items-center justify-center rounded-lg border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground"
                                >
                                    Cancel
                                </Link>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </div>
    );
}
