import { usePage } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';

export default function SecretNotice() {
    const { flash } = usePage();
    const secret = flash.clientSecret as string | undefined;

    if (!secret) {
        return null;
    }

    return (
        <Alert>
            <KeyRound />
            <AlertTitle>Copy the client secret now</AlertTitle>
            <AlertDescription>
                <p>It will not be shown again.</p>
                <code
                    className="mt-2 block rounded bg-muted px-2 py-1 font-mono text-sm break-all text-foreground select-all"
                    data-test="client-secret"
                >
                    {secret}
                </code>
            </AlertDescription>
        </Alert>
    );
}
