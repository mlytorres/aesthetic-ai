import { Head, router } from '@inertiajs/react';
import { Check, Lock, Sparkles } from 'lucide-react';
import { useState } from 'react';
import BaaStep from '@/components/onboarding/BaaStep';
import GoLiveStep from '@/components/onboarding/GoLiveStep';
import ProceduresStep from '@/components/onboarding/ProceduresStep';
import ProfileStep from '@/components/onboarding/ProfileStep';
import TeamStep from '@/components/onboarding/TeamStep';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { cn } from '@/lib/utils';
import onboarding from '@/routes/onboarding';
import type { OnboardingStepKey, OnboardingWizardProps } from '@/types/onboarding';

const STEP_ORDER: OnboardingStepKey[] = [
    'profile',
    'procedures',
    'baa',
    'team',
    'go_live',
];

export default function OnboardingWizard({
    clinic,
    availableProcedures,
    maxProcedures,
    planName,
    baa,
    baaTemplateHtml,
    businessAssociate,
    teamMembers,
    availableRoles,
    goLive,
    steps,
    initialStep,
    currentUser,
}: OnboardingWizardProps) {
    useFlashToast();

    const [activeStep, setActiveStep] = useState<OnboardingStepKey>(initialStep);
    const [skipping, setSkipping] = useState(false);

    const requiredSteps = steps.filter((s) => !s.optional);
    const completedRequired = requiredSteps.filter((s) => s.done).length;

    const goToOffset = (offset: number) => {
        const index = STEP_ORDER.indexOf(activeStep);
        const next = STEP_ORDER[index + offset];

        if (next) {
            setActiveStep(next);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };

    const handleSkipToDashboard = () => {
        setSkipping(true);
        router.post(
            onboarding.skip.url(),
            {},
            {
                onFinish: () => setSkipping(false),
            },
        );
    };

    return (
        <>
            <Head title={`Clinic Setup — ${clinic.name}`} />

            <div className="min-h-screen bg-[#0A0A0F] text-[#F5F0E8]">
                {/* Top bar */}
                <header className="border-b border-zinc-800/80 bg-[#0A0A0F]/95 backdrop-blur">
                    <div className="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <div className="flex h-9 w-9 items-center justify-center rounded-lg border border-[#C9A84C]/30 bg-[#C9A84C]/10">
                                <Sparkles className="h-4 w-4 text-[#C9A84C]" />
                            </div>
                            <div>
                                <p className="text-xs font-semibold tracking-widest text-[#C9A84C] uppercase">
                                    SymetriHealth Setup
                                </p>
                                <p className="text-sm font-medium text-[#F5F0E8]">
                                    {clinic.name}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-3">
                            <span className="hidden text-xs text-zinc-400 sm:inline">
                                {completedRequired} of {requiredSteps.length}{' '}
                                required steps complete
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                disabled={skipping}
                                onClick={handleSkipToDashboard}
                                className="text-xs text-zinc-300 hover:bg-zinc-800 hover:text-[#F5F0E8]"
                            >
                                {skipping
                                    ? 'Leaving...'
                                    : 'Go to Dashboard for now'}
                            </Button>
                        </div>
                    </div>
                </header>

                <main className="mx-auto max-w-5xl px-4 py-8 sm:px-6">
                    {/* Interactive 5-step stepper */}
                    <nav
                        aria-label="Onboarding steps"
                        className="mb-8 grid grid-cols-2 gap-2 sm:grid-cols-5"
                    >
                        {steps.map((step, idx) => {
                            const isActive = activeStep === step.key;
                            const isBaaWarning =
                                step.key === 'baa' &&
                                !step.done &&
                                baa.intake_enforced;

                            return (
                                <button
                                    key={step.key}
                                    type="button"
                                    onClick={() => setActiveStep(step.key)}
                                    className={cn(
                                        'flex flex-col items-start rounded-xl border p-3 text-left transition-all',
                                        isActive
                                            ? 'border-[#C9A84C] bg-[#C9A84C]/10'
                                            : step.done
                                              ? 'border-emerald-500/30 bg-emerald-500/5 hover:border-emerald-500/50'
                                              : 'border-zinc-800 bg-zinc-900/40 hover:border-zinc-700',
                                    )}
                                >
                                    <div className="mb-1.5 flex w-full items-center justify-between">
                                        <span className="text-[11px] font-semibold text-zinc-400">
                                            Step {idx + 1}
                                        </span>
                                        {step.done ? (
                                            <span className="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-400">
                                                <Check className="h-3 w-3" />
                                            </span>
                                        ) : isBaaWarning ? (
                                            <span className="flex h-5 w-5 items-center justify-center rounded-full bg-amber-500/20 text-amber-400">
                                                <Lock className="h-3 w-3" />
                                            </span>
                                        ) : null}
                                    </div>
                                    <p className="text-xs font-semibold text-[#F5F0E8]">
                                        {step.label}
                                    </p>
                                    {step.optional && (
                                        <span className="mt-0.5 text-[10px] text-zinc-500">
                                            Optional
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </nav>

                    {/* Active step panel */}
                    <section className="rounded-2xl border border-zinc-800 bg-zinc-950/70 p-6 shadow-xl sm:p-8">
                        {activeStep === 'profile' && (
                            <ProfileStep
                                clinic={clinic}
                                onNext={() => goToOffset(1)}
                            />
                        )}

                        {activeStep === 'procedures' && (
                            <ProceduresStep
                                clinic={clinic}
                                availableProcedures={availableProcedures}
                                maxProcedures={maxProcedures}
                                planName={planName}
                                onBack={() => goToOffset(-1)}
                                onNext={() => goToOffset(1)}
                            />
                        )}

                        {activeStep === 'baa' && (
                            <BaaStep
                                clinicName={clinic.name}
                                baa={baa}
                                baaTemplateHtml={baaTemplateHtml}
                                businessAssociate={businessAssociate}
                                currentUser={currentUser}
                                onBack={() => goToOffset(-1)}
                                onNext={() => goToOffset(1)}
                            />
                        )}

                        {activeStep === 'team' && (
                            <TeamStep
                                teamMembers={teamMembers}
                                availableRoles={availableRoles}
                                onBack={() => goToOffset(-1)}
                                onNext={() => goToOffset(1)}
                            />
                        )}

                        {activeStep === 'go_live' && (
                            <GoLiveStep
                                baa={baa}
                                goLive={goLive}
                                onBack={() => goToOffset(-1)}
                                onGoToBaa={() => setActiveStep('baa')}
                            />
                        )}
                    </section>
                </main>
            </div>
        </>
    );
}
