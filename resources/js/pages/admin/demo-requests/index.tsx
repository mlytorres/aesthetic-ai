import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, Inbox, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { update as updateDemoStatus } from '@/routes/admin/demo-requests/status';
import { create as createTenant } from '@/routes/admin/tenants';

interface DemoRequestItem {
    id: number;
    name: string;
    clinic_name: string;
    email: string;
    website_url: string | null;
    status: 'pending' | 'contacted' | 'provisioned' | 'dismissed' | string;
    created_at: string;
}

interface Props {
    requests: DemoRequestItem[];
}

const STATUS_BADGE_CLASSES: Record<string, string> = {
    pending: 'border-0 bg-amber-400/10 text-amber-400',
    contacted: 'border-0 bg-sky-400/10 text-sky-400',
    provisioned: 'border-0 bg-emerald-400/10 text-emerald-400',
    dismissed: 'border-0 bg-zinc-500/10 text-zinc-400',
};

export default function DemoRequestsIndex({ requests }: Props) {
    const handleStatusChange = (id: number, status: string) => {
        router.patch(
            updateDemoStatus.url(id),
            { status },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Demo Requests — Admin" />

            <div className="space-y-8">
                <Heading
                    title="Demo Requests"
                    description="Inbound clinic demo and custom onboarding requests from the homepage"
                />

                {/* Stats row */}
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    {[
                        {
                            label: 'Pending',
                            value: requests.filter(
                                (r) => r.status === 'pending',
                            ).length,
                            color: 'text-amber-400',
                        },
                        {
                            label: 'Contacted',
                            value: requests.filter(
                                (r) => r.status === 'contacted',
                            ).length,
                            color: 'text-sky-400',
                        },
                        {
                            label: 'Provisioned',
                            value: requests.filter(
                                (r) => r.status === 'provisioned',
                            ).length,
                            color: 'text-emerald-400',
                        },
                        {
                            label: 'Total',
                            value: requests.length,
                            color: 'text-foreground',
                        },
                    ].map((stat) => (
                        <div
                            key={stat.label}
                            className="rounded-lg border border-sidebar-border/50 bg-card p-4"
                        >
                            <p className="text-sm text-muted-foreground">
                                {stat.label}
                            </p>
                            <p
                                className={`mt-1 text-3xl font-bold ${stat.color}`}
                            >
                                {stat.value}
                            </p>
                        </div>
                    ))}
                </div>

                {/* Requests table */}
                <div className="rounded-lg border border-sidebar-border/50 bg-card p-6">
                    {requests.length === 0 ? (
                        <div className="flex flex-col items-center justify-center py-16 text-center">
                            <Inbox className="mb-4 h-12 w-12 text-muted-foreground/40" />
                            <p className="text-muted-foreground">
                                No demo requests submitted yet.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full">
                                <thead>
                                    <tr className="border-b border-sidebar-border/50">
                                        {[
                                            'Clinic',
                                            'Contact',
                                            'Email',
                                            'Website',
                                            'Submitted',
                                            'Status',
                                            '',
                                        ].map((h) => (
                                            <th
                                                key={h}
                                                className="px-4 py-3 text-left text-sm font-semibold text-foreground last:text-right"
                                            >
                                                {h}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {requests.map((req) => (
                                        <tr
                                            key={req.id}
                                            className="border-b border-sidebar-border/30 transition-colors hover:bg-background/50"
                                        >
                                            <td className="px-4 py-3 font-medium text-foreground">
                                                {req.clinic_name}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-foreground">
                                                {req.name}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-muted-foreground">
                                                {req.email}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-muted-foreground">
                                                {req.website_url ? (
                                                    <a
                                                        href={req.website_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1 text-[#0E9E8E] hover:underline"
                                                    >
                                                        Visit
                                                        <ExternalLink className="h-3 w-3" />
                                                    </a>
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-muted-foreground">
                                                {req.created_at}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-2">
                                                    <Badge
                                                        variant="outline"
                                                        className={
                                                            STATUS_BADGE_CLASSES[
                                                                req.status
                                                            ] ??
                                                            STATUS_BADGE_CLASSES.pending
                                                        }
                                                    >
                                                        {req.status}
                                                    </Badge>
                                                    <Select
                                                        value={req.status}
                                                        onValueChange={(val) =>
                                                            handleStatusChange(
                                                                req.id,
                                                                val,
                                                            )
                                                        }
                                                    >
                                                        <SelectTrigger className="h-8 w-32 bg-background text-xs">
                                                            <SelectValue />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="pending">
                                                                Pending
                                                            </SelectItem>
                                                            <SelectItem value="contacted">
                                                                Contacted
                                                            </SelectItem>
                                                            <SelectItem value="provisioned">
                                                                Provisioned
                                                            </SelectItem>
                                                            <SelectItem value="dismissed">
                                                                Dismissed
                                                            </SelectItem>
                                                        </SelectContent>
                                                    </Select>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {req.status !==
                                                    'provisioned' && (
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                        className="border-[#0E9E8E]/30 text-[#0E9E8E] hover:bg-[#0E9E8E]/10"
                                                    >
                                                        <Link
                                                            href={createTenant.url(
                                                                {
                                                                    query: {
                                                                        name: req.clinic_name,
                                                                        owner_name:
                                                                            req.name,
                                                                        owner_email:
                                                                            req.email,
                                                                        demo_request_id:
                                                                            req.id,
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            <Plus className="mr-1 h-3.5 w-3.5" />
                                                            Provision Clinic
                                                        </Link>
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

DemoRequestsIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Demo Requests', href: '/admin/demo-requests' },
    ],
};
