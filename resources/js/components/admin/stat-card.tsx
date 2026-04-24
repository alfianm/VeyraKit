import type { LucideIcon } from 'lucide-react';

type Props = {
    label: string;
    value: number | string;
    detail?: string;
    icon?: LucideIcon;
};

export function AdminStatCard({ label, value, detail, icon: Icon }: Props) {
    return (
        <article className="admin-card rounded-xl p-5">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <p className="text-sm text-muted-foreground">{label}</p>
                    <p className="mt-2 text-2xl font-semibold tracking-tight">
                        {value}
                    </p>
                </div>
                {Icon && (
                    <div className="rounded-lg bg-secondary p-2 text-primary">
                        <Icon className="size-5" />
                    </div>
                )}
            </div>

            {detail && (
                <p className="mt-4 text-xs leading-5 text-muted-foreground">
                    {detail}
                </p>
            )}
        </article>
    );
}
