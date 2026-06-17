import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, ChevronLeft, ChevronRight, Search, X } from 'lucide-react';
import { FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Audit Trails',
        href: '/audit-trails',
    },
];

interface AuditTrailRow {
    id: number;
    task: {
        id: number | null;
        title: string | null;
        deleted: boolean;
    };
    old_status: string | null;
    new_status: string;
    changed_at: string | null;
    changed_by: {
        id: number | null;
        name: string | null;
        email: string | null;
    };
}

interface ActorOption {
    id: number;
    name: string;
    email: string;
}

interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    to: number | null;
    total: number;
}

interface AuditTrailIndexProps {
    auditTrails: {
        data: AuditTrailRow[];
        meta: PaginationMeta;
        links: {
            prev: string | null;
            next: string | null;
        };
    };
    filters: {
        status: string | null;
        changed_by: number | null;
        from: string;
        to: string;
        search: string;
    };
    statusOptions: string[];
    actorOptions: ActorOption[];
}

const statusVariant = {
    pending: 'secondary',
    'in-progress': 'outline',
    completed: 'default',
} as const;

function formatLabel(value: string) {
    return value
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

function formatDateTime(value: string | null) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(value));
}

export default function AuditTrailIndex({ auditTrails, filters, statusOptions, actorOptions }: AuditTrailIndexProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? 'all');
    const [changedBy, setChangedBy] = useState(filters.changed_by?.toString() ?? 'all');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/audit-trails',
            {
                search: search || undefined,
                status: status === 'all' ? undefined : status,
                changed_by: changedBy === 'all' ? undefined : changedBy,
                from: from || undefined,
                to: to || undefined,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Audit Trails" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-2">
                    <h1 className="text-2xl font-semibold">Audit Trails</h1>
                    <p className="text-muted-foreground text-sm">Task status changes across the workspace, including who changed them and when.</p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Filters</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-4 lg:grid-cols-[1fr_180px_220px_160px_160px_auto] lg:items-end">
                            <div className="grid gap-2">
                                <Label htmlFor="audit-search">Task</Label>
                                <Input
                                    id="audit-search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Search task title"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label>Status</Label>
                                <Select value={status} onValueChange={setStatus}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Any status</SelectItem>
                                        {statusOptions.map((option) => (
                                            <SelectItem key={option} value={option}>
                                                {formatLabel(option)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-2">
                                <Label>Changed By</Label>
                                <Select value={changedBy} onValueChange={setChangedBy}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Anyone</SelectItem>
                                        {actorOptions.map((actor) => (
                                            <SelectItem key={actor.id} value={actor.id.toString()}>
                                                {actor.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="from">From</Label>
                                <Input id="from" type="date" value={from} onChange={(event) => setFrom(event.target.value)} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="to">To</Label>
                                <Input id="to" type="date" value={to} onChange={(event) => setTo(event.target.value)} />
                            </div>

                            <div className="flex gap-2">
                                <Button type="submit">
                                    <Search />
                                    Apply
                                </Button>
                                <Button asChild type="button" variant="outline" size="icon">
                                    <Link href="/audit-trails">
                                        <X />
                                        <span className="sr-only">Reset filters</span>
                                    </Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <CardTitle className="text-base">Status Change Log</CardTitle>
                        <p className="text-muted-foreground text-sm">
                            {auditTrails.meta.from ?? 0}-{auditTrails.meta.to ?? 0} of {auditTrails.meta.total}
                        </p>
                    </CardHeader>
                    <CardContent>
                        {auditTrails.data.length === 0 ? (
                            <p className="text-muted-foreground py-10 text-center text-sm">No audit trail entries found.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[900px] text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            <th className="py-3 pr-4 font-medium">Task</th>
                                            <th className="py-3 pr-4 font-medium">Status Change</th>
                                            <th className="py-3 pr-4 font-medium">Changed By</th>
                                            <th className="py-3 font-medium">Changed At</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {auditTrails.data.map((trail) => (
                                            <tr key={trail.id}>
                                                <td className="max-w-[320px] py-4 pr-4 align-top">
                                                    {trail.task.id && !trail.task.deleted ? (
                                                        <Link href={`/tasks/${trail.task.id}/edit`} className="font-medium hover:underline">
                                                            {trail.task.title}
                                                        </Link>
                                                    ) : trail.task.title ? (
                                                        <div className="space-y-1">
                                                            <p className="font-medium">{trail.task.title}</p>
                                                            <p className="text-muted-foreground">Deleted task</p>
                                                        </div>
                                                    ) : (
                                                        <span className="text-muted-foreground">Deleted task</span>
                                                    )}
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <Badge
                                                            variant={
                                                                trail.old_status
                                                                    ? statusVariant[trail.old_status as keyof typeof statusVariant]
                                                                    : 'secondary'
                                                            }
                                                        >
                                                            {trail.old_status ? formatLabel(trail.old_status) : 'Created'}
                                                        </Badge>
                                                        <ArrowRight className="text-muted-foreground size-4" />
                                                        <Badge variant={statusVariant[trail.new_status as keyof typeof statusVariant]}>
                                                            {formatLabel(trail.new_status)}
                                                        </Badge>
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <div className="space-y-1">
                                                        <p className="font-medium">{trail.changed_by.name ?? '-'}</p>
                                                        <p className="text-muted-foreground">{trail.changed_by.email}</p>
                                                    </div>
                                                </td>
                                                <td className="py-4 align-top">{formatDateTime(trail.changed_at)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        <div className="mt-6 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-muted-foreground text-sm">
                                Page {auditTrails.meta.current_page} of {auditTrails.meta.last_page}
                            </p>
                            <div className="flex gap-2">
                                <Button asChild variant="outline" size="sm" disabled={!auditTrails.links.prev}>
                                    {auditTrails.links.prev ? (
                                        <Link href={auditTrails.links.prev}>
                                            <ChevronLeft />
                                            Previous
                                        </Link>
                                    ) : (
                                        <span>
                                            <ChevronLeft />
                                            Previous
                                        </span>
                                    )}
                                </Button>
                                <Button asChild variant="outline" size="sm" disabled={!auditTrails.links.next}>
                                    {auditTrails.links.next ? (
                                        <Link href={auditTrails.links.next}>
                                            Next
                                            <ChevronRight />
                                        </Link>
                                    ) : (
                                        <span>
                                            Next
                                            <ChevronRight />
                                        </span>
                                    )}
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
