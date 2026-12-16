import { router } from '@inertiajs/react';
import {
    AlertTriangle,
    Check,
    CheckCircle2,
    Code2,
    Copy,
    ExternalLink,
    Rocket,
} from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import onboarding from '@/routes/onboarding';
import type { BaaSummary } from '@/types/onboarding';

interface GoLiveStepProps {
    baa: BaaSummary;
    goLive: {
        tenant_domain: string;
        intake_url: string;
        widget_url: string;
        embed_snippet: string;
    };
    onBack: () => void;
    onGoToBaa: () => void;
}

export default function GoLiveStep({
    baa,
    goLive,
    onBack,
    onGoToBaa,
}: GoLiveStepProps) {
    const [copiedTarget, setCopiedTarget] = useState<'url' | 'embed' | null>(
        null,
    );
    const [completing, setCompleting] = useState(false);

    const copyText = (target: 'url' | 'embed', text: string) => {
        navigator.clipboard.writeText(text);
        setCopiedTarget(target);
        setTimeout(() => setCopiedTarget(null), 2000);
    };

    const handleComplete = () => {
        setCompleting(true);
        router.post(
            onboarding.complete.url(),
            {},
            {
                onFinish: () => setCompleting(false),
            },
        );
    };

    return (
        <div className="space-y-6">
            <div>
                <h2 className="flex items-center gap-2 text-xl font-semibold text-[#F5F0E8]">
                    <Rocket className="h-5 w-5 text-[#C9A84C]" />
                    Go Live &amp; Share Your Intake Portal
                </h2>
                <p className="mt-1 text-sm text-zinc-400">
                    Share your direct intake link or embed the widget directly
                    onto your clinic&rsquo;s website.
                </p>
            </div>

            {baa.executed ? (
                <div className="flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4">
                    <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-400" />
                    <div>
                        <p className="text-sm font-semibold text-[#F5F0E8]">
                            Your Clinic Intake Is Live
                        </p>
                        <p className="mt-0.5 text-xs text-emerald-200/80">
                            HIPAA BAA is executed and your clinic is ready to
                            accept patient evaluations.
                        </p>
                    </div>
                </div>
            ) : (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4">
                    <div className="flex items-start gap-3">
                        <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0 text-amber-400" />
                        <div>
                            <p className="text-sm font-semibold text-amber-200">
                                Almost Live — HIPAA BAA Required
                            </p>
                            <p className="mt-0.5 text-xs text-amber-200/80">
                                Patient submissions are blocked until a verified
                                Clinic Owner executes the digital HIPAA BAA.
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        onClick={onGoToBaa}
                        className="bg-amber-400 font-semibold text-[#0A0A0F] hover:bg-amber-300"
                    >
                        Sign HIPAA BAA Now
                    </Button>
                </div>
            )}

            {/* Direct intake link */}
            <div className="space-y-2 rounded-xl border border-zinc-800 bg-[#0A0A0F]/70 p-4">
                <p className="text-xs font-semibold tracking-wider text-zinc-400 uppercase">
                    Direct Patient Intake URL
                </p>
                <div className="flex flex-wrap items-center gap-2">
                    <code className="min-w-0 flex-1 truncate rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 font-mono text-xs text-[#F5F0E8]">
                        {goLive.intake_url}
                    </code>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => copyText('url', goLive.intake_url)}
                        className="border-zinc-700 text-[#F5F0E8] hover:bg-zinc-800"
                    >
                        {copiedTarget === 'url' ? (
                            <>
                                <Check className="mr-1.5 h-3.5 w-3.5 text-emerald-400" />
                                Copied
                            </>
                        ) : (
                            <>
                                <Copy className="mr-1.5 h-3.5 w-3.5" />
                                Copy Link
                            </>
                        )}
                    </Button>
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="border-[#0E9E8E]/40 text-[#0E9E8E] hover:bg-[#0E9E8E]/10"
                    >
                        <a
                            href={goLive.intake_url}
                            target="_blank"
                            rel="noreferrer"
                        >
                            Preview Intake
                            <ExternalLink className="ml-1.5 h-3.5 w-3.5" />
                        </a>
                    </Button>
                </div>
            </div>

            {/* Embed snippet */}
            <div className="space-y-2 rounded-xl border border-zinc-800 bg-[#0A0A0F]/70 p-4">
                <div className="flex items-center justify-between">
                    <p className="flex items-center gap-1.5 text-xs font-semibold tracking-wider text-zinc-400 uppercase">
                        <Code2 className="h-4 w-4 text-[#C9A84C]" />
                        Website Embed Snippet
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => copyText('embed', goLive.embed_snippet)}
                        className="border-zinc-700 text-[#F5F0E8] hover:bg-zinc-800"
                    >
                        {copiedTarget === 'embed' ? (
                            <>
                                <Check className="mr-1.5 h-3.5 w-3.5 text-emerald-400" />
                                Copied
                            </>
                        ) : (
                            <>
                                <Copy className="mr-1.5 h-3.5 w-3.5" />
                                Copy Snippet
                            </>
                        )}
                    </Button>
                </div>
                <pre className="overflow-x-auto rounded-lg border border-zinc-800 bg-zinc-950 p-3 font-mono text-xs leading-relaxed text-zinc-300">
                    {goLive.embed_snippet}
                </pre>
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
                    disabled={completing}
                    onClick={handleComplete}
                    className="bg-[#0E9E8E] font-semibold text-[#0A0A0F] hover:bg-[#0E9E8E]/90"
                >
                    {completing
                        ? 'Finishing Setup...'
                        : 'Finish & Go to Dashboard'}
                </Button>
            </div>
        </div>
    );
}
