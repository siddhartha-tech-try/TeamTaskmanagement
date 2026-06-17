import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, ClipboardList, Clock3, Plus, Users } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

interface TaskRow {
    id: number;
    title: string;
    priority: 'low' | 'medium' | 'high';
    status: 'pending' | 'in-progress' | 'completed';
    due_date: string | null;
    assigned_to: {
        id: number | null;
        name: string | null;
    };
    assignees: {
        id: number;
        name: string;
    }[];
    created_by: {
        id: number | null;
        name: string | null;
    };
}

interface PendingUser {
    id: number;
    name: string;
    email: string;
    created_at: string | null;
}

interface DashboardProps {
    role: 'admin' | 'manager' | 'employee';
    summary: {
        total_tasks: number;
        pending_tasks: number;
        in_progress_tasks: number;
        completed_tasks: number;
        overdue_tasks: number;
        due_this_week: number;
        pending_users: number | null;
        active_users: number | null;
    };
    recentTasks: TaskRow[];
    dueSoonTasks: TaskRow[];
    pendingUsers: PendingUser[];
}

const roleTitles = {
    admin: 'Admin Dashboard',
    manager: 'Manager Dashboard',
    employee: 'Employee Dashboard',
};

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

function TaskList({ tasks, canManageTasks }: { tasks: TaskRow[]; canManageTasks: boolean }) {
    if (tasks.length === 0) {
        return <p className="text-muted-foreground py-8 text-center text-sm">No tasks found.</p>;
    }

    return (
        <div className="divide-y">
            {tasks.map((task) => (
                <div key={task.id} className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 md:flex-row md:items-center md:justify-between">
                    <div className="min-w-0 space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <Link href={`/tasks?search=${encodeURIComponent(task.title)}`} className="truncate text-sm font-medium hover:underline">
                                {task.title}
                            </Link>
                            <Badge variant={statusVariant[task.status]}>{formatLabel(task.status)}</Badge>
                            <Badge variant="outline" className={priorityClass[task.priority]}>
                                {formatLabel(task.priority)}
                            </Badge>
                        </div>
                        <p className="text-muted-foreground text-sm">
                            Assigned to{' '}
                            {task.assignees.length > 0
                                ? task.assignees.map((assignee) => assignee.name).join(', ')
                                : (task.assigned_to.name ?? 'Unassigned')}{' '}
                            - Due {formatDate(task.due_date)}
                        </p>
                    </div>
                    <Button asChild variant="outline" size="sm">
                        <Link href={canManageTasks ? `/tasks/${task.id}/edit` : `/tasks?search=${encodeURIComponent(task.title)}`}>Open</Link>
                    </Button>
                </div>
            ))}
        </div>
    );
}

export default function Dashboard({ role, summary, recentTasks, dueSoonTasks, pendingUsers }: DashboardProps) {
    const metrics = [
        {
            title: 'Visible Tasks',
            value: summary.total_tasks,
            icon: ClipboardList,
        },
        {
            title: 'In Progress',
            value: summary.in_progress_tasks,
            icon: Clock3,
        },
        {
            title: 'Completed',
            value: summary.completed_tasks,
            icon: CheckCircle2,
        },
        {
            title: 'Overdue',
            value: summary.overdue_tasks,
            icon: AlertCircle,
        },
    ];

    if (role === 'admin') {
        metrics.push({
            title: 'Pending Users',
            value: summary.pending_users ?? 0,
            icon: Users,
        });
    } else {
        metrics.push({
            title: 'Due This Week',
            value: summary.due_this_week,
            icon: Clock3,
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">{roleTitles[role]}</h1>
                        <p className="text-muted-foreground text-sm">
                            {role === 'employee' ? 'Your assigned work and deadlines.' : 'Tasks, workload, and account activity.'}
                        </p>
                    </div>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        {role !== 'employee' && (
                            <Button asChild>
                                <Link href="/tasks/create">
                                    <Plus />
                                    Create Task
                                </Link>
                            </Button>
                        )}
                        <Button asChild variant="outline">
                            <Link href="/tasks">
                                <ClipboardList />
                                Task Management
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    {metrics.map((metric) => (
                        <Card key={metric.title}>
                            <CardContent className="flex items-center justify-between p-5">
                                <div>
                                    <p className="text-muted-foreground text-sm">{metric.title}</p>
                                    <p className="mt-2 text-2xl font-semibold">{metric.value}</p>
                                </div>
                                <metric.icon className="text-muted-foreground size-5" />
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-4 xl:grid-cols-[1fr_0.85fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Recent Tasks</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <TaskList tasks={recentTasks} canManageTasks={role !== 'employee'} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Due Soon</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <TaskList tasks={dueSoonTasks} canManageTasks={role !== 'employee'} />
                        </CardContent>
                    </Card>
                </div>

                {role === 'admin' && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Pending Approvals</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {pendingUsers.length === 0 ? (
                                <p className="text-muted-foreground py-8 text-center text-sm">No pending users.</p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[520px] text-sm">
                                        <thead>
                                            <tr className="border-b text-left">
                                                <th className="py-3 font-medium">Name</th>
                                                <th className="py-3 font-medium">Email</th>
                                                <th className="py-3 font-medium">Registered</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {pendingUsers.map((user) => (
                                                <tr key={user.id}>
                                                    <td className="py-3">{user.name}</td>
                                                    <td className="py-3">{user.email}</td>
                                                    <td className="py-3">{user.created_at}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}
            </main>
        </AppLayout>
    );
}
