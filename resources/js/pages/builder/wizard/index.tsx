import type { FormDataConvertible } from '@inertiajs/core';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Check,
    Database,
    ListChecks,
    Menu,
    Plus,
    Settings2,
    ShieldCheck,
    Trash2,
    WandSparkles,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { AdminPageHeader } from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    BuilderFieldDefinition,
    BuilderModelOption,
    BuilderOption,
    BuilderResourceDefinition,
} from '@/types';

type Props = {
    fieldTypes: BuilderOption[];
    menuParents: BuilderOption[];
    roleOptions: BuilderOption[];
    modelOptions: BuilderModelOption[];
    builderResources: BuilderModelOption[];
    resourceDefinition?: BuilderResourceDefinition;
};

const steps = [
    { label: 'Info', icon: Settings2 },
    { label: 'Fields', icon: Database },
    { label: 'Relations', icon: ListChecks },
    { label: 'Menu', icon: Menu },
    { label: 'Permissions', icon: ShieldCheck },
    { label: 'Review', icon: Check },
];

function slug(value: string): string {
    return value
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
}

function snake(value: string): string {
    return slug(value).replace(/-/g, '_');
}

function plural(value: string): string {
    if (!value) {
        return '';
    }

    return value.endsWith('s') ? value : `${value}s`;
}

function defaultField(order: number): BuilderFieldDefinition {
    return {
        name: '',
        label: '',
        type: 'string',
        config: {
            length: 255,
        },
        validation: {
            required: true,
            unique: false,
            min: null,
            max: 255,
            regex: null,
            custom_rules: [],
        },
        flags: {
            in_list: true,
            in_form: true,
            in_detail: true,
            searchable: true,
            sortable: true,
            nullable: false,
            indexed: false,
        },
        order,
    };
}

function defaultDefinition(): BuilderResourceDefinition {
    return {
        resource: {
            name: '',
            display_name: '',
            plural_display_name: '',
            table_name: '',
            route_prefix: '',
            icon: 'Table2',
            options: {
                soft_delete: false,
                timestamps: true,
            },
        },
        fields: [defaultField(0)],
        relations: [],
        menu: {
            parent_id: '',
            label: '',
            icon: 'Table2',
            order: 100,
        },
        permissions: {
            roles: ['admin'],
        },
    };
}

function configString(
    field: BuilderFieldDefinition,
    key: string,
    fallback = '',
): string {
    const value = field.config[key];

    return typeof value === 'string' || typeof value === 'number'
        ? String(value)
        : fallback;
}

function optionsToText(field: BuilderFieldDefinition): string {
    const options = field.config.options;

    if (!Array.isArray(options)) {
        return '';
    }

    return options
        .map((option) => {
            if (
                option &&
                typeof option === 'object' &&
                'value' in option &&
                'label' in option
            ) {
                return `${String(option.value)}:${String(option.label)}`;
            }

            return '';
        })
        .filter(Boolean)
        .join('\n');
}

function parseOptions(value: string) {
    return value
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean)
        .map((line) => {
            const [optionValue, ...labelParts] = line.split(':');
            const label = labelParts.join(':').trim() || optionValue.trim();

            return {
                value: optionValue.trim(),
                label,
            };
        });
}

