import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Save, Trash2 } from 'lucide-react';
import { FormEvent } from 'react';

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
        title: 'Create Task',
        href: '/tasks/create',
    },
];

interface Assignee {
    id: number;
    name: string;
    email: string;
}

interface CreateTaskProps {
    assignees: Assignee[];
    priorityOptions: string[];
    statusOptions: string[];
}

interface ActionItemInput {
    title: string;
}

function formatLabel(value: string) {
    return value
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

export default function CreateTask({ assignees, priorityOptions, statusOptions }: CreateTaskProps) {
    const { data, setData, post, processing, errors } = useForm({
        title: '',
        description: '',
        priority: 'medium',
        status: 'pending',
        due_date: '',
        assigned_to: assignees[0]?.id.toString() ?? '',
        assignee_ids: assignees[0] ? [assignees[0].id.toString()] : [],
        action_items: [] as ActionItemInput[],
    });

    const setPrimaryAssignee = (assigneeId: string) => {
        setData({
            ...data,
            assigned_to: assigneeId,
            assignee_ids: Array.from(new Set([...data.assignee_ids, assigneeId])),
        });
    };

    const toggleAssignee = (assigneeId: string, checked: boolean) => {
        if (assigneeId === data.assigned_to) {
            return;
        }

        setData('assignee_ids', checked ? [...data.assignee_ids, assigneeId] : data.assignee_ids.filter((selectedId) => selectedId !== assigneeId));
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/tasks');
    };

    const addActionItem = () => {
        setData('action_items', [...data.action_items, { title: '' }]);
    };

    const updateActionItem = (index: number, title: string) => {
        setData(
            'action_items',
            data.action_items.map((item, itemIndex) => (itemIndex === index ? { ...item, title } : item)),
        );
    };

    const removeActionItem = (index: number) => {
        setData(
            'action_items',
            data.action_items.filter((_, itemIndex) => itemIndex !== index),
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Create Task" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">Create Task</h1>
                        <p className="text-muted-foreground text-sm">Assign work, set priority, and define the first status.</p>
                    </div>

                    <Button asChild variant="outline">
                        <Link href="/tasks">
                            <ArrowLeft />
                            Back to Tasks
                        </Link>
                    </Button>
                </div>

                <Card className="max-w-3xl">
                    <CardHeader>
                        <CardTitle className="text-base">Task Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    value={data.title}
                                    onChange={(event) => setData('title', event.target.value)}
                                    placeholder="Prepare monthly report"
                                    autoFocus
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">Description</Label>
                                <textarea
                                    id="description"
                                    value={data.description}
                                    onChange={(event) => setData('description', event.target.value)}
                                    placeholder="Add task context, expectations, or handoff notes"
                                    className="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring min-h-28 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-5 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label>Primary Assignee</Label>
                                    <Select value={data.assigned_to} onValueChange={setPrimaryAssignee}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select an employee" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {assignees.map((assignee) => (
                                                <SelectItem key={assignee.id} value={assignee.id.toString()}>
                                                    {assignee.name} ({assignee.email})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.assigned_to} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="due-date">Due Date</Label>
                                    <Input
                                        id="due-date"
                                        type="date"
                                        value={data.due_date}
                                        onChange={(event) => setData('due_date', event.target.value)}
                                    />
                                    <InputError message={errors.due_date} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>Priority</Label>
                                    <Select value={data.priority} onValueChange={(value) => setData('priority', value)}>
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {priorityOptions.map((option) => (
                                                <SelectItem key={option} value={option}>
                                                    {formatLabel(option)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.priority} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>Status</Label>
                                    <Select value={data.status} onValueChange={(value) => setData('status', value)}>
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {statusOptions.map((option) => (
                                                <SelectItem key={option} value={option}>
                                                    {formatLabel(option)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.status} />
                                </div>
                            </div>

                            <div className="grid gap-3">
                                <Label>Assigned Employees</Label>
                                <div className="grid gap-3 rounded-md border p-3 md:grid-cols-2">
                                    {assignees.map((assignee) => {
                                        const assigneeId = assignee.id.toString();
                                        const checked = data.assignee_ids.includes(assigneeId);

                                        return (
                                            <label key={assignee.id} className="hover:bg-muted/50 flex items-start gap-3 rounded-md p-2">
                                                <Checkbox
                                                    checked={checked}
                                                    disabled={assigneeId === data.assigned_to}
                                                    onCheckedChange={(value) => toggleAssignee(assigneeId, value === true)}
                                                />
                                                <span className="grid gap-0.5 text-sm">
                                                    <span className="font-medium">{assignee.name}</span>
                                                    <span className="text-muted-foreground">{assignee.email}</span>
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                                <InputError message={errors.assignee_ids} />
                            </div>

                            {assignees.length === 0 && (
                                <p className="text-destructive text-sm">No approved employees are available for assignment.</p>
                            )}

                            <div className="grid gap-3">
                                <div className="flex items-center justify-between gap-3">
                                    <Label>Action Items</Label>
                                    <Button type="button" variant="outline" size="sm" onClick={addActionItem}>
                                        <Plus />
                                        Add Item
                                    </Button>
                                </div>
                                <div className="grid gap-3 rounded-md border p-3">
                                    {data.action_items.length === 0 ? (
                                        <p className="text-muted-foreground text-sm">No action items added.</p>
                                    ) : (
                                        data.action_items.map((item, index) => {
                                            const error = errors[`action_items.${index}.title` as keyof typeof errors];

                                            return (
                                                <div key={index} className="grid gap-2">
                                                    <div className="flex gap-2">
                                                        <Input
                                                            value={item.title}
                                                            onChange={(event) => updateActionItem(index, event.target.value)}
                                                            placeholder="Checklist item"
                                                        />
                                                        <Button type="button" variant="outline" size="icon" onClick={() => removeActionItem(index)}>
                                                            <Trash2 />
                                                            <span className="sr-only">Remove action item</span>
                                                        </Button>
                                                    </div>
                                                    <InputError message={error} />
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                                <InputError message={errors.action_items} />
                            </div>

                            <div className="flex justify-end gap-2 border-t pt-5">
                                <Button asChild type="button" variant="outline">
                                    <Link href="/tasks">Cancel</Link>
                                </Button>
                                <Button type="submit" disabled={processing || assignees.length === 0}>
                                    <Save />
                                    Create Task
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
