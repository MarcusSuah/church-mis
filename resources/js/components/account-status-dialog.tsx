import { usePage } from '@inertiajs/react';
import { Clock, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { cn } from '@/lib/utils';

/**
 * A popup explaining why someone can't sign in or register: their registration is still
 * awaiting approval ("pending_approval" error), or their membership is suspended,
 * inactive or rejected ("account" error). The server sends these as validation errors;
 * the popup opens again on every new response that carries one.
 */
export default function AccountStatusDialog() {
    const { errors, church } = usePage<{
        errors: Record<string, string>;
        church?: { email?: string | null };
    }>().props;
    const contactEmail = church?.email;
    // The errors object is replaced on every response, so a dismissed popup
    // stays closed until the next submission brings the notice back.
    const [dismissed, setDismissed] = useState<object | null>(null);

    const pending = Boolean(errors?.pending_approval);
    const message = errors?.pending_approval ?? errors?.account;
    const open = Boolean(message) && dismissed !== errors;

    return (
        <AlertDialog
            open={open}
            onOpenChange={(isOpen) => !isOpen && setDismissed(errors)}
        >
            <AlertDialogContent data-test="account-status-dialog">
                <AlertDialogHeader className="items-center text-center sm:items-center sm:text-center">
                    <div
                        className={cn(
                            'mb-1 flex size-12 items-center justify-center rounded-full',
                            pending
                                ? 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'
                                : 'bg-destructive/10 text-destructive',
                        )}
                    >
                        {pending ? (
                            <Clock className="size-6" />
                        ) : (
                            <ShieldAlert className="size-6" />
                        )}
                    </div>
                    <AlertDialogTitle>
                        {pending ? 'Awaiting approval' : 'Account not active'}
                    </AlertDialogTitle>
                    <AlertDialogDescription>{message}</AlertDialogDescription>
                    {contactEmail && (
                        <p className="text-xs text-muted-foreground">
                            Church office:{' '}
                            <a
                                href={`mailto:${contactEmail}`}
                                className="font-medium text-primary hover:underline"
                            >
                                {contactEmail}
                            </a>
                        </p>
                    )}
                </AlertDialogHeader>
                <AlertDialogFooter className="sm:justify-center">
                    <AlertDialogAction data-test="account-status-dialog-close">
                        OK
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
