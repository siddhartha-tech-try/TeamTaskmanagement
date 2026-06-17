import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, CheckCircle2, Clock3, Pencil, UserRound } from 'lucide-react';

interface Person {
    id: number | null;
    name: string | null;
    email?: string | null;
}

interface Assignee {
    id: number;
    name: string;
    email: string;
}

interface ActionItem {
    id: number;
    title: string;
    is_completed: boolean;
    completed_at: string | null;
    completed_by: Person;
}

interface StatusHistory {
    id: number;
    old_status: string | null;
    new_status: string;
    changed_at: string | null;
    changed_by: Person;
}

interface TaskDetails {
    id: number;
    title: string;
    description: string | null;
    priority: 'low' | 'medium' | 'high';
    status: 'pending' | 'in-progress' | 'completed';
    due_date: string | null;
    assigned_to: Assignee | null;
    assignees: Assignee[];
    action_items: ActionItem[];
    created_by: Person;
    status_histories: StatusHistory[];
    created_at: string | null;
    updated_at: string | null;
}

interface ShowTaskProps {
    task: TaskDetails;
    canManageTasks: boolean;
    canUpdateChecklist: boolean;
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
        return '-';
    }

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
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

export default function ShowTask({ task, canManageTasks, canUpdateChecklist }: ShowTaskProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
        {
            title: 'Task Management',
            href: '/tasks',
        },
        {
            title: 'Task Details',
            href: `/tasks/${task.id}`,
        },
    ];

    const completedItems = task.action_items.filter((item) => item.is_completed).length;
    const totalItems = task.action_items.length;
    const checklistComplete = totalItems > 0 && completedItems === totalItems;

    const toggleActionItem = (item: ActionItem, checked: boolean) => {
        router.patch(
            `/tasks/${task.id}/action-items/${item.id}`,
            {
                is_completed: checked,
            },
            {
                preserveScroll: true,
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={task.title} />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                    <div className="space-y-3">
                        <div className="flex flex-wrap gap-2">
                            <Badge variant={statusVariant[task.status]}>{formatLabel(task.status)}</Badge>
                            <Badge variant="outline" className={priorityClass[task.priority]}>
                                {formatLabel(task.priority)}
                            </Badge>
                            {checklistComplete && (
                                <Badge variant="outline" className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                    Checklist Complete
                                </Badge>
                            )}
                        </div>
                        <div>
                            <h1 className="text-2xl font-semibold">{task.title}</h1>
                            <p className="text-muted-foreground mt-1 text-sm">{task.description || 'No description provided.'}</p>
                        </div>
                    </div>

                    <div className="flex gap-2">
                        <Button asChild variant="outline">
                            <Link href="/tasks">
                                <ArrowLeft />
                                Back
                            </Link>
                        </Button>
                        {canManageTasks && (
                            <Button asChild>
                                <Link href={`/tasks/${task.id}/edit`}>
                                    <Pencil />
                                    Edit Task
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
                    <div className="space-y-6">
                        <Card>
                            <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <CardTitle className="text-base">Action Items</CardTitle>
                                <span className="text-muted-foreground text-sm">
                                    {completedItems}/{totalItems} done
                                </span>
                            </CardHeader>
                            <CardContent>
                                {task.action_items.length === 0 ? (
                                    <p className="text-muted-foreground py-8 text-center text-sm">No action items added.</p>
                                ) : (
                                    <div className="space-y-3">
                                        <div className="bg-muted h-2 overflow-hidden rounded-full">
                                            <div
                                                className="bg-primary h-full rounded-full transition-all"
                                                style={{ width: `${Math.round((completedItems / totalItems) * 100)}%` }}
                                            />
                                        </div>
                                        <div className="divide-y rounded-md border">
                                            {task.action_items.map((item) => (
                                                <label key={item.id} className="hover:bg-muted/40 flex items-start gap-3 p-3">
                                                    <Checkbox
                                                        checked={item.is_completed}
                                                        disabled={!canUpdateChecklist}
                                                        onCheckedChange={(value) => toggleActionItem(item, value === true)}
                                                    />
                                                    <span className="grid flex-1 gap-1 text-sm">
                                                        <span className={item.is_completed ? 'text-muted-foreground line-through' : 'font-medium'}>
                                                            {item.title}
                                                        </span>
                                                        {item.is_completed && (
                                                            <span className="text-muted-foreground">
                                                                Done by {item.completed_by.name ?? 'Unknown'} on {formatDateTime(item.completed_at)}
                                                            </span>
                                                        )}
                                                    </span>
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">Status History</CardTitle>
                            </CardHeader>
                            <CardContent>
                                {task.status_histories.length === 0 ? (
                                    <p className="text-muted-foreground py-8 text-center text-sm">No status changes recorded.</p>
                                ) : (
                                    <div className="space-y-4">
                                        {task.status_histories.map((history) => (
                                            <div key={history.id} className="flex gap-3">
                                                <div className="mt-1">
                                                    <CheckCircle2 className="text-muted-foreground size-4" />
                                                </div>
                                                <div className="space-y-1 text-sm">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <Badge
                                                            variant={
                                                                history.old_status
                                                                    ? statusVariant[history.old_status as keyof typeof statusVariant]
                                                                    : 'secondary'
                                                            }
                                                        >
                                                            {history.old_status ? formatLabel(history.old_status) : 'Created'}
                                                        </Badge>
                                                        <span className="text-muted-foreground">to</span>
                                                        <Badge variant={statusVariant[history.new_status as keyof typeof statusVariant]}>
                                                            {formatLabel(history.new_status)}
                                                        </Badge>
                                                    </div>
                                                    <p className="text-muted-foreground">
                                                        {history.changed_by.name ?? 'Unknown'} · {formatDateTime(history.changed_at)}
                                                    </p>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">Task Info</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4 text-sm">
                                <div className="flex gap-3">
                                    <CalendarDays className="text-muted-foreground size-4" />
                                    <div>
                                        <p className="font-medium">Due Date</p>
                                        <p className="text-muted-foreground">{formatDate(task.due_date)}</p>
                                    </div>
                                </div>
                                <div className="flex gap-3">
                                    <UserRound className="text-muted-foreground size-4" />
                                    <div>
                                        <p className="font-medium">Created By</p>
                                        <p className="text-muted-foreground">{task.created_by.name ?? '-'}</p>
                                    </div>
                                </div>
                                <div className="flex gap-3">
                                    <Clock3 className="text-muted-foreground size-4" />
                                    <div>
                                        <p className="font-medium">Last Updated</p>
                                        <p className="text-muted-foreground">{formatDateTime(task.updated_at)}</p>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">Assignees</CardTitle>
                            </CardHeader>
                            <CardContent>
                                {task.assignees.length === 0 ? (
                                    <p className="text-muted-foreground text-sm">{task.assigned_to?.name ?? 'Unassigned'}</p>
                                ) : (
                                    <div className="space-y-3">
                                        {task.assignees.map((assignee) => (
                                            <div key={assignee.id} className="space-y-1 rounded-md border p-3 text-sm">
                                                <p className="font-medium">{assignee.name}</p>
                                                <p className="text-muted-foreground">{assignee.email}</p>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </main>
        </AppLayout>
    );
}
