import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Column = {
    label: string;
    className?: string;
};

type Props = {
    columns: Column[];
    children?: ReactNode;
    isEmpty?: boolean;
    emptyMessage: string;
    emptyColSpan?: number;
    className?: string;
};

export function AdminDataTable({
    columns,
    children,
    isEmpty = false,
    emptyMessage,
    emptyColSpan,
    className,
}: Props) {
    return (
        <div
            className={cn(
                'overflow-hidden rounded-xl border border-border',
                className,
            )}
        >
            <table className="w-full border-collapse">
                <thead className="bg-secondary/40 text-left text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.label}
                                className={cn('px-5 py-4', column.className)}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-border bg-background">
                    {isEmpty ? (
                        <tr>
                            <td
                                colSpan={emptyColSpan ?? columns.length}
                                className="px-5 py-16 text-center text-sm text-muted-foreground"
                            >
                                {emptyMessage}
                            </td>
                        </tr>
                    ) : (
                        children
                    )}
                </tbody>
            </table>
        </div>
    );
}
