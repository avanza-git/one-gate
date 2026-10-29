import { Head } from '@inertiajs/react';
import ClientController from '@/actions/App/Http/Controllers/Admin/ClientController';
import ClientForm from '@/components/admin/client-form';
import Heading from '@/components/heading';
import { create, index } from '@/routes/admin/clients';

export default function CreateClient() {
    return (
        <>
            <Head title="New client" />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading
                    title="New client"
                    description="Register an application that will use OpenID Connect to sign users in"
                />
                <ClientForm
                    form={ClientController.store.form()}
                    submitLabel="Create client"
                />
            </div>
        </>
    );
}

CreateClient.layout = {
    breadcrumbs: [
        { title: 'Clients', href: index() },
        { title: 'New', href: create() },
    ],
};
