export type BuilderOption = {
    value: string;
    label: string;
};

export type BuilderModelOption = {
    id?: number;
    label: string;
    model_class: string;
    table_name: string;
    display_fields: string[];
};

export type BuilderResourceSummary = {
    id: number;
    name: string;
    display_name: string;
    plural_display_name: string;
    table_name: string;
    route_prefix: string;
    icon: string | null;
    fields_count: number;
    generated_files_count: number;
    created_at: string | null;
    updated_at: string | null;
};

export type BuilderFieldDefinition = {
    name: string;
    label: string;
    type: string;
    config: Record<string, unknown>;
    validation: {
        required: boolean;
        unique: boolean;
        min: string | number | null;
        max: string | number | null;
        regex: string | null;
        custom_rules: string[];
    };
    flags: {
        in_list: boolean;
        in_form: boolean;
        in_detail: boolean;
        searchable: boolean;
        sortable: boolean;
        nullable: boolean;
        indexed: boolean;
    };
    order: number;
};

export type BuilderResourceDefinition = {
    resource: {
        name: string;
        display_name: string;
        plural_display_name: string;
        table_name: string;
        route_prefix: string;
        icon: string;
        options: {
            soft_delete: boolean;
            timestamps: boolean;
        };
    };
    fields: BuilderFieldDefinition[];
    relations: unknown[];
    menu: {
        parent_id: string;
        label: string;
        icon: string;
        order: number;
    };
    permissions: {
        roles: string[];
    };
};

export type BuilderMenuNode = {
    id: number;
    parent_id: number | null;
    label: string;
    icon: string | null;
    order: number;
    permission: string | null;
    route_name: string | null;
    is_builder_generated: boolean;
    is_locked: boolean;
    children: BuilderMenuNode[];
};
