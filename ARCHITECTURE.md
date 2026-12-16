# Technical Architecture — Aesthetic AI SaaS Platform

---

## 1. System Overview

The platform is a **multi-tenant SaaS application** where each clinic (tenant) operates in a fully isolated data environment. The system is composed of four primary layers: the Patient-Facing Intake Layer, the AI Processing Layer, the Clinic Operations Layer, and the Infrastructure & Security Layer.

```
┌─────────────────────────────────────────────────────────────┐
│                    Patient-Facing Layer                      │
│        Smart Intake Portal  ·  AI Photo Capture Tool        │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│                    AI Processing Layer                       │
│     Computer Vision API  ·  Proportion Engine  ·  Scoring   │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│                  Clinic Operations Layer                     │
│    Multi-Tenant Dashboard  ·  Lead Queue  ·  Clinical Brief  │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│              Infrastructure & Security Layer                 │
│        AWS S3 + KMS  ·  Encrypted PHI  ·  BAA  ·  Audit Log │
└─────────────────────────────────────────────────────────────┘
```

---

## 2. Technology Stack

### Backend

- **Framework:** Laravel 13 (PHP 8.4+), Octane installed
- **Auth:** Fortify (2FA required for privileged roles), Socialite (Google), magic links
- **API:** REST v1 (`/api/v1`, `X-Api-Key` + `X-Clinic-ID`) + Inertia.js server-driven pages
- **Queue:** Laravel database queue (`QUEUE_CONNECTION=database`); `retry_after` is kept above the longest job timeout (`GenerateSimulationJob`, 180s)
- **Jobs:** photo quality, facial/body landmarks, proportions, recommendations, simulations, lead scoring, notifications, webhooks, usage caps
- **Realtime:** Reverb (Laravel Echo)
- **Billing:** Stripe via Cashier, plan limits enforced by middleware

### Frontend

- **Framework:** React 19 + Inertia.js v3 + TypeScript, Wayfinder for typed routes
- **Styling:** Tailwind CSS 4 + shadcn/ui (luxury/premium UI system)
- **3D Mapping:** *planned, not built* (no Three.js in the bundle yet)
- **Mobile Capture:** guided photo and webcam capture steps with ghosting overlay
- **Embeddable widget:** `/widget.js` intake widget for clinic websites
- **i18n:** English and Spanish

### Database

- **Engine:** SQLite for local development and tests; PostgreSQL in production
- **Multi-Tenancy:** `tenant_id` column on all patient/lead tables, auto-scoped by a Global Scope; PostgreSQL Row-Level Security policies on affiliate tables (no-op on other drivers)
- **Migrations:** All schema changes version-controlled via Laravel Migrations

### AI / Computer Vision

- **Approach:** Hybrid — custom business logic wrapping AWS Rekognition (face landmarks, photo quality) and OpenAI `gpt-image-1` via `laravel/ai` (result simulations). Everything sits behind `FEATURE_AI_VISION`, with placeholder fallbacks when it is off
- **Photo Analysis:** Face landmark detection, skin laxity estimation, symmetry scoring
- **Proportion Engine:** Golden Ratio calculation, facial thirds analysis
- **Procedure Matcher:** Rule-based + ML model that maps visual markers to procedure recommendations

---

## 3. Multi-Tenancy Design

Each clinic is a **tenant** resolved by `TenantMiddleware`: from the subdomain (e.g., `miamilife.symetrihealth.com`, or `{slug}.aesthetic-ai.test` locally), or from the `X-Clinic-ID` header on REST API calls.

```
Request → TenantMiddleware (subdomain or X-Clinic-ID)
              → Resolve Tenant from DB
              → Set App::tenant()
              → All Eloquent queries auto-scoped via TenantScope (Global Scope)
```

Key principles:

- Every model that holds patient data implements `BelongsToTenant`
- `tenant_id` is injected at the model boot level — never manually
- Cross-tenant data access is architecturally impossible at the application layer

---

## 4. Security & HIPAA Compliance

### Data Storage

- Patient photos stored in a **private S3 bucket with SSE-KMS encryption** (`SecureFileService`); local disk in development
- PHI columns encrypted at rest with AES-256 (Laravel encrypted casts)
- Only HIPAA-eligible AWS services are used (RDS, S3, KMS, Rekognition, SES), covered by the AWS BAA
- AWS HealthLake / GCP Healthcare API were evaluated in the original plan but are **not** used

### Data Transmission

- Patient records accessed only via **time-limited, signed Magic Links** (expiry: 24–72 hours)
- All data in transit encrypted via **TLS 1.3**
- Photo uploads go through the app (`PhotoController`) and are written straight to encrypted S3; reads use **time-limited signed URLs** or the authenticated photo stream

### Access Control

- Role-based access: Owner · Admin · Surgeon · Coordinator (plus platform Super Admin)
- Laravel Policies enforce per-role permissions on every resource
- All access events written to an immutable **audit log table**

### Agreements

- A **Business Associate Agreement (BAA)** is executed with every clinic before onboarding
- Platform-level BAA signed with AWS / GCP

---

## 5. Notification & Delivery System

```
New Patient Submission
  → AI Processing Job queued (database queue)
  → Photo analysis completes
  → Lead Score computed
  → "New Evaluation Ready" notification dispatched
        → Clinic coordinator receives: Magic Link (encrypted portal)
        → No PHI in email body — link only
  → Surgeon receives: Pre-Op Clinical Brief (portal-only, role-gated)
```

---

## 6. CRM Webhook Integration

The platform exposes signed outbound webhooks and a REST v1 API so external CRMs can sync lead data (see `API.md` and `INTEGRATIONS.md`):

| CRM | Integration Method | Status |
|---|---|---|
| Custom CRMs (incl. MiamiLife CRM) | Generic webhook payload with HMAC signature + REST v1 pull | Built |
| Nextech | Dedicated connector | Planned (generic webhook works today) |
| PatientNow | Dedicated connector | Planned (generic webhook works today) |

---

## 7. Infrastructure Diagram

```
[Patient Mobile/Web]
       │  HTTPS / TLS 1.3
       ▼
[AWS ALB / CloudFront CDN]
       │
       ▼
[Laravel App Servers (EC2 / ECS)]
       │               │
       ▼               ▼
[PostgreSQL RDS]   [Queue workers (database queue)]
       │               │
       │               ▼
       │         [AWS Rekognition · OpenAI · Twilio · Daily · Stripe]
       ▼
[S3 private bucket + KMS]
  (encrypted patient photos)
```
