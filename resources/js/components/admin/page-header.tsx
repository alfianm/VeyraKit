import type { ReactNode } from 'react';

type Props = {
    kicker?: string;
    title: string;
    description: string;
    action?: ReactNode;
};

export function AdminPageHeader({ kicker, title, description, action }: Props) {
    return (
        <section className="admin-card rounded-2xl p-6">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div className="max-w-2xl">
                    {kicker && (
                        <p className="text-sm font-medium text-muted-foreground">
                            {kicker}
                        </p>
                    )}
                    <h1 className="mt-1 text-3xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-3 text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                </div>

                {action && <div className="shrink-0">{action}</div>}
            </div>
        </section>
    );
}
