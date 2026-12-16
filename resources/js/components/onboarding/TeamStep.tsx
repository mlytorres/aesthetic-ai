import { useForm } from '@inertiajs/react';
import { UserPlus, Users } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import onboarding from '@/routes/onboarding';
import type { RoleOption, TeamMember } from '@/types/onboarding';

interface TeamStepProps {
    teamMembers: TeamMember[];
    availableRoles: RoleOption[];
    onBack: () => void;
    onNext: () => void;
}

export default function TeamStep({
    teamMembers,
    availableRoles,
    onBack,
    onNext,
}: TeamStepProps) {
    const defaultRole =
        availableRoles.find((r) => r.value === 'coordinator')?.value ??
        availableRoles[0]?.value ??
        'coordinator';

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        role: defaultRole,
    });

    const handleInvite = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post(onboarding.team.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                reset('name', 'email');
                setData('role', defaultRole);
            },
        });
    };

    return (
        <div className="space-y-6">
            <div>
                <h2 className="flex items-center gap-2 text-xl font-semibold text-[#F5F0E8]">
                    <Users className="h-5 w-5 text-[#C9A84C]" />
                    Invite Your Team (Optional)
                </h2>
                <p className="mt-1 text-sm text-zinc-400">
                    Add patient coordinators, surgeons, or admins. Invited team
                    members receive a verified login email immediately.
                </p>
            </div>

            <form
                onSubmit={handleInvite}
                className="grid gap-4 rounded-xl border border-zinc-800 bg-[#0A0A0F]/70 p-4 sm:grid-cols-3"
            >
                <div className="grid gap-1.5">
                    <Label htmlFor="invite_name" className="text-[#F5F0E8]">
                        Full Name
                    </Label>
                    <Input
                        id="invite_name"
                        required
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        placeholder="Sofia Alvarez"
                        className="border-zinc-800 bg-zinc-950 text-[#F5F0E8]"
                    />
                    <InputError message={errors.name} />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="invite_email" className="text-[#F5F0E8]">
                        Email Address
                    </Label>
                    <Input
                        id="invite_email"
                        type="email"
                        required
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="sofia@yourclinic.com"
                        className="border-zinc-800 bg-zinc-950 text-[#F5F0E8]"
                    />
                    <InputError message={errors.email} />
                </div>

                <div className="grid gap-1.5">
                    <Label className="text-[#F5F0E8]">Role</Label>
                    <Select
                        value={data.role}
                        onValueChange={(value) => setData('role', value)}
                    >
                        <SelectTrigger className="border-zinc-800 bg-zinc-950 text-[#F5F0E8]">
                            <SelectValue placeholder="Select role" />
                        </SelectTrigger>
                        <SelectContent>
                            {availableRoles.map((role) => (
                                <SelectItem key={role.value} value={role.value}>
                                    {role.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.role} />
                </div>

                <div className="flex justify-end sm:col-span-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        variant="outline"
                        className="border-[#0E9E8E]/40 text-[#0E9E8E] hover:bg-[#0E9E8E]/10"
                    >
                        <UserPlus className="mr-2 h-4 w-4" />
                        {processing ? 'Sending Invite...' : 'Send Invitation'}
                    </Button>
                </div>
            </form>

            {/* Current team */}
            <div className="space-y-2">
                <p className="text-xs font-semibold tracking-wider text-zinc-400 uppercase">
                    Current Clinic Staff ({teamMembers.length})
                </p>
                <div className="divide-y divide-zinc-800/80 rounded-xl border border-zinc-800 bg-[#0A0A0F]/60">
                    {teamMembers.map((member) => (
                        <div
                            key={member.id}
                            className="flex items-center justify-between px-4 py-3 text-sm"
                        >
                            <div>
                                <p className="font-medium text-[#F5F0E8]">
                                    {member.name}
                                </p>
                                <p className="text-xs text-zinc-400">
                                    {member.email}
                                </p>
                            </div>
                            <Badge
                                variant="outline"
                                className="border-zinc-700 capitalize text-zinc-300"
                            >
                                {member.role}
                            </Badge>
                        </div>
                    ))}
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
                    {teamMembers.length > 1
                        ? 'Continue to Go Live →'
                        : 'Skip for now →'}
                </Button>
            </div>
        </div>
    );
}
