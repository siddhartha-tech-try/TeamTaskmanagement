import TextLink from '@/components/text-link';
import AuthLayout from '@/layouts/auth-layout';
import { Head } from '@inertiajs/react';

export default function PendingApproval() {
    return (
        <AuthLayout title="Approval pending" description="Your account has been created and is waiting for admin approval.">
            <Head title="Approval pending" />

            <div className="space-y-6 text-center">
                <p className="text-muted-foreground text-sm">
                    You will be able to access the task management features after an admin approves your account.
                </p>

                <TextLink href={route('logout')} method="post" className="mx-auto block text-sm">
                    Log out
                </TextLink>
            </div>
        </AuthLayout>
    );
}
