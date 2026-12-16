import { router, useForm } from '@inertiajs/react';
import { ImageIcon, Trash2, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import settings from '@/routes/clinic/settings';
import onboarding from '@/routes/onboarding';
import type { OnboardingClinic } from '@/types/onboarding';

interface ProfileStepProps {
    clinic: OnboardingClinic;
    onNext: () => void;
}

export default function ProfileStep({ clinic, onNext }: ProfileStepProps) {
    const { data, setData, patch, processing, errors } = useForm({
        name: clinic.name,
        theme: clinic.theme,
        brand_primary: clinic.brand_primary || '',
        locale: clinic.locale || 'en',
        phone: clinic.phone || '',
        booking_url: clinic.booking_url || '',
    });

    const [logoUrl, setLogoUrl] = useState<string | null>(clinic.logo_url);
    const [logoUploading, setLogoUploading] = useState(false);
    const logoInputRef = useRef<HTMLInputElement>(null);

    const handleLogoChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];

        if (!file) {
            return;
        }

        setLogoUrl(URL.createObjectURL(file));
        setLogoUploading(true);

        router.post(
            settings.logo.upload.url(),
            { logo: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setLogoUploading(false);
                    e.target.value = '';
                },
                onError: () => {
                    setLogoUploading(false);
                    setLogoUrl(clinic.logo_url);
                    e.target.value = '';
                },
            },
        );
    };

    const handleLogoDelete = () => {
        setLogoUrl(null);
        router.delete(settings.logo.delete.url(), {
            preserveScroll: true,
            onError: () => setLogoUrl(clinic.logo_url),
        });
    };

    const submit = (advance: boolean) => {
        patch(onboarding.profile.update.url(), {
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
            <div>
                <h2 className="text-xl font-semibold text-[#F5F0E8]">
                    Clinic Profile &amp; Branding
                </h2>
                <p className="mt-1 text-sm text-zinc-400">
                    Customize how your patient intake experience looks and where
                    patients book consultations.
                </p>
            </div>

            <div className="grid gap-6 md:grid-cols-2">
                <div className="grid gap-2 md:col-span-2">
                    <Label htmlFor="clinic_name" className="text-[#F5F0E8]">
                        Clinic Display Name
                    </Label>
                    <Input
                        id="clinic_name"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        placeholder="Miami Aesthetic Center"
                        className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                    />
                    <InputError message={errors.name} />
                </div>

                {/* Logo upload */}
                <div className="grid gap-2 md:col-span-2">
                    <Label className="text-[#F5F0E8]">Clinic Logo</Label>
                    <div className="flex flex-wrap items-center gap-4 rounded-xl border border-zinc-800 bg-[#0A0A0F]/70 p-4">
                        <div className="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-zinc-800 bg-zinc-900">
                            {logoUrl ? (
                                <img
                                    src={logoUrl}
                                    alt={clinic.name}
                                    className="h-full w-full object-contain p-1"
                                />
                            ) : (
                                <ImageIcon className="h-6 w-6 text-zinc-500" />
                            )}
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                ref={logoInputRef}
                                type="file"
                                accept="image/jpeg,image/png,image/webp,image/svg+xml"
                                onChange={handleLogoChange}
                                className="hidden"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={logoUploading}
                                onClick={() => logoInputRef.current?.click()}
                                className="border-zinc-700 text-[#F5F0E8] hover:bg-zinc-800"
                            >
                                <Upload className="mr-1.5 h-3.5 w-3.5" />
                                {logoUploading
                                    ? 'Uploading...'
                                    : logoUrl
                                      ? 'Replace logo'
                                      : 'Upload logo'}
                            </Button>
                            {logoUrl && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={handleLogoDelete}
                                    className="text-red-400 hover:bg-red-500/10 hover:text-red-300"
                                >
                                    <Trash2 className="mr-1.5 h-3.5 w-3.5" />
                                    Remove
                                </Button>
                            )}
                        </div>
                        <p className="w-full text-xs text-zinc-500">
                            PNG, JPG, WEBP, or SVG up to 2MB. Displayed on your
                            patient intake portal.
                        </p>
                    </div>
                </div>

                {/* Theme selector */}
                <div className="grid gap-2 md:col-span-2">
                    <Label className="text-[#F5F0E8]">Intake Page Theme</Label>
                    <div className="grid gap-3 sm:grid-cols-3">
                        {[
                            {
                                value: 'luxury-dark',
                                label: 'Luxury Dark',
                                desc: 'Obsidian & gold editorial look',
                            },
                            {
                                value: 'luxury-light',
                                label: 'Luxury Light',
                                desc: 'Warm ivory & soft gold',
                            },
                            {
                                value: 'clinical',
                                label: 'Clinical',
                                desc: 'Crisp medical white & teal',
                            },
                        ].map((opt) => (
                            <button
                                key={opt.value}
                                type="button"
                                onClick={() => setData('theme', opt.value)}
                                className={cn(
                                    'rounded-xl border p-3.5 text-left transition-all',
                                    data.theme === opt.value
                                        ? 'border-[#C9A84C] bg-[#C9A84C]/10 text-[#F5F0E8]'
                                        : 'border-zinc-800 bg-[#0A0A0F]/60 text-zinc-400 hover:border-zinc-700',
                                )}
                            >
                                <p className="text-sm font-semibold">
                                    {opt.label}
                                </p>
                                <p className="mt-0.5 text-xs text-zinc-400">
                                    {opt.desc}
                                </p>
                            </button>
                        ))}
                    </div>
                    <InputError message={errors.theme} />
                </div>

                {/* Accent color */}
                <div className="grid gap-2">
                    <Label htmlFor="brand_primary" className="text-[#F5F0E8]">
                        Brand Accent Color (optional)
                    </Label>
                    <div className="flex items-center gap-2">
                        <input
                            type="color"
                            aria-label="Pick brand accent color"
                            value={data.brand_primary || '#C9A84C'}
                            onChange={(e) =>
                                setData('brand_primary', e.target.value)
                            }
                            className="h-9 w-11 cursor-pointer rounded border border-zinc-700 bg-transparent p-0.5"
                        />
                        <Input
                            id="brand_primary"
                            value={data.brand_primary}
                            onChange={(e) =>
                                setData('brand_primary', e.target.value)
                            }
                            placeholder="#C9A84C"
                            className="border-zinc-800 bg-[#0A0A0F] font-mono text-[#F5F0E8]"
                        />
                    </div>
                    <InputError message={errors.brand_primary} />
                </div>

                {/* Language */}
                <div className="grid gap-2">
                    <Label className="text-[#F5F0E8]">
                        Default Intake Language
                    </Label>
                    <div className="flex gap-2">
                        {[
                            { value: 'en', label: 'English' },
                            { value: 'es', label: 'Español' },
                        ].map((lang) => (
                            <button
                                key={lang.value}
                                type="button"
                                onClick={() => setData('locale', lang.value)}
                                className={cn(
                                    'flex-1 rounded-lg border px-4 py-2 text-sm font-medium transition-all',
                                    data.locale === lang.value
                                        ? 'border-[#0E9E8E] bg-[#0E9E8E]/15 text-[#0E9E8E]'
                                        : 'border-zinc-800 bg-[#0A0A0F] text-zinc-400 hover:border-zinc-700',
                                )}
                            >
                                {lang.label}
                            </button>
                        ))}
                    </div>
                    <InputError message={errors.locale} />
                </div>

                {/* Phone */}
                <div className="grid gap-2">
                    <Label htmlFor="phone" className="text-[#F5F0E8]">
                        Clinic Phone (optional)
                    </Label>
                    <Input
                        id="phone"
                        type="tel"
                        value={data.phone}
                        onChange={(e) => setData('phone', e.target.value)}
                        placeholder="+1 (305) 555-0100"
                        className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                    />
                    <InputError message={errors.phone} />
                </div>

                {/* Booking URL */}
                <div className="grid gap-2">
                    <Label htmlFor="booking_url" className="text-[#F5F0E8]">
                        Online Booking URL (optional)
                    </Label>
                    <Input
                        id="booking_url"
                        type="url"
                        value={data.booking_url}
                        onChange={(e) => setData('booking_url', e.target.value)}
                        placeholder="https://calendly.com/yourclinic"
                        className="border-zinc-800 bg-[#0A0A0F] text-[#F5F0E8]"
                    />
                    <InputError message={errors.booking_url} />
                </div>
            </div>

            <div className="flex flex-wrap items-center justify-end gap-3 border-t border-zinc-800/80 pt-5">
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
    );
}
