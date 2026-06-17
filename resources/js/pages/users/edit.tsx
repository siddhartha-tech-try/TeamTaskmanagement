import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { FormEvent } from 'react';

interface ManagedUser {
    id: number;
    name: string;
    email: string;
    is_approved: boolean;
    roles: string[];
    created_at: string | null;
}

interface EditUserProps {
    managedUser: ManagedUser;
    roleOptions: string[];
}

function formatLabel(value: string) {
    return value
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

export default function EditUser({ managedUser, roleOptions }: EditUserProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
        },
        {
            title: 'User Management',
            href: '/users',
        },
        {
            title: 'Edit User',
            href: `/users/${managedUser.id}/edit`,
        },
    ];

    const { data, setData, patch, processing, errors } = useForm({
        name: managedUser.name,
        email: managedUser.email,
        password: '',
        roles: managedUser.roles.length > 0 ? managedUser.roles : ['employee'],
    });

    const toggleRole = (role: string, checked: boolean) => {
        if (!checked && data.roles.length === 1 && data.roles.includes(role)) {
            return;
        }

        setData('roles', checked ? Array.from(new Set([...data.roles, role])) : data.roles.filter((selectedRole) => selectedRole !== role));
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        patch(`/users/${managedUser.id}`);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Edit User" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">Edit User</h1>
                        <p className="text-muted-foreground text-sm">Update profile access, credentials, and roles.</p>
                    </div>

                    <Button asChild variant="outline">
                        <Link href="/users">
                            <ArrowLeft />
                            Back to Users
                        </Link>
                    </Button>
                </div>

                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle className="text-base">User Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input id="name" value={data.name} onChange={(event) => setData('name', event.target.value)} autoFocus />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input id="email" type="email" value={data.email} onChange={(event) => setData('email', event.target.value)} />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    placeholder="Leave blank to keep current password"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-3">
                                <Label>Roles</Label>
                                <div className="grid gap-3 rounded-md border p-3 sm:grid-cols-3">
                                    {roleOptions.map((role) => (
                                        <label key={role} className="hover:bg-muted/50 flex items-center gap-3 rounded-md p-2">
                                            <Checkbox
                                                checked={data.roles.includes(role)}
                                                onCheckedChange={(value) => toggleRole(role, value === true)}
                                            />
                                            <span className="text-sm font-medium">{formatLabel(role)}</span>
                                        </label>
                                    ))}
                                </div>
                                <InputError message={errors.roles} />
                            </div>

                            <div className="flex justify-end gap-2 border-t pt-5">
                                <Button asChild type="button" variant="outline">
                                    <Link href="/users">Cancel</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    <Save />
                                    Save Changes
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
