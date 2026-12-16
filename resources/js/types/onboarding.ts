export type OnboardingStepKey =
    | 'profile'
    | 'procedures'
    | 'baa'
    | 'team'
    | 'go_live';

export interface OnboardingStep {
    key: OnboardingStepKey;
    label: string;
    description: string;
    done: boolean;
    optional: boolean;
    href: string;
}

export interface OnboardingSummary {
    completed_required: number;
    total_required: number;
    is_live: boolean;
    can_dismiss: boolean;
    wizard_url: string;
    steps: OnboardingStep[];
}

export interface BaaBanner {
    can_sign: boolean;
    is_owner: boolean;
    is_admin: boolean;
    action_url: string;
}

export interface BaaExecutionSummary {
    id: string | null;
    baa_version: string;
    execution_method: 'digital' | 'manual_upload';
    legal_entity_name: string | null;
    business_address: string | null;
    signer_name: string | null;
    signer_title: string | null;
    signer_email: string | null;
    signed_at: string | null;
    document_status: 'pending' | 'ready' | 'failed';
    document_sha256: string | null;
    document_error: string | null;
    has_document: boolean;
}

export interface BaaSummary {
    executed: boolean;
    baa_signed_at: string | null;
    baa_signed_date: string | null;
    current_version: string;
    intake_enforced: boolean;
    can_sign: boolean;
    execution: BaaExecutionSummary | null;
}

export interface AvailableProcedure {
    slug: string;
    label: string;
    category: string;
}

export interface TeamMember {
    id: number;
    name: string;
    email: string;
    role: string;
    created_at: string;
}

export interface RoleOption {
    value: string;
    label: string;
}

export interface BusinessAssociateInfo {
    legal_name: string;
    address: string;
    officer_name: string;
    officer_title: string;
    compliance_email: string;
}

export interface OnboardingClinic {
    id: string;
    name: string;
    slug: string;
    theme: string;
    logo_url: string | null;
    brand_primary: string;
    locale: string;
    phone: string;
    booking_url: string;
    procedures_enabled: string[];
    lead_capture_position: 'beginning' | 'end';
    coordinator_emails: string[];
}

export interface OnboardingWizardProps {
    clinic: OnboardingClinic;
    availableProcedures: AvailableProcedure[];
    maxProcedures: number | null;
    planName: string;
    baa: BaaSummary;
    baaTemplateHtml: string;
    businessAssociate: BusinessAssociateInfo;
    teamMembers: TeamMember[];
    availableRoles: RoleOption[];
    goLive: {
        tenant_domain: string;
        intake_url: string;
        widget_url: string;
        embed_snippet: string;
    };
    steps: OnboardingStep[];
    initialStep: OnboardingStepKey;
    currentUser: {
        name: string;
        email: string;
        role: string;
        is_owner: boolean;
        email_verified: boolean;
    };
}
