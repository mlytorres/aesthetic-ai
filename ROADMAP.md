# Development Roadmap — Aesthetic AI SaaS Platform

> Last updated: December 2026. Checked boxes reflect what is in the code on `main`; *(partial)* marks work that exists in a narrower form than planned.

---

## Roadmap Summary

| Phase | Name | Focus | Status |
|---|---|---|---|
| Phase 0 | Foundation | Infrastructure, auth, multi-tenancy | Done (cloud BAA and environments are ops tasks) |
| Phase 1 | MVP | AI Photo Capture + Secure Intake | Done |
| Phase 2 | Core Platform | Smart Intake Engine + full CV suite | Mostly done; 3D mapping not started |
| Phase 3 | Clinic Dashboard | Multi-tenant dashboard, lead scoring, briefs | Done |
| Phase 4 | SaaS & Integrations | CRM webhooks, billing, onboarding | Mostly done; Nextech/PatientNow connectors and fully self-serve signup remain |
| Phase 5 | Expansion | AI simulations, multi-procedure, scale | In progress |
| Added | Affiliates & messaging | Influencer affiliate program, Twilio SMS/WhatsApp | Built (legal drafts in `docs/compliance/` await attorney review) |

---

## Phase 0 — Foundation *(Weeks 1–4)*

**Goal:** Establish a production-grade, HIPAA-compliant infrastructure baseline before any feature work.

### Milestones
- [x] Laravel project scaffolded with Inertia.js + React + TailwindCSS (now Laravel 13, Inertia v3, React 19, Tailwind 4)
- [x] Multi-tenant architecture implemented (subdomain resolution + Global Scopes)
- [x] Schema with `tenant_id` isolation on all patient tables (SQLite locally, PostgreSQL in production)
- [ ] BAA executed with AWS (storage is S3 + KMS; HealthLake/GCP Healthcare are no longer planned)
- [x] Role-based access control (Owner, Admin, Surgeon, Coordinator)
- [x] Audit logging table and middleware in place
- [x] CI pipeline configured (GitHub Actions: tests on PHP 8.4/8.5, lint, type check)
- [ ] Staging and production environments provisioned on AWS/GCP

### Definition of Done
A clean, empty multi-tenant application that can create a clinic (tenant), onboard a user to that tenant, and enforce data isolation — with all infrastructure HIPAA-compliant.

---

## Phase 1 — MVP *(Weeks 5–12)*

**Goal:** Launch a working product for a single procedure (Rhinoplasty) that demonstrates the full patient-to-clinic data pipeline.

### Milestones
- [x] Patient intake form with procedure selection
- [x] **AI-Guided Photo Capture Tool** — photo and webcam capture with ghosting/transparency overlay
- [x] *(partial)* Encrypted photo storage in S3 + KMS with signed read URLs (uploads go through the app, not direct-to-cloud)
- [x] Basic AI photo analysis integration (face landmarks + symmetry score, AWS Rekognition)
- [x] Secure Magic Link generation and delivery to clinic coordinator
- [x] Clinic coordinator portal — view patient pre-profile via Magic Link
- [x] Basic lead record stored per tenant with computed score
- [x] "New Evaluation Ready" email notification (link only, no PHI in body)
- [ ] End-to-end HIPAA compliance audit of data flow

### Definition of Done
A Rhinoplasty patient can complete the intake flow, submit photos, and a coordinator at the clinic receives a secure link to view the full pre-profile — with zero PHI transmitted outside the encrypted portal.

---

## Phase 2 — Core Platform *(Weeks 13–22)*

**Goal:** Expand the Smart Intake Engine and AI suite to cover all primary procedures.

### Milestones
- [ ] **Anatomical 3D Mapping** — Three.js body/face model with pin-drop interaction
- [x] **Dynamic Branching Quiz** — procedure-adaptive question logic, editable by platform admins
- [x] *(partial)* Expand AI CV suite: facial and body proportions, Golden Ratio analysis, "Beauty Roadmap" report
- [x] *(partial)* **Anatomic Procedure Matcher** — rule-based recommendations (`GenerateBasicRecommendationsJob`)
- [x] *(partial)* Consultation booking with Daily.co video consults and invites (no external calendar sync)
- [x] Multi-procedure support: 20+ body and face procedures in `ProcedureRegistry`
- [x] Patient-facing report PDF generation

### Definition of Done
Any of the 5 supported procedures can be selected by a patient, triggering a fully adaptive intake experience and producing a complete AI-analyzed clinical profile.

---

## Phase 3 — Clinic Dashboard *(Weeks 23–30)*

**Goal:** Build the full multi-tenant coordinator and surgeon dashboard experience.

### Milestones
- [x] Clinic coordinator dashboard with lead queue (sorted by lead score)
- [x] Lead scoring algorithm v1 (`LeadScoringService`)
- [x] **Pre-Op Clinical Brief** — structured PDF/view generated per patient for surgeons
- [x] Surgeon access (role-gated) — view clinical briefs, add notes
- [x] Coordinator call queue with priority flags (high-value procedures at top)
- [x] Patient record management — status tracking
- [x] Clinic admin settings — manage team, roles, logo and settings
- [x] *(partial)* Tenant onboarding flow (clinic access requests reviewed by platform admin, in-app onboarding checklist)

### Definition of Done
A coordinator can log in, see a prioritized queue of new patient profiles, open a clinical brief, update lead status, and assign follow-up tasks — all within a single, HIPAA-compliant dashboard.

---

## Phase 4 — SaaS & Integrations *(Weeks 31–38)*

**Goal:** Transform the platform into a fully self-serve, monetizable SaaS product.

### Milestones
- [x] *(partial)* **CRM Webhooks** — signed generic outbound webhooks + REST v1 (dedicated Nextech/PatientNow connectors not built)
- [x] Subscription billing (Stripe via Cashier) — Starter / Growth / Pro plans
- [x] *(partial)* Usage caps and overage alerts per plan
- [ ] Self-serve clinic onboarding wizard (no manual setup required)
- [x] Tenant branding customization (clinic logo, subdomain intake URL, embeddable widget)
- [x] API documentation for third-party integrations (`API.md`, in-app `/clinic/api-docs`)
- [x] Admin super-dashboard (platform-wide metrics, tenant management, impersonation)

### Definition of Done
A new clinic can discover the product, sign up, execute a BAA digitally, configure their intake portal, and go live — without any manual intervention from the platform team.

---

## Phase 5 — Expansion *(Ongoing from Week 39+)*

**Goal:** Extend AI capabilities, grow the clinic network, and increase per-patient value.

### Planned Features
- [x] **AI Result Simulations** — "potential results" images from the patient's own photos (OpenAI `gpt-image-1`)
- [x] *(partial)* Expanded procedure library (breast procedures and more added)
- [x] *(partial)* Patient follow-up reminders (scheduled command)
- [x] Multi-language support (English and Spanish intake)
- [x] Analytics dashboard per clinic
- [ ] Surgeon feedback loop — outcomes data feeds back into AI recommendation accuracy
- [ ] Mobile app (iOS + Android) for patients

---

## Key Risks & Mitigations

| Risk | Mitigation |
|---|---|
| HIPAA compliance gap | BAA-first approach; PHI only in certified cloud storage from Day 1 |
| AI accuracy concerns | Conservative rollout — AI provides suggestions, surgeon always decides |
| Clinic adoption friction | White-label intake portal; no learning curve for patients |
| No-show rate unchanged | Measure no-show rates per clinic in the analytics dashboard before and after launch |
| CRM integration complexity | Phase 4 webhooks are configurable per tenant; generic payload fallback |
