import { Link, useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { index as billingIndex } from '@/routes/clinic/billing';
import onboarding from '@/routes/onboarding';
import type { AvailableProcedure, OnboardingClinic } from '@/types/onboarding';

interface ProceduresStepProps {
    clinic: OnboardingClinic;
    availableProcedures: AvailableProcedure[];
    maxProcedures: number | null;
    planName: string;
    onBack: () => void;
    onNext: () => void;
}

export default function ProceduresStep({
    clinic,
    availableProcedures,
    maxProcedures,
    planName,
    onBack,
    onNext,
}: ProceduresStepProps) {
    const { data, setData, patch, processing, errors } = useForm({
        procedures_enabled: clinic.procedures_enabled,
        lead_capture_position: clinic.lead_capture_position || 'end',
        coordinator_emails: clinic.coordinator_emails ?? [],
    });

    const [newEmail, setNewEmail] = useState('');

    const limitReached =
        maxProcedures !== null &&
        data.procedures_enabled.length >= maxProcedures;

    const toggleProcedure = (slug: string) => {
        const exists = data.procedures_enabled.includes(slug);

        if (exists) {
            setData(
                'procedures_enabled',
                data.procedures_enabled.filter((s) => s !== slug),
            );

            return;
        }

        if (limitReached) {
            return;
        }

        setData('procedures_enabled', [...data.procedures_enabled, slug]);
    };

    const addEmail = () => {
        const trimmed = newEmail.trim();

        if (trimmed && !data.coordinator_emails.includes(trimmed)) {
            setData('coordinator_emails', [...data.coordinator_emails, trimmed]);
            setNewEmail('');
        }
    };

    const removeEmail = (email: string) => {
        setData(
            'coordinator_emails',
            data.coordinator_emails.filter((e) => e !== email),
        );
    };

    const proceduresByCategory = availableProcedures.reduce(
        (acc, proc) => {
            if (!acc[proc.category]) {
                acc[proc.category] = [];
            }

            acc[proc.category].push(proc);

            return acc;
        },
        {} as Record<string, AvailableProcedure[]>,
    );

    const submit = (advance: boolean) => {
        patch(onboarding.procedures.update.url(), {
            preserveScroll: true,
            onSuccess: () => {
                if (advance) {
                    onNext();
                }
            },
        });
    };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="text-xl font-semibold text-[#F5F0E8]">
                        Procedures &amp; Intake Preferences
                    </h2>
                    <p className="mt-1 text-sm text-zinc-400">
                        Choose which procedures patients can submit evaluations
                        for and who receives alerts.
                    </p>
                </div>
                <Badge
                    variant="outline"
                    className="border-[#C9A84C]/40 bg-[#C9A84C]/10 text-[#C9A84C]"
                >
                    {maxProcedures === null
                        ? `${data.procedures_enabled.length} selected (${planName})`
                        : `${data.procedures_enabled.length} / ${maxProcedures} procedures (${planName})`}
                </Badge>
            </div>

            {limitReached && (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-200">
                    <span>
                        Your {planName} plan supports up to {maxProcedures}{' '}
                        active procedure{maxProcedures === 1 ? '' : 's'}. Uncheck
                        one to switch, or upgrade anytime.
                    </span>
                    <Link
                        href={billingIndex.url()}
                        className="font-semibold text-[#C9A84C] underline underline-offset-4"
                    >
                        View plans
                    </Link>
                </div>
            )}

            {/* Procedures */}
            <div className="space-y-4">
                {Object.entries(proceduresByCategory).map(
                    ([category, procs]) => (
                        <div key={category} className="space-y-2">
                            <p className="text-xs font-semibold tracking-wider text-zinc-400 uppercase">
                                {category}
                            </p>
                            <div className="grid gap-2.5 sm:grid-cols-2">
                                {procs.map((proc) => {
                                    const checked =
                                        data.procedures_enabled.includes(
                                            proc.slug,
                                        );
                                    const disabled = !checked && limitReached;

                                    return (
                                        <label
                                            key={proc.slug}
                                            className={cn(
                                                'flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-all',
                                                checked
                                                    ? 'border-[#0E9E8E] bg-[#0E9E8E]/10 text-[#F5F0E8]'
                                                    : 'border-zinc-800 bg-[#0A0A0F]/60 text-zinc-300',
                                                disabled &&
                                                    'cursor-not-allowed opacity-50',
                                            )}
                                        >
                                            <Checkbox
                                                checked={checked}
                                                disabled={disabled}
                                                onCheckedChange={() =>
                                                    toggleProcedure(proc.slug)
                                                }
                                            />
                                            <span className="text-sm font-medium">
                                                {proc.label}
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                        </div>
                    ),
                )}
                <InputError message={errors.procedures_enabled} />
            </div>

            {/* Lead capture position */}
            <div className="space-y-2">
                <Label className="text-[#F5F0E8]">Lead Capture Timing</Label>
                <div className="grid gap-3 sm:grid-cols-2">
                    {[
                        {
                            value: 'end' as const,
                            title: 'Quality First (End)',
                            desc: 'Patients complete quiz & photos first, then enter contact details.',
                        },
                        {
                            value: 'beginning' as const,
                            title: 'Volume First (Beginning)',
                            desc: 'Capture patient contact info upfront before the assessment.',
                        },
                    ].map((opt) => (
                        <button
                            key={opt.value}
                            type="button"
                            onClick={() =>
                                setData('lead_capture_position', opt.value)
                            }
                            className={cn(
                                'rounded-xl border p-4 text-left transition-all',
                                data.lead_capture_position === opt.value
                                    ? 'border-[#C9A84C] bg-[#C9A84C]/10 text-[#F5F0E8]'
                                    : 'border-zinc-800 bg-[#0A0A0F]/60 text-zinc-400 hover:border-zinc-700',
                            )}
                        >
                            <p className="text-sm font-semibold">{opt.title}</p>
                            <p className="mt-1 text-xs text-zinc-400">
                                {opt.desc}
                            </p>
                        </button>
                    ))}
                </div>
                <InputError message={errors.lead_capture_position} />
            </div>

            {/* Coordinator emails */}
            <div className="space-y-2">
                <Label htmlFor="coord_email" className="text-[#F5F0E8]">
                    Coordinator Notification Emails (optional)
                </Label>
                <p className="text-xs text-zinc-400">
                    Receive HIPAA-safe &ldquo;New Evaluation Ready&rdquo; alerts
                    (link only, zero PHI in email body).
                </p>
                <div className="flex gap-2">
                    <Input
                        id="coord_email"
                        type="email"
                        value={newEmail}
                        onChange={(e) => setNewEmail(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                addEmail();
                            }
                        }}
                        placeholder="coordinator@yourclinic.com"
                        className="max-w-sm border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        onClick={addEmail}
                        className="border-zinc-700 text-[#F5F0E8] hover:bg-zinc-800"
                    >
                        <Plus className="mr-1 h-4 w-4" />
                        Add
                    </Button>
                </div>

                {data.coordinator_emails.length > 0 && (
                    <div className="flex flex-wrap gap-2 pt-1">
                        {data.coordinator_emails.map((email) => (
                            <span
                                key={email}
                                className="inline-flex items-center gap-1.5 rounded-full border border-zinc-700 bg-zinc-900 px-3 py-1 text-xs text-[#F5F0E8]"
                            >
                                {email}
                                <button
                                    type="button"
                                    onClick={() => removeEmail(email)}
                                    aria-label={`Remove ${email}`}
                                    className="text-zinc-400 hover:text-red-400"
                                >
                                    <X className="h-3.5 w-3.5" />
                                </button>
                            </span>
                        ))}
                    </div>
                )}
                <InputError message={errors.coordinator_emails} />
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800/80 pt-5">
                <Button
                    type="button"
                    variant="ghost"
                    onClick={onBack}
                    className="text-zinc-300 hover:bg-zinc-800 hover:text-[#F5F0E8]"
                >
                    ← Back
                </Button>
                <div className="flex items-center gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={processing}
                        onClick={() => submit(false)}
                        className="border-zinc-700 text-[#F5F0E8] hover:bg-zinc-800"
                    >
                        Save Draft
                    </Button>
                    <Button
                        type="button"
                        disabled={processing}
                        onClick={() => submit(true)}
                        className="bg-[#C9A84C] font-semibold text-[#0A0A0F] hover:bg-[#C9A84C]/90"
                    >
                        {processing ? 'Saving...' : 'Save & Continue →'}
                    </Button>
                </div>
            </div>
        </div>
    );
}
