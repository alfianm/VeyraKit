import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { PaginationLink } from '@/types';

type Props = {
    from: number | null;
    to: number | null;
    total: number;
    label: string;
    links: PaginationLink[];
};

function normalizePaginationLabel(label: string): string {
    return label.replace(/&laquo;|&raquo;/g, '').trim();
}

export function AdminPagination({ from, to, total, label, links }: Props) {
    return (
        <div className="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-sm text-muted-foreground">
                Showing {from ?? 0}-{to ?? 0} of {total} {label}
            </p>
            <div className="flex flex-wrap items-center gap-2">
                {links.map((link, index) => {
                    const normalized = normalizePaginationLabel(link.label);
                    const isPrevious = normalized === 'Previous';
                    const isNext = normalized === 'Next';

                    if (!link.url) {
                        return (
                            <span
                                key={`${normalized}-${index}`}
                                className="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-border px-3 text-sm text-muted-foreground"
                            >
                                {isPrevious && (
                                    <ChevronLeft className="mr-1 size-4" />
                                )}
                                {normalized}
                                {isNext && (
                                    <ChevronRight className="ml-1 size-4" />
                                )}
                            </span>
                        );
                    }

                    return (
                        <Button
                            key={`${normalized}-${index}`}
                            asChild
                            variant={link.active ? 'default' : 'outline'}
                            size="sm"
                        >
                            <Link href={link.url}>
                                {isPrevious && (
                                    <ChevronLeft className="size-4" />
                                )}
                                <span>{normalized}</span>
                                {isNext && <ChevronRight className="size-4" />}
                            </Link>
                        </Button>
                    );
                })}
            </div>
        </div>
    );
}
