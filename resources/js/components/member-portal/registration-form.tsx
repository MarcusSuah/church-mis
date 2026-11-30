import { CheckCircle2, Clock, Mail, ShieldAlert } from 'lucide-react';
import RegistrationWizard from '@/components/members/registration-wizard';
import { formatLongDate } from '@/lib/format';
import type { PortalMember } from '@/components/member-portal/types';
import type { Member } from '@/types';

type Account = { name: string; email: string };
type Church = { name: string; email?: string | null };

/* ------------------------------------------------------------------ */
/*  No membership record yet → the public registration wizard          */
/* ------------------------------------------------------------------ */

export function PortalRegistration({
    account,
    church,
    emailTaken,
}: {
    account: Account;
    church: Church;
    emailTaken: boolean;
}) {
    if (emailTaken) {
        return (
            <section className="card p-5 sm:p-6">
                <div className="flex items-start gap-3 text-sm">
                    <ShieldAlert className="mt-0.5 size-5 shrink-0 text-warning" />
                    <div>
                        <h2 className="text-base font-semibold text-foreground">
                            Your membership account needs approval
                        </h2>
                        <p className="mt-1 text-muted-foreground">
                            Your membership account for{" "}
                            <strong>{account.email}</strong> has been created successfully.
                            Please contact the church office so they can approve your account.
                        </p>
                        <ContactLine church={church} />
                    </div>
                </div>
            </section>
        );
    }

    return (
        <section className="card p-5 sm:p-6">
            <div className="mb-6">
                <h2 className="text-lg font-bold text-foreground">
                    Join Our Family
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    Complete your membership registration. Your member portal
                    opens once the church office has approved it (usually within
                    3–5 working days).
                </p>
            </div>
            <RegistrationWizard
                mode="portal"
                churchName={church.name}
                account={account}
                // The page reloads with the new (pending) registration.
                onSaved={() => window.scrollTo({ top: 0 })}
            />
        </section>
    );
}

/* ------------------------------------------------------------------ */
/*  Registered but not approved (or not active) → status only          */
/* ------------------------------------------------------------------ */

export function RegistrationStatus({
    member,
    church,
}: {
    member: PortalMember;
    church: Church;
}) {
    const awaiting = ['Pending', 'Under Review'].includes(member.status);

    return (
        <div className="space-y-6">
            <StatusBanner status={member.status as Member['status']} />
            <section className="card p-5 sm:p-6">
                <h2 className="text-base font-semibold text-foreground">
                    {awaiting
                        ? 'Your registration is being reviewed'
                        : 'Your member portal is not available'}
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    {awaiting
                        ? 'Your attendance, giving, prayer requests and documents will appear here once your membership has been approved.'
                        : 'Your member portal opens again once your membership is active.'}
                </p>
                <dl className="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <Detail label="Name" value={member.full_name} />
                    <Detail label="Status" value={member.status} />
                    <Detail
                        label="Reference number"
                        value={member.reg_ref}
                        mono
                    />
                    <Detail
                        label="Submitted"
                        value={
                            member.submitted_at
                                ? formatLongDate(member.submitted_at)
                                : null
                        }
                    />
                    <Detail label="Email" value={member.email} />
                    <Detail
                        label="Membership type"
                        value={member.membership_type}
                    />
                </dl>
                <ContactLine church={church} />
            </section>
        </div>
    );
}

function Detail({
    label,
    value,
    mono = false,
}: {
    label: string;
    value: string | null | undefined;
    mono?: boolean;
}) {
    return (
        <div>
            <dt className="text-[11px] tracking-wide text-muted-foreground uppercase">
                {label}
            </dt>
            <dd
                className={`break-words text-foreground ${mono ? 'font-mono font-semibold' : ''}`}
            >
                {value || '—'}
            </dd>
        </div>
    );
}

function ContactLine({ church }: { church: Church }) {
    if (!church.email) {
        return null;
    }
    return (
        <p className="mt-5 flex items-center gap-2 text-xs text-muted-foreground">
            <Mail className="size-3.5" />
            Questions? Contact us at{' '}
            <a
                href={`mailto:${church.email}`}
                className="text-accent hover:underline"
            >
                {church.email}
            </a>
        </p>
    );
}

export function StatusBanner({ status }: { status: Member['status'] }) {
    if (status === 'Pending' || status === 'Under Review') {
        return (
            <div className="flex items-start gap-3 rounded-xl border border-amber-300/50 bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                <Clock className="mt-0.5 size-4 shrink-0" />
                Your registration is {status.toLowerCase()}. The church office
                will contact you once it has been reviewed.
            </div>
        );
    }
    if (
        status === 'Rejected' ||
        status === 'Suspended' ||
        status === 'Inactive'
    ) {
        return (
            <div className="flex items-start gap-3 rounded-xl border border-red-300/50 bg-red-50 p-4 text-sm text-red-900 dark:bg-red-950/30 dark:text-red-200">
                <ShieldAlert className="mt-0.5 size-4 shrink-0" />
                Your membership is currently {status.toLowerCase()}. Please
                contact the church office if you think this is a mistake.
            </div>
        );
    }
    return (
        <div className="flex items-start gap-3 rounded-xl border border-emerald-300/50 bg-emerald-50 p-4 text-sm text-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">
            <CheckCircle2 className="mt-0.5 size-4 shrink-0" />
            Your membership is {status.toLowerCase()}. Welcome!
        </div>
    );
}
