import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Pencil, Plus, Search, ShieldCheck, Trash2, UserCheck, X } from 'lucide-react';
import { FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'User Management',
        href: '/users',
    },
];

interface UserRow {
    id: number;
    name: string;
    email: string;
    is_approved: boolean;
    roles: string[];
    created_at: string | null;
}

interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    to: number | null;
    total: number;
}

interface UserIndexProps {
    users: {
        data: UserRow[];
        meta: PaginationMeta;
        links: {
            prev: string | null;
            next: string | null;
        };
    };
    filters: {
        role: string | null;
        is_approved: boolean | null;
        search: string;
    };
    roleOptions: string[];
    canCreateUsers: boolean;
    canManageUsers: boolean;
}

function formatLabel(value: string) {
    return value
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

function approvalFilterValue(value: boolean | null) {
    if (value === true) {
        return 'approved';
    }

    if (value === false) {
        return 'pending';
    }

    return 'all';
}

export default function UserIndex({ users, filters, roleOptions, canCreateUsers, canManageUsers }: UserIndexProps) {
    const { auth } = usePage<SharedData>().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [role, setRole] = useState(filters.role ?? 'all');
    const [approval, setApproval] = useState(approvalFilterValue(filters.is_approved));

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/users',
            {
                search: search || undefined,
                role: role === 'all' ? undefined : role,
                is_approved: approval === 'all' ? undefined : approval === 'approved' ? 1 : 0,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    const approveUser = (user: UserRow, selectedRole: 'manager' | 'employee') => {
        router.patch(
            `/users/${user.id}/approval`,
            {
                role: selectedRole,
            },
            {
                preserveScroll: true,
            },
        );
    };

    const deleteUser = (user: UserRow) => {
        if (!window.confirm(`Delete "${user.name}"? This removes the user account.`)) {
            return;
        }

        router.delete(`/users/${user.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="User Management" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-2xl font-semibold">User Management</h1>
                        <p className="text-muted-foreground text-sm">Review access, roles, and approval status.</p>
                    </div>

                    {canCreateUsers && (
                        <Button asChild>
                            <Link href="/users/create">
                                <Plus />
                                Add User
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
                                <Label htmlFor="user-search">Search</Label>
                                <Input
                                    id="user-search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Name or email"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label>Role</Label>
                                <Select value={role} onValueChange={setRole}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Any role</SelectItem>
                                        {roleOptions.map((option) => (
                                            <SelectItem key={option} value={option}>
                                                {formatLabel(option)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-2">
                                <Label>Approval</Label>
                                <Select value={approval} onValueChange={setApproval}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Any status</SelectItem>
                                        <SelectItem value="approved">Approved</SelectItem>
                                        <SelectItem value="pending">Pending</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex gap-2">
                                <Button type="submit">
                                    <Search />
                                    Apply
                                </Button>
                                <Button asChild type="button" variant="outline" size="icon">
                                    <Link href="/users">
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
                        <CardTitle className="text-base">Users</CardTitle>
                        <p className="text-muted-foreground text-sm">
                            {users.meta.from ?? 0}-{users.meta.to ?? 0} of {users.meta.total}
                        </p>
                    </CardHeader>
                    <CardContent>
                        {users.data.length === 0 ? (
                            <p className="text-muted-foreground py-10 text-center text-sm">No users found.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[860px] text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            <th className="py-3 pr-4 font-medium">User</th>
                                            <th className="py-3 pr-4 font-medium">Roles</th>
                                            <th className="py-3 pr-4 font-medium">Approval</th>
                                            <th className="py-3 pr-4 font-medium">Created</th>
                                            {canManageUsers && <th className="py-3 pl-4 text-right font-medium">Actions</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {users.data.map((user) => (
                                            <tr key={user.id}>
                                                <td className="py-4 pr-4 align-top">
                                                    <div className="space-y-1">
                                                        <p className="font-medium">{user.name}</p>
                                                        <p className="text-muted-foreground">{user.email}</p>
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <div className="flex flex-wrap gap-1.5">
                                                        {user.roles.length > 0 ? (
                                                            user.roles.map((userRole) => (
                                                                <Badge key={userRole} variant="outline">
                                                                    {formatLabel(userRole)}
                                                                </Badge>
                                                            ))
                                                        ) : (
                                                            <span className="text-muted-foreground">No roles</span>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="py-4 pr-4 align-top">
                                                    <Badge variant={user.is_approved ? 'default' : 'secondary'}>
                                                        {user.is_approved ? 'Approved' : 'Pending'}
                                                    </Badge>
                                                </td>
                                                <td className="py-4 pr-4 align-top">{user.created_at ?? '-'}</td>
                                                {canManageUsers && (
                                                    <td className="py-4 pl-4 text-right align-top">
                                                        <div className="flex flex-wrap justify-end gap-2">
                                                            {!user.is_approved && (
                                                                <>
                                                                    <Button
                                                                        type="button"
                                                                        variant="secondary"
                                                                        size="sm"
                                                                        onClick={() => approveUser(user, 'employee')}
                                                                    >
                                                                        <UserCheck />
                                                                        Employee
                                                                    </Button>
                                                                    <Button type="button" size="sm" onClick={() => approveUser(user, 'manager')}>
                                                                        <ShieldCheck />
                                                                        Manager
                                                                    </Button>
                                                                </>
                                                            )}
                                                            <Button asChild variant="outline" size="sm">
                                                                <Link href={`/users/${user.id}/edit`}>
                                                                    <Pencil />
                                                                    Edit
                                                                </Link>
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="destructive"
                                                                size="sm"
                                                                disabled={user.id === auth.user.id}
                                                                onClick={() => deleteUser(user)}
                                                            >
                                                                <Trash2 />
                                                                Delete
                                                            </Button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        <div className="mt-6 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-muted-foreground text-sm">
                                Page {users.meta.current_page} of {users.meta.last_page}
                            </p>
                            <div className="flex gap-2">
                                <Button asChild variant="outline" size="sm" disabled={!users.links.prev}>
                                    {users.links.prev ? (
                                        <Link href={users.links.prev}>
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
                                <Button asChild variant="outline" size="sm" disabled={!users.links.next}>
                                    {users.links.next ? (
                                        <Link href={users.links.next}>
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
