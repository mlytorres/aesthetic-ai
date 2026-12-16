import { router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileCheck2,
    Loader2,
    Lock,
    RefreshCw,
    ShieldCheck,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import onboarding from '@/routes/onboarding';
import type { BaaSummary, BusinessAssociateInfo } from '@/types/onboarding';

interface BaaStepProps {
    clinicName: string;
    baa: BaaSummary;
    baaTemplateHtml: string;
    businessAssociate: BusinessAssociateInfo;
    currentUser: {
        name: string;
        email: string;
        role: string;
        is_owner: boolean;
        email_verified: boolean;
    };
    onBack: () => void;
    onNext: () => void;
}

export default function BaaStep({
    clinicName,
    baa,
    baaTemplateHtml,
    businessAssociate,
    currentUser,
    onBack,
    onNext,
}: BaaStepProps) {
    const { data, setData, post, processing, errors } = useForm({
        legal_entity_name: clinicName,
        business_address: '',
        signer_name: currentUser.name,
        signer_title: '',
        typed_signature: '',
        esign_consent_accepted: false,
        authority_attested: false,
    });

    const signaturesMatch =
        data.typed_signature.trim() !== '' &&
        data.typed_signature.trim().toLowerCase() ===
            data.signer_name.trim().toLowerCase();

    const handleExecute = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post(onboarding.baa.execute.url(), {
            preserveScroll: true,
        });
    };

    const handleRetryPdf = () => {
        router.post(
            onboarding.baa.retry.url(),
            {},
            {
                preserveScroll: true,
            },
        );
    };

    const handleRefreshStatus = () => {
        router.reload({ only: ['baa'] });
    };

    if (baa.executed && baa.execution) {
        const exec = baa.execution;

        return (
            <div className="space-y-6">
                <div className="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-6">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="flex items-start gap-3">
                            <CheckCircle2 className="mt-0.5 h-6 w-6 shrink-0 text-emerald-400" />
                            <div>
                                <h2 className="text-lg font-semibold text-[#F5F0E8]">
                                    HIPAA Business Associate Agreement Executed
                                </h2>
                                <p className="mt-1 text-sm text-emerald-200/80">
                                    Your clinic&rsquo;s patient intake portal is
                                    unlocked and compliant for PHI submissions.
                                </p>
                            </div>
                        </div>
                        <Badge className="bg-emerald-500/20 text-emerald-300">
                            Version {exec.baa_version}
                        </Badge>
                    </div>

                    <div className="mt-5 grid gap-3 rounded-lg border border-emerald-500/20 bg-[#0A0A0F]/60 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <p className="text-zinc-400">Covered Entity</p>
                            <p className="mt-0.5 font-medium text-[#F5F0E8]">
                                {exec.legal_entity_name ?? clinicName}
                            </p>
                        </div>
                        <div>
                            <p className="text-zinc-400">Execution Method</p>
                            <p className="mt-0.5 font-medium text-[#F5F0E8]">
                                {exec.execution_method === 'digital'
                                    ? 'Digital ESIGN / UETA'
                                    : 'Executed PDF Upload'}
                            </p>
                        </div>
                        {exec.signer_name && (
                            <div>
                                <p className="text-zinc-400">Authorized Signer</p>
                                <p className="mt-0.5 font-medium text-[#F5F0E8]">
                                    {exec.signer_name}
                                    {exec.signer_title
                                        ? ` (${exec.signer_title})`
                                        : ''}
                                </p>
                            </div>
                        )}
                        {exec.signed_at && (
                            <div>
                                <p className="text-zinc-400">Executed At</p>
                                <p className="mt-0.5 font-medium text-[#F5F0E8]">
                                    {new Date(exec.signed_at).toLocaleString()}
                                </p>
                            </div>
                        )}
                        {exec.document_sha256 && (
                            <div className="sm:col-span-2">
                                <p className="text-zinc-400">
                                    Countersigned PDF SHA-256
                                </p>
                                <p className="mt-0.5 break-all font-mono text-[11px] text-zinc-300">
                                    {exec.document_sha256}
                                </p>
                            </div>
                        )}
                    </div>

                    <div className="mt-5 flex flex-wrap items-center gap-3">
                        {exec.has_document ? (
                            <Button
                                asChild
                                className="bg-[#0E9E8E] font-semibold text-[#0A0A0F] hover:bg-[#0E9E8E]/90"
                            >
                                <a href={onboarding.baa.download.url()}>
                                    <Download className="mr-2 h-4 w-4" />
                                    Download Countersigned BAA PDF
                                </a>
                            </Button>
                        ) : exec.document_status === 'failed' ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={handleRetryPdf}
                                className="border-amber-500/40 text-amber-300 hover:bg-amber-500/10"
                            >
                                <RefreshCw className="mr-2 h-4 w-4" />
                                Retry PDF Generation
                            </Button>
                        ) : (
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="inline-flex items-center gap-2 text-xs text-zinc-300">
                                    <Loader2 className="h-4 w-4 animate-spin text-[#C9A84C]" />
                                    Generating countersigned PDF copy...
                                </span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={handleRefreshStatus}
                                    className="border-zinc-700 text-zinc-200 hover:bg-zinc-800"
                                >
                                    <RefreshCw className="mr-1.5 h-3.5 w-3.5" />
                                    Refresh status
                                </Button>
                            </div>
                        )}
                    </div>
                </div>

                <div className="flex items-center justify-between border-t border-zinc-800/80 pt-5">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={onBack}
                        className="text-zinc-300 hover:bg-zinc-800 hover:text-[#F5F0E8]"
                    >
                        ← Back
                    </Button>
                    <Button
                        type="button"
                        onClick={onNext}
                        className="bg-[#C9A84C] font-semibold text-[#0A0A0F] hover:bg-[#C9A84C]/90"
                    >
                        Continue to Team Setup →
                    </Button>
                </div>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="flex items-center gap-2 text-xl font-semibold text-[#F5F0E8]">
                        <ShieldCheck className="h-5 w-5 text-[#C9A84C]" />
                        Digital HIPAA Business Associate Agreement
                    </h2>
                    <p className="mt-1 text-sm text-zinc-400">
                        Required before accepting live patient intake
                        submissions. Review and sign below for instant
                        activation.
                    </p>
                </div>
                <Badge
                    variant="outline"
                    className="border-[#C9A84C]/40 bg-[#C9A84C]/10 text-[#C9A84C]"
                >
                    Template v{baa.current_version}
                </Badge>
            </div>

            {!baa.can_sign && (
                <div className="flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">
                    <Lock className="mt-0.5 h-5 w-5 shrink-0 text-amber-400" />
                    <div>
                        <p className="font-semibold">
                            Clinic Owner Signature Required
                        </p>
                        <p className="mt-1 text-xs text-amber-200/80">
                            {!currentUser.is_owner
                                ? `You are signed in as ${currentUser.role}. Only a verified Clinic Owner can legally execute the HIPAA BAA. You can finish clinic profile, procedures, and team setup now, then ask your Clinic Owner to sign.`
                                : 'Please verify your email address before executing the HIPAA BAA.'}
                        </p>
                    </div>
                </div>
            )}

            {/* Scrollable legal document */}
            <div className="overflow-hidden rounded-xl border border-zinc-800 bg-[#0A0A0F]">
                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-800 bg-zinc-900/70 px-4 py-2.5 text-xs text-zinc-300">
                    <span className="flex items-center gap-1.5 font-medium">
                        <FileCheck2 className="h-4 w-4 text-[#0E9E8E]" />
                        Between {data.legal_entity_name || clinicName} and{' '}
                        {businessAssociate.legal_name}
                    </span>
                    <span className="text-zinc-400">
                        ESIGN / UETA Electronic Agreement
                    </span>
                </div>
                <div
                    className="max-h-72 overflow-y-auto px-5 py-4 text-xs leading-relaxed text-zinc-300 [&_h2]:mb-3 [&_h2]:text-sm [&_h2]:font-bold [&_h2]:text-[#F5F0E8] [&_h3]:mt-4 [&_h3]:mb-1.5 [&_h3]:text-xs [&_h3]:font-semibold [&_h3]:text-[#C9A84C] [&_li]:mb-1 [&_p]:mb-2 [&_ul]:mb-2 [&_ul]:list-disc [&_ul]:pl-5"
                    dangerouslySetInnerHTML={{ __html: baaTemplateHtml }}
                />
            </div>

            {baa.can_sign ? (
                <form onSubmit={handleExecute} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label
                                htmlFor="legal_entity_name"
                                className="text-[#F5F0E8]"
                            >
                                Legal Entity Name (Covered Entity)
                            </Label>
                            <Input
                                id="legal_entity_name"
                                required
                                value={data.legal_entity_name}
                                onChange={(e) =>
                                    setData('legal_entity_name', e.target.value)
                                }
                                placeholder="Miami Aesthetic Center, PLLC"
                                className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                            />
                            <InputError message={errors.legal_entity_name} />
                        </div>

                        <div className="grid gap-2">
                            <Label
                                htmlFor="business_address"
                                className="text-[#F5F0E8]"
                            >
                                Legal Business Address
                            </Label>
                            <Input
                                id="business_address"
                                required
                                value={data.business_address}
                                onChange={(e) =>
                                    setData('business_address', e.target.value)
                                }
                                placeholder="123 Brickell Ave, Suite 400, Miami, FL 33131"
                                className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                            />
                            <InputError message={errors.business_address} />
                        </div>

                        <div className="grid gap-2">
                            <Label
                                htmlFor="signer_name"
                                className="text-[#F5F0E8]"
                            >
                                Authorized Signer Full Name
                            </Label>
                            <Input
                                id="signer_name"
                                required
                                value={data.signer_name}
                                onChange={(e) =>
                                    setData('signer_name', e.target.value)
                                }
                                placeholder="Dr. Jane Smith"
                                className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                            />
                            <InputError message={errors.signer_name} />
                        </div>

                        <div className="grid gap-2">
                            <Label
                                htmlFor="signer_title"
                                className="text-[#F5F0E8]"
                            >
                                Signer Title / Role
                            </Label>
                            <Input
                                id="signer_title"
                                required
                                value={data.signer_title}
                                onChange={(e) =>
                                    setData('signer_title', e.target.value)
                                }
                                placeholder="Medical Director / Managing Partner"
                                className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                            />
                            <InputError message={errors.signer_title} />
                        </div>
                    </div>

                    <div className="grid gap-2 rounded-xl border border-zinc-800 bg-[#0A0A0F]/80 p-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <Label
                                htmlFor="typed_signature"
                                className="text-[#F5F0E8]"
                            >
                                Electronic Signature (Type your full legal name)
                            </Label>
                            {data.typed_signature.trim() !== '' && (
                                <span
                                    className={
                                        signaturesMatch
                                            ? 'text-xs font-medium text-emerald-400'
                                            : 'text-xs font-medium text-amber-400'
                                    }
                                >
                                    {signaturesMatch
                                        ? 'Matches signer name'
                                        : 'Must match Authorized Signer Full Name'}
                                </span>
                            )}
                        </div>
                        <Input
                            id="typed_signature"
                            required
                            value={data.typed_signature}
                            onChange={(e) =>
                                setData('typed_signature', e.target.value)
                            }
                            placeholder={data.signer_name || 'Dr. Jane Smith'}
                            className="border-zinc-800 bg-zinc-950 font-serif text-lg italic text-[#C9A84C]"
                        />
                        <InputError message={errors.typed_signature} />
                        <p className="text-xs text-zinc-500">
                            Auto-countersigned on execution by{' '}
                            {businessAssociate.officer_name} (
                            {businessAssociate.officer_title}) for{' '}
                            {businessAssociate.legal_name}.
                        </p>
                    </div>

                    <div className="space-y-3 rounded-xl border border-zinc-800 bg-[#0A0A0F]/60 p-4">
                        <label className="flex cursor-pointer items-start gap-3 text-xs text-zinc-300">
                            <Checkbox
                                checked={data.esign_consent_accepted}
                                onCheckedChange={(checked) =>
                                    setData(
                                        'esign_consent_accepted',
                                        checked === true,
                                    )
                                }
                            />
                            <span>
                                I consent to execute this HIPAA Business
                                Associate Agreement electronically under ESIGN
                                and UETA, and agree that my typed signature
                                carries the same legal weight as a handwritten
                                signature.
                            </span>
                        </label>
                        <InputError message={errors.esign_consent_accepted} />

                        <label className="flex cursor-pointer items-start gap-3 text-xs text-zinc-300">
                            <Checkbox
                                checked={data.authority_attested}
                                onCheckedChange={(checked) =>
                                    setData(
                                        'authority_attested',
                                        checked === true,
                                    )
                                }
                            />
                            <span>
                                I attest that I am an authorized representative
                                of{' '}
                                <strong className="text-[#F5F0E8]">
                                    {data.legal_entity_name || clinicName}
                                </strong>{' '}
                                with legal authority to bind the Covered Entity
                                to this Agreement.
                            </span>
                        </label>
                        <InputError message={errors.authority_attested} />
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
                        <div className="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={onNext}
                                className="text-zinc-400 hover:text-[#F5F0E8]"
                            >
                                Skip for now →
                            </Button>
                            <Button
                                type="submit"
                                disabled={processing}
                                className="bg-[#0E9E8E] font-semibold text-[#0A0A0F] hover:bg-[#0E9E8E]/90"
                            >
                                {processing
                                    ? 'Executing BAA...'
                                    : 'Execute HIPAA BAA & Unlock Intake'}
                            </Button>
                        </div>
                    </div>
                </form>
            ) : (
                <div className="flex items-center justify-between border-t border-zinc-800/80 pt-5">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={onBack}
                        className="text-zinc-300 hover:bg-zinc-800 hover:text-[#F5F0E8]"
                    >
                        ← Back
                    </Button>
                    <Button
                        type="button"
                        onClick={onNext}
                        className="bg-[#C9A84C] font-semibold text-[#0A0A0F] hover:bg-[#C9A84C]/90"
                    >
                        Continue to Team Setup →
                    </Button>
                </div>
            )}

            {!baa.executed && baa.intake_enforced && (
                <p className="flex items-center gap-1.5 text-xs text-zinc-500">
                    <AlertTriangle className="h-3.5 w-3.5 text-amber-400" />
                    Patient intake links stay paused until the BAA is executed.
                </p>
            )}
        </div>
    );
}
