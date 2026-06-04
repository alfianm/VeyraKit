import {
    DndContext,
    DragOverlay,
    KeyboardSensor,
    PointerSensor,
    closestCenter,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import type { DragEndEvent, DragStartEvent } from '@dnd-kit/core';
import {
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Form, Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Boxes,
    Edit3,
    GripVertical,
    LockKeyhole,
    Plus,
    RotateCcw,
    Trash2,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { AdminPageHeader } from '@/components/admin/page-header';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { BuilderMenuNode, BuilderOption } from '@/types';

type Props = {
    menus: BuilderMenuNode[];
    parentOptions: BuilderOption[];
    permissionOptions: BuilderOption[];
};

type FlatMenu = BuilderMenuNode & { depth: number };

type SortableMenuRowProps = {
    menu: FlatMenu;
    onEdit: (menu: BuilderMenuNode) => void;
};

function flattenMenus(menus: BuilderMenuNode[], depth = 0): FlatMenu[] {
    return menus.flatMap((menu) => [
        Object.assign({}, menu, { depth }),
        ...flattenMenus(menu.children, depth + 1),
    ]);
}

function MenuRowContent({
    menu,
    onEdit,
    dragHandleProps,
}: {
    menu: FlatMenu;
    onEdit: (menu: BuilderMenuNode) => void;
    dragHandleProps?: React.HTMLAttributes<HTMLButtonElement>;
}) {
    const canEdit = !menu.is_locked;
    const canDelete = !menu.is_locked;

    return (
        <div className="flex flex-wrap items-start justify-between gap-3">
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        aria-label="Drag to reorder"
                        className="cursor-grab touch-none rounded p-1 text-muted-foreground hover:bg-muted active:cursor-grabbing"
                        {...dragHandleProps}
                    >
                        <GripVertical className="size-4" />
                    </button>
                    <p className="font-medium">{menu.label}</p>
                    {menu.is_locked && (
                        <Badge variant="outline">
                            <LockKeyhole className="size-3" />
                            Core
                        </Badge>
                    )}
                    {menu.is_builder_generated && (
                        <Badge variant="secondary">Builder</Badge>
                    )}
                </div>
                <p className="mt-1 truncate text-sm text-muted-foreground">
                    {menu.route_name ?? 'Group'} ·{' '}
                    {menu.permission ?? 'No permission gate'}
                </p>
            </div>

            <div className="flex flex-wrap justify-end gap-2">
                <Badge variant="secondary">Order {menu.order}</Badge>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={!canEdit}
                    onClick={() => onEdit(menu)}
                >
                    <Edit3 className="size-4" />
                    Edit
                </Button>
                <Form action={`/builder/menus/${menu.id}`} method="delete">
                    {({ processing }) => (
                        <Button
                            type="submit"
                            size="sm"
                            variant="destructive"
                            disabled={
                                !canDelete ||
                                processing ||
                                menu.children.length > 0
                            }
                        >
                            <Trash2 className="size-4" />
                            Delete
                        </Button>
                    )}
                </Form>
            </div>
        </div>
    );
}

function SortableMenuRow({ menu, onEdit }: SortableMenuRowProps) {
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
        isOver,
    } = useSortable({ id: menu.id });

    const style: React.CSSProperties = {
        transform: CSS.Translate.toString(transform),
        transition,
        marginLeft: menu.depth * 18,
    };

    const className = [
        'admin-panel rounded-xl p-4 transition',
        isDragging ? 'opacity-40' : '',
        isOver && !isDragging ? 'ring-2 ring-primary' : '',
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <div ref={setNodeRef} style={style} className={className}>
            <MenuRowContent
                menu={menu}
                onEdit={onEdit}
                dragHandleProps={{ ...attributes, ...listeners }}
            />
        </div>
    );
}

export default function BuilderMenusIndex({
    menus,
    parentOptions,
    permissionOptions,
}: Props) {
    const [editing, setEditing] = useState<BuilderMenuNode | null>(null);
    const [activeId, setActiveId] = useState<number | null>(null);
    const formPanelRef = useRef<HTMLDivElement>(null);
    const labelInputRef = useRef<HTMLInputElement>(null);

    const flatMenus = useMemo(() => flattenMenus(menus), [menus]);
    const itemIds = useMemo(() => flatMenus.map((m) => m.id), [flatMenus]);
    const activeMenu = useMemo(
        () => flatMenus.find((m) => m.id === activeId) ?? null,
        [activeId, flatMenus],
    );

    const sensors = useSensors(
        useSensor(PointerSensor, {
            activationConstraint: { distance: 4 },
        }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    useEffect(() => {
        if (!editing) {
            return;
        }

        formPanelRef.current?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });

        window.setTimeout(() => {
            labelInputRef.current?.focus({ preventScroll: true });
        }, 250);
    }, [editing]);

    function resetForm() {
        setEditing(null);
    }

    function handleDragStart(event: DragStartEvent) {
        setActiveId(Number(event.active.id));
    }

    function handleDragEnd(event: DragEndEvent) {
        const { active, over } = event;
        setActiveId(null);

        if (!over || active.id === over.id) {
            return;
        }

        const draggedId = Number(active.id);
        const targetId = Number(over.id);
        const dragged = flatMenus.find((m) => m.id === draggedId);
        const target = flatMenus.find((m) => m.id === targetId);

        if (!dragged || !target) {
            return;
        }

        const targetIsGroup =
            target.parent_id === null && !target.route_name;
        const position =
            targetIsGroup && dragged.parent_id !== null ? 'inside' : 'after';

        router.post(
            '/builder/menus/reorder',
            {
                dragged_id: draggedId,
                target_id: targetId,
                position,
            },
            {
                preserveScroll: true,
            },
        );
    }

    function handleDragCancel() {
        setActiveId(null);
    }

    return (
        <>
            <Head title="Menu Builder" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="CRUD Builder"
                    title="Menu Builder"
                    description="Manage DB-backed sidebar entries used by generated resources."
                    action={
                        <Button asChild variant="outline">
                            <Link href="/builder">
                                <ArrowLeft className="size-4" />
                                Back
                            </Link>
                        </Button>
                    }
                />

                <section className="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                    <div
                        ref={formPanelRef}
                        className="admin-card scroll-mt-6 rounded-2xl p-6"
                    >
                        <div className="mb-5 flex items-center justify-between gap-3">
                            <div className="flex items-center gap-2">
                                <Boxes className="size-5 text-primary" />
                                <h2 className="text-lg font-semibold">
                                    Sidebar tree
                                </h2>
                            </div>
                            <Badge variant="secondary">Drag rows</Badge>
                        </div>

                        <DndContext
                            sensors={sensors}
                            collisionDetection={closestCenter}
                            onDragStart={handleDragStart}
                            onDragEnd={handleDragEnd}
                            onDragCancel={handleDragCancel}
                        >
                            <SortableContext
                                items={itemIds}
                                strategy={verticalListSortingStrategy}
                            >
                                <div className="space-y-3">
                                    {flatMenus.map((menu) => (
                                        <SortableMenuRow
                                            key={menu.id}
                                            menu={menu}
                                            onEdit={setEditing}
                                        />
                                    ))}
                                </div>
                            </SortableContext>

                            <DragOverlay>
                                {activeMenu ? (
                                    <div
                                        className="admin-panel cursor-grabbing rounded-xl p-4 shadow-2xl ring-2 ring-primary"
                                        style={{
                                            marginLeft: activeMenu.depth * 18,
                                        }}
                                    >
                                        <MenuRowContent
                                            menu={activeMenu}
                                            onEdit={setEditing}
                                        />
                                    </div>
                                ) : null}
                            </DragOverlay>
                        </DndContext>
                    </div>

                    <div className="admin-card rounded-2xl p-6">
                        <div className="mb-5 flex items-center justify-between gap-3">
                            <div className="flex items-center gap-2">
                                {editing ? (
                                    <Edit3 className="size-5 text-primary" />
                                ) : (
                                    <Plus className="size-5 text-primary" />
                                )}
                                <h2 className="text-lg font-semibold">
                                    {editing ? 'Edit menu item' : 'Add menu item'}
                                </h2>
                            </div>
                            {editing && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={resetForm}
                                >
                                    <RotateCcw className="size-4" />
                                    New
                                </Button>
                            )}
                        </div>

                        <Form
                            key={editing?.id ?? 'new-menu'}
                            action="/builder/menus"
                            method="post"
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    {editing && (
                                        <input
                                            type="hidden"
                                            name="id"
                                            value={editing.id}
                                        />
                                    )}

                                    <div className="grid gap-2">
                                        <Label htmlFor="label">Label</Label>
                                        <Input
                                            ref={labelInputRef}
                                            id="label"
                                            name="label"
                                            defaultValue={editing?.label ?? ''}
                                            placeholder="Products"
                                            required
                                        />
                                        <InputError message={errors.label} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="parent_id">
                                            Parent group
                                        </Label>
                                        <select
                                            id="parent_id"
                                            name="parent_id"
                                            defaultValue={
                                                editing?.parent_id
                                                    ? String(editing.parent_id)
                                                    : ''
                                            }
                                            className="h-10 rounded-xl border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">No parent</option>
                                            {parentOptions
                                                .filter(
                                                    (option) =>
                                                        !editing ||
                                                        option.value !==
                                                            String(editing.id),
                                                )
                                                .map((option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </option>
                                                ))}
                                        </select>
                                        <InputError
                                            message={errors.parent_id}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="icon">
                                            Lucide icon
                                        </Label>
                                        <Input
                                            id="icon"
                                            name="icon"
                                            defaultValue={editing?.icon ?? ''}
                                            placeholder="Package"
                                        />
                                        <InputError message={errors.icon} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="route_name">
                                            Route name
                                        </Label>
                                        <Input
                                            id="route_name"
                                            name="route_name"
                                            defaultValue={
                                                editing?.route_name ?? ''
                                            }
                                            placeholder="products.index"
                                        />
                                        <InputError
                                            message={errors.route_name}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="permission">
                                            Permission
                                        </Label>
                                        <select
                                            id="permission"
                                            name="permission"
                                            defaultValue={
                                                editing?.permission ?? ''
                                            }
                                            className="h-10 rounded-xl border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">
                                                No permission
                                            </option>
                                            {permissionOptions.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.permission}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="order">Order</Label>
                                        <Input
                                            id="order"
                                            name="order"
                                            type="number"
                                            defaultValue={editing?.order ?? 100}
                                            required
                                        />
                                        <InputError message={errors.order} />
                                    </div>

                                    <Button type="submit" disabled={processing}>
                                        {editing ? 'Save changes' : 'Save menu'}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </div>
                </section>
            </div>
        </>
    );
}

BuilderMenusIndex.layout = {
    breadcrumbs: [
        {
            title: 'CRUD Builder',
            href: '/builder',
        },
        {
            title: 'Menu Builder',
            href: '/builder/menus/manage',
        },
    ],
};
