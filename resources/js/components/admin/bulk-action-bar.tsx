import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    selectedCount: number;
    children: ReactNode;
    className?: string;
};

export function BulkActionBar({ selectedCount, children, className }: Props) {
    if (selectedCount === 0) {
        return null;
    }

    return (
        <div
            className={cn(
                'rounded-xl border border-border bg-secondary/45 p-3',
                'flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between',
                className,
            )}
        >
            <p className="text-sm font-medium">{selectedCount} selected</p>
            <div className="flex flex-wrap gap-2">{children}</div>
        </div>
    );
}