export default function BuilderWizard({
    fieldTypes,
    menuParents,
    roleOptions,
    modelOptions,
    builderResources,
    resourceDefinition,
}: Props) {
    const [step, setStep] = useState(0);
    const [definition, setDefinition] = useState<BuilderResourceDefinition>(
        resourceDefinition ?? defaultDefinition(),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const relationTargets = useMemo(
        () => [...builderResources, ...modelOptions],
        [builderResources, modelOptions],
    );

    function updateField(
        index: number,
        updater: (field: BuilderFieldDefinition) => BuilderFieldDefinition,
    ) {
        setDefinition((current) => ({
            ...current,
            fields: current.fields.map((field, fieldIndex) =>
                fieldIndex === index ? updater(field) : field,
            ),
        }));
    }

    function updateDisplayName(value: string) {
        const resourceName = snake(value);
        const pluralName = plural(value);

        setDefinition((current) => ({
            ...current,
            resource: {
                ...current.resource,
                display_name: value,
                plural_display_name: pluralName,
                name: resourceName,
                table_name: plural(resourceName),
                route_prefix: plural(slug(value)),
            },
            menu: {
                ...current.menu,
                label: pluralName,
            },
        }));
    }

    function setRelationTarget(index: number, targetClass: string) {
        const target = relationTargets.find(
            (option) => option.model_class === targetClass,
        );

        updateField(index, (field) => ({
            ...field,
            config: {
                ...field.config,
                related_resource_id: target?.id ?? null,
                related_model_class: target?.model_class ?? '',
                related_table: target?.table_name ?? '',
                display_field: target?.display_fields[0] ?? 'id',
                relation_name:
                    configString(field, 'relation_name') ||
                    field.name.replace(/_id$/, ''),
            },
            flags: {
                ...field.flags,
                indexed: true,
            },
        }));
    }

    function submit() {
        const payload: Record<string, FormDataConvertible> = {
            resource: definition.resource as unknown as FormDataConvertible,
            fields: definition.fields as unknown as FormDataConvertible,
            relations: definition.relations as unknown as FormDataConvertible,
            menu: definition.menu as unknown as FormDataConvertible,
            permissions: definition.permissions as unknown as FormDataConvertible,
        };

        setErrors({});
        router.post('/builder/generate', payload, {
            preserveScroll: true,
            onError: (pageErrors) =>
                setErrors(pageErrors as Record<string, string>),
        });
    }

    const relationFields = definition.fields.filter(
        (field) => field.type === 'relation_belongs_to',
    );

    return (
        <>
            <Head title="New Builder Resource" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="CRUD Builder"
                    title="New Resource"
                    description="Define a resource once, then generate the Laravel and Inertia files for it."
                    action={
                        <Button asChild variant="outline">
                            <Link href="/builder">
                                <ArrowLeft className="size-4" />
                                Back
                            </Link>
                        </Button>
                    }
                />

                <section className="admin-card rounded-2xl p-4">
                    <div className="grid gap-2 md:grid-cols-6">
                        {steps.map(({ label, icon: Icon }, index) => (
                            <button
                                key={label}
                                type="button"
                                onClick={() => setStep(index)}
                                className={`flex items-center gap-2 rounded-xl px-3 py-2 text-left text-sm font-medium transition ${
                                    step === index
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-secondary text-secondary-foreground hover:bg-secondary/80'
                                }`}
                            >
                                <Icon className="size-4" />
                                {label}
                            </button>
                        ))}
                    </div>
                </section>

                <section className="admin-card rounded-2xl p-6">
                    {step === 0 && (
                        <div className="grid gap-6 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="display_name">
                                    Display name
                                </Label>
                                <Input
                                    id="display_name"
                                    value={definition.resource.display_name}
                                    onChange={(event) =>
                                        updateDisplayName(event.target.value)
                                    }
                                    placeholder="Product"
                                />
                                <InputError
                                    message={errors['resource.display_name']}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="plural_display_name">
                                    Plural display name
                                </Label>
                                <Input
                                    id="plural_display_name"
                                    value={
                                        definition.resource.plural_display_name
                                    }
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            resource: {
                                                ...current.resource,
                                                plural_display_name:
                                                    event.target.value,
                                            },
                                            menu: {
                                                ...current.menu,
                                                label: event.target.value,
                                            },
                                        }))
                                    }
                                    placeholder="Products"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="table_name">Table name</Label>
                                <Input
                                    id="table_name"
                                    value={definition.resource.table_name}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            resource: {
                                                ...current.resource,
                                                table_name: snake(
                                                    event.target.value,
                                                ),
                                            },
                                        }))
                                    }
                                    placeholder="products"
                                />
                                <InputError
                                    message={errors['resource.table_name']}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="route_prefix">
                                    URL prefix
                                </Label>
                                <Input
                                    id="route_prefix"
                                    value={definition.resource.route_prefix}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            resource: {
                                                ...current.resource,
                                                route_prefix: slug(
                                                    event.target.value,
                                                ),
                                            },
                                        }))
                                    }
                                    placeholder="products"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="icon">Lucide icon</Label>
                                <Input
                                    id="icon"
                                    value={definition.resource.icon}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            resource: {
                                                ...current.resource,
                                                icon: event.target.value,
                                            },
                                            menu: {
                                                ...current.menu,
                                                icon: event.target.value,
                                            },
                                        }))
                                    }
                                    placeholder="Package"
                                />
                            </div>
                            <div className="grid gap-3">
                                <Label>Options</Label>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={
                                            definition.resource.options
                                                .soft_delete
                                        }
                                        onChange={(event) =>
                                            setDefinition((current) => ({
                                                ...current,
                                                resource: {
                                                    ...current.resource,
                                                    options: {
                                                        ...current.resource
                                                            .options,
                                                        soft_delete:
                                                            event.target
                                                                .checked,
                                                    },
                                                },
                                            }))
                                        }
                                    />
                                    Soft delete
                                </label>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={
                                            definition.resource.options
                                                .timestamps
                                        }
                                        onChange={(event) =>
                                            setDefinition((current) => ({
                                                ...current,
                                                resource: {
                                                    ...current.resource,
                                                    options: {
                                                        ...current.resource
                                                            .options,
                                                        timestamps:
                                                            event.target
                                                                .checked,
                                                    },
                                                },
                                            }))
                                        }
                                    />
                                    Timestamps
                                </label>
                            </div>
                        </div>
                    )}

                    {step === 1 && (
                        <div className="space-y-4">
                            {definition.fields.map((field, index) => (
                                <div
                                    key={index}
                                    className="admin-panel rounded-xl p-4"
                                >
                                    <div className="grid gap-4 lg:grid-cols-[1fr_1fr_12rem_auto]">
                                        <div className="grid gap-2">
                                            <Label>Column name</Label>
                                            <Input
                                                value={field.name}
                                                onChange={(event) =>
                                                    updateField(
                                                        index,
                                                        (current) => ({
                                                            ...current,
                                                            name: snake(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        }),
                                                    )
                                                }
                                                placeholder="name"
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Label</Label>
                                            <Input
                                                value={field.label}
                                                onChange={(event) =>
                                                    updateField(
                                                        index,
                                                        (current) => ({
                                                            ...current,
                                                            label: event.target
                                                                .value,
                                                        }),
                                                    )
                                                }
                                                placeholder="Name"
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Type</Label>
                                            <select
                                                value={field.type}
                                                onChange={(event) =>
                                                    updateField(
                                                        index,
                                                        (current) => ({
                                                            ...current,
                                                            type: event.target
                                                                .value,
                                                        }),
                                                    )
                                                }
                                                className="h-10 rounded-xl border border-input bg-background px-3 text-sm"
                                            >
                                                {fieldTypes.map((type) => (
                                                    <option
                                                        key={type.value}
                                                        value={type.value}
                                                    >
                                                        {type.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="flex items-end justify-end">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    setDefinition(
                                                        (current) => ({
                                                            ...current,
                                                            fields:
                                                                current.fields.filter(
                                                                    (
                                                                        _,
                                                                        fieldIndex,
                                                                    ) =>
                                                                        fieldIndex !==
                                                                        index,
                                                                ),
                                                        }),
                                                    )
                                                }
                                                disabled={
                                                    definition.fields.length ===
                                                    1
                                                }
                                            >
                                                <Trash2 className="size-4" />
                                                Remove
                                            </Button>
                                        </div>
                                    </div>

                                    <div className="mt-4 grid gap-3 md:grid-cols-4">
                                        {[
                                            ['required', 'Required'],
                                            ['unique', 'Unique'],
                                            ['searchable', 'Search'],
                                            ['in_list', 'List'],
                                            ['in_form', 'Form'],
                                            ['indexed', 'Index'],
                                        ].map(([key, label]) => (
                                            <label
                                                key={key}
                                                className="flex items-center gap-2 text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={
                                                        key in field.validation
                                                            ? Boolean(
                                                                  field
                                                                      .validation[
                                                                      key as keyof typeof field.validation
                                                                  ],
                                                              )
                                                            : Boolean(
                                                                  field.flags[
                                                                      key as keyof typeof field.flags
                                                                  ],
                                                              )
                                                    }
                                                    onChange={(event) =>
                                                        updateField(
                                                            index,
                                                            (current) =>
                                                                key in
                                                                current.validation
                                                                    ? {
                                                                          ...current,
                                                                          validation:
                                                                              {
                                                                                  ...current.validation,
                                                                                  [key]: event
                                                                                      .target
                                                                                      .checked,
                                                                              },
                                                                          flags: {
                                                                              ...current.flags,
                                                                              nullable:
                                                                                  key ===
                                                                                  'required'
                                                                                      ? !event
                                                                                            .target
                                                                                            .checked
                                                                                      : current
                                                                                            .flags
                                                                                            .nullable,
                                                                          },
                                                                      }
                                                                    : {
                                                                          ...current,
                                                                          flags: {
                                                                              ...current.flags,
                                                                              [key]: event
                                                                                  .target
                                                                                  .checked,
                                                                          },
                                                                      },
                                                        )
                                                    }
                                                />
                                                {label}
                                            </label>
                                        ))}
                                    </div>

                                    {field.type === 'string' && (
                                        <div className="mt-4 grid gap-2 md:max-w-xs">
                                            <Label>Length</Label>
                                            <Input
                                                type="number"
                                                value={configString(
                                                    field,
                                                    'length',
                                                    '255',
                                                )}
                                                onChange={(event) =>
                                                    updateField(
                                                        index,
                                                        (current) => ({
                                                            ...current,
                                                            config: {
                                                                ...current.config,
                                                                length: Number(
                                                                    event.target
                                                                        .value,
                                                                ),
                                                            },
                                                            validation: {
                                                                ...current.validation,
                                                                max: Number(
                                                                    event.target
                                                                        .value,
                                                                ),
                                                            },
                                                        }),
                                                    )
                                                }
                                            />
                                        </div>
                                    )}

                                    {field.type === 'decimal' && (
                                        <div className="mt-4 grid gap-4 md:grid-cols-2">
                                            <div className="grid gap-2">
                                                <Label>Precision</Label>
                                                <Input
                                                    type="number"
                                                    value={configString(
                                                        field,
                                                        'precision',
                                                        '10',
                                                    )}
                                                    onChange={(event) =>
                                                        updateField(
                                                            index,
                                                            (current) => ({
                                                                ...current,
                                                                config: {
                                                                    ...current.config,
                                                                    precision:
                                                                        Number(
                                                                            event
                                                                                .target
                                                                                .value,
                                                                        ),
                                                                },
                                                            }),
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Scale</Label>
                                                <Input
                                                    type="number"
                                                    value={configString(
                                                        field,
                                                        'scale',
                                                        '2',
                                                    )}
                                                    onChange={(event) =>
                                                        updateField(
                                                            index,
                                                            (current) => ({
                                                                ...current,
                                                                config: {
                                                                    ...current.config,
                                                                    scale: Number(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    ),
                                                                },
                                                            }),
                                                        )
                                                    }
                                                />
                                            </div>
                                        </div>
                                    )}

                                    {field.type === 'select' && (
                                        <div className="mt-4 grid gap-2">
                                            <Label>Options</Label>
                                            <textarea
                                                value={optionsToText(field)}
                                                onChange={(event) =>
                                                    updateField(
                                                        index,
                                                        (current) => ({
                                                            ...current,
                                                            config: {
                                                                ...current.config,
                                                                options:
                                                                    parseOptions(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    ),
                                                            },
                                                        }),
                                                    )
                                                }
                                                placeholder="draft:Draft&#10;published:Published"
                                                className="min-h-24 rounded-xl border border-input bg-background px-3 py-2 text-sm"
                                            />
                                        </div>
                                    )}

                                    {field.type === 'relation_belongs_to' && (
                                        <div className="mt-4 grid gap-4 md:grid-cols-3">
                                            <div className="grid gap-2">
                                                <Label>Target model</Label>
                                                <select
                                                    value={configString(
                                                        field,
                                                        'related_model_class',
                                                    )}
                                                    onChange={(event) =>
                                                        setRelationTarget(
                                                            index,
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-10 rounded-xl border border-input bg-background px-3 text-sm"
                                                >
                                                    <option value="">
                                                        Select model
                                                    </option>
                                                    {relationTargets.map(
                                                        (target) => (
                                                            <option
                                                                key={`${target.model_class}-${target.table_name}`}
                                                                value={
                                                                    target.model_class
                                                                }
                                                            >
                                                                {target.label} (
                                                                {
                                                                    target.table_name
                                                                }
                                                                )
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Display field</Label>
                                                <Input
                                                    value={configString(
                                                        field,
                                                        'display_field',
                                                        'name',
                                                    )}
                                                    onChange={(event) =>
                                                        updateField(
                                                            index,
                                                            (current) => ({
                                                                ...current,
                                                                config: {
                                                                    ...current.config,
                                                                    display_field:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                },
                                                            }),
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Relation name</Label>
                                                <Input
                                                    value={configString(
                                                        field,
                                                        'relation_name',
                                                        field.name.replace(
                                                            /_id$/,
                                                            '',
                                                        ),
                                                    )}
                                                    onChange={(event) =>
                                                        updateField(
                                                            index,
                                                            (current) => ({
                                                                ...current,
                                                                config: {
                                                                    ...current.config,
                                                                    relation_name:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                },
                                                            }),
                                                        )
                                                    }
                                                />
                                            </div>
                                        </div>
                                    )}
                                </div>
                            ))}

                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    setDefinition((current) => ({
                                        ...current,
                                        fields: [
                                            ...current.fields,
                                            defaultField(
                                                current.fields.length,
                                            ),
                                        ],
                                    }))
                                }
                            >
                                <Plus className="size-4" />
                                Add field
                            </Button>
                            <InputError message={errors.fields} />
                        </div>
                    )}

                    {step === 2 && (
                        <div className="space-y-4">
                            {relationFields.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Add a belongs-to field in the Fields step to
                                    configure a relation.
                                </p>
                            ) : (
                                relationFields.map((field) => (
                                    <div
                                        key={field.name}
                                        className="admin-panel rounded-xl p-4"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge>{field.label}</Badge>
                                            <span className="text-sm text-muted-foreground">
                                                {configString(
                                                    field,
                                                    'related_model_class',
                                                    'No target selected',
                                                )}
                                            </span>
                                        </div>
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            Foreign key: {field.name}; table:{' '}
                                            {configString(
                                                field,
                                                'related_table',
                                                '-',
                                            )}
                                        </p>
                                    </div>
                                ))
                            )}
                        </div>
                    )}

                    {step === 3 && (
                        <div className="grid gap-6 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Parent group</Label>
                                <select
                                    value={definition.menu.parent_id}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            menu: {
                                                ...current.menu,
                                                parent_id: event.target.value,
                                            },
                                        }))
                                    }
                                    className="h-10 rounded-xl border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">No parent</option>
                                    {menuParents.map((parent) => (
                                        <option
                                            key={parent.value}
                                            value={parent.value}
                                        >
                                            {parent.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Menu label</Label>
                                <Input
                                    value={definition.menu.label}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            menu: {
                                                ...current.menu,
                                                label: event.target.value,
                                            },
                                        }))
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Icon</Label>
                                <Input
                                    value={definition.menu.icon}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            menu: {
                                                ...current.menu,
                                                icon: event.target.value,
                                            },
                                        }))
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Order</Label>
                                <Input
                                    type="number"
                                    value={definition.menu.order}
                                    onChange={(event) =>
                                        setDefinition((current) => ({
                                            ...current,
                                            menu: {
                                                ...current.menu,
                                                order: Number(
                                                    event.target.value,
                                                ),
                                            },
                                        }))
                                    }
                                />
                            </div>
                        </div>
                    )}

                    {step === 4 && (
                        <div className="space-y-3">
                            {roleOptions.map((role) => (
                                <label
                                    key={role.value}
                                    className="admin-panel flex items-center gap-3 rounded-xl p-4 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={definition.permissions.roles.includes(
                                            role.value,
                                        )}
                                        onChange={(event) =>
                                            setDefinition((current) => ({
                                                ...current,
                                                permissions: {
                                                    roles: event.target.checked
                                                        ? [
                                                              ...current
                                                                  .permissions
                                                                  .roles,
                                                              role.value,
                                                          ]
                                                        : current.permissions.roles.filter(
                                                              (value) =>
                                                                  value !==
                                                                  role.value,
                                                          ),
                                                },
                                            }))
                                        }
                                    />
                                    {role.label}
                                </label>
                            ))}
                        </div>
                    )}

                    {step === 5 && (
                        <div className="space-y-6">
                            <div className="grid gap-4 md:grid-cols-3">
                                <div className="admin-panel rounded-xl p-4">
                                    <p className="text-sm text-muted-foreground">
                                        Model
                                    </p>
                                    <p className="mt-1 font-semibold">
                                        {definition.resource.display_name}
                                    </p>
                                </div>
                                <div className="admin-panel rounded-xl p-4">
                                    <p className="text-sm text-muted-foreground">
                                        Table
                                    </p>
                                    <p className="mt-1 font-semibold">
                                        {definition.resource.table_name}
                                    </p>
                                </div>
                                <div className="admin-panel rounded-xl p-4">
                                    <p className="text-sm text-muted-foreground">
                                        Route
                                    </p>
                                    <p className="mt-1 font-semibold">
                                        /{definition.resource.route_prefix}
                                    </p>
                                </div>
                            </div>

                            <div className="rounded-xl border border-border p-4">
                                <p className="text-sm font-medium">
                                    Fields ({definition.fields.length})
                                </p>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    {definition.fields.map((field) => (
                                        <Badge
                                            key={field.name || field.label}
                                            variant="secondary"
                                        >
                                            {field.name || field.label}:{' '}
                                            {field.type}
                                        </Badge>
                                    ))}
                                </div>
                            </div>

                            <Button type="button" onClick={submit}>
                                <WandSparkles className="size-4" />
                                Generate Resource
                            </Button>

                            {Object.keys(errors).length > 0 && (
                                <div className="rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm text-destructive">
                                    {Object.values(errors)[0]}
                                </div>
                            )}
                        </div>
                    )}

                    <div className="mt-8 flex justify-between border-t border-border pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setStep((current) => current - 1)}
                            disabled={step === 0}
                        >
                            Previous
                        </Button>
                        <Button
                            type="button"
                            onClick={() => setStep((current) => current + 1)}
                            disabled={step === steps.length - 1}
                        >
                            Next
                        </Button>
                    </div>
                </section>
            </div>
        </>
    );
}

BuilderWizard.layout = {
    breadcrumbs: [
        {
            title: 'CRUD Builder',
            href: '/builder',
        },
        {
            title: 'New Resource',
            href: '/builder/create',
        },
    ],
};
