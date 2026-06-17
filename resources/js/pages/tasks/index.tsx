import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Eye, Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Task Management',
        href: '/tasks',
    },
];

interface TaskRow {
    id: number;
    title: string;
    description: string | null;
    priority: 'low' | 'medium' | 'high';
    status: 'pending' | 'in-progress' | 'completed';
    due_date: string | null;
    assigned_to: {
        id: number | null;
        name: string | null;
        email: string | null;
    };
    assignees: {
        id: number;
        name: string;
        email: string;
    }[];
    created_by: {
        id: number | null;
        name: string | null;
    };
    action_items_count: number;
    action_items_completed_count: number;
    updated_at: string | null;
}

interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    path: string;
    per_page: number;
    to: number | null;
    total: number;
}

interface TaskPageProps {
    tasks: {
        data: TaskRow[];
        meta: PaginationMeta;
        links: {
            prev: string | null;
            next: string | null;
        };
    };
    filters: {
        status: string | null;
        priority: string | null;
        search: string;
    };
    statusOptions: string[];
    priorityOptions: string[];
    canCreateTasks: boolean;
    canManageTasks: boolean;
}

const statusVariant = {
    pending: 'secondary',
    'in-progress': 'outline',
    completed: 'default',
} as const;

const priorityClass = {
    low: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    medium: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    high: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300',
};

function formatLabel(value: string) {
    return value
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

function formatDate(value: string | null) {
    if (!value) {
        return 'No due date';
    }

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}

function isOverdue(task: TaskRow) {
    if (!task.due_date || task.status === 'completed') {
        return false;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return new Date(`${task.due_date}T00:00:00`) < today;
}

export default function TaskIndex({ tasks, filters, statusOptions, priorityOptions, canCreateTasks, canManageTasks }: TaskPageProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? 'all');
    const [priority, setPriority] = useState(filters.priority ?? 'all');

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/tasks',
            {
                search: search || undefined,
                status: status === 'all' ? undefined : status,
                priority: priority === 'all' ? undefined : priority,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    const deleteTask = (task: TaskRow) => {
        if (!window.confirm(`Delete "${task.title}"? It will be moved to soft-deleted records.`)) {
            return;
        }

        router.delete(`/tasks/${task.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Task Management" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-2xl font-semibold">Task Management</h1>
                        <p className="text-muted-foreground text-sm">Visible tasks, owners, priority, status, and due dates.</p>
                    </div>

                    {canCreateTasks && (
                        <Button asChild>
                            <Link href="/tasks/create">
                                <Plus />
                                Create Task
                            </Link>
                        </Button>
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Filters</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-4 md:grid-cols-[1fr_180px_180px_auto] md:items-end">
                            <div className="grid gap-2">
                                <Label htmlFor="task-search">Search</Label>
                                <Input
                                    id="task-search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Title or description"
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
                                <Label>Priority</Label>
                                <Select value={priority} onValueChange={setPriority}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Any priority</SelectItem>
                                        {priorityOptions.map((option) => (
                                            <SelectItem key={option} value={option}>
                                                {formatLabel(option)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex gap-2">
                                <Button type="submit">
                                    <Search />
                                    Apply
                                </Button>
                                <Button asChild type="button" variant="outline" size="icon">
                                    <Link href="/tasks">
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
                        <CardTitle className="text-base">Tasks</CardTitle>
                        <p className="text-muted-foreground text-sm">
                            {tasks.meta.from ?? 0}-{tasks.meta.to ?? 0} of {tasks.meta.total}
                        </p>
                    </CardHeader>
                    <CardContent>
                        {tasks.data.length === 0 ? (
                            <p className="text-muted-foreground py-10 text-center text-sm">No tasks found.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[940px] text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            <th className="py-3 pr-4 font-medium">Task</th>
                                            <th className="py-3 pr-4 font-medium">Status</th>
                                            <th className="py-3 pr-4 font-medium">Priority</th>
                                            <th className="py-3 pr-4 font-medium">Assignees</th>
                                            <th className="py-3 pr-4 font-medium">Checklist</th>
                                            <th className="py-3 pr-4 font-medium">Creator</th>
                                            <th className="py-3 font-medium">Due</th>
                                            <th className="py-3 pl-4 text-right font-medium">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {tasks.data.map((task) => (
                                            <tr key={task.id}>
                                                <td className="max-w-[280px] py-4 pr-4 align-top">
                                                    <div className="space-y-1">
                                                        <p className="truncate font-medium">{task.title}</p>
                                                        <p className="text-muted-foreground line-clamp-2">{task.description}</p>
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <Badge variant={statusVariant[task.status]}>{formatLabel(task.status)}</Badge>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <Badge variant="outline" className={priorityClass[task.priority]}>
                                                        {formatLabel(task.priority)}
                                                    </Badge>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <div className="space-y-1">
                                                        <p>{task.assigned_to.name ?? 'Unassigned'}</p>
                                                        <p className="text-muted-foreground">
                                                            {task.assignees.length > 0
                                                                ? task.assignees.map((assignee) => assignee.name).join(', ')
                                                                : task.assigned_to.email}
                                                        </p>
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    {task.action_items_count > 0 ? (
                                                        <span>
                                                            {task.action_items_completed_count}/{task.action_items_count}
                                                        </span>
                                                    ) : (
                                                        <span className="text-muted-foreground">-</span>
                                                    )}
                                                </td>
                                                <td className="py-4 pr-4 align-top">{task.created_by.name ?? '-'}</td>
                                                <td className="py-4 align-top">
                                                    <span className={isOverdue(task) ? 'text-destructive font-medium' : ''}>
                                                        {formatDate(task.due_date)}
                                                    </span>
                                                </td>
                                                <td className="py-4 pl-4 text-right align-top">
                                                    <div className="flex justify-end gap-2">
                                                        <Button asChild variant="outline" size="sm">
                                                            <Link href={`/tasks/${task.id}`}>
                                                                <Eye />
                                                                View
                                                            </Link>
                                                        </Button>
                                                        {canManageTasks && (
                                                            <>
                                                                <Button asChild variant="outline" size="sm">
                                                                    <Link href={`/tasks/${task.id}/edit`}>
                                                                        <Pencil />
                                                                        Edit
                                                                    </Link>
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant="destructive"
                                                                    size="sm"
                                                                    onClick={() => deleteTask(task)}
                                                                >
                                                                    <Trash2 />
                                                                    Delete
                                                                </Button>
                                                            </>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        <div className="mt-6 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-muted-foreground text-sm">
                                Page {tasks.meta.current_page} of {tasks.meta.last_page}
                            </p>
                            <div className="flex gap-2">
                                <Button asChild variant="outline" size="sm" disabled={!tasks.links.prev}>
                                    {tasks.links.prev ? (
                                        <Link href={tasks.links.prev}>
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
                                <Button asChild variant="outline" size="sm" disabled={!tasks.links.next}>
                                    {tasks.links.next ? (
                                        <Link href={tasks.links.next}>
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
