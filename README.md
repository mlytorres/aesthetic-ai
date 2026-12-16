# Aesthetic AI — Digital Consultation Concierge

> **An AI-powered pre-evaluation SaaS platform that transforms raw lead inquiries into high-intent, pre-qualified surgical candidates.**

---

## Overview

The Aesthetic AI platform bridges the gap between a patient's first inquiry and their first in-person consultation. Instead of capturing just a name and phone number, the platform delivers a complete clinical pre-profile — including AI-analyzed photos, a targeted procedure questionnaire, and a computed lead score — before the clinic ever picks up the phone.

Clinics receive a rich "pre-op clinical brief" that helps surgeons prepare for consultations in advance, reducing per-consult prep time by 15–20 minutes and dramatically lowering no-show rates.

---

## Core Modules

### 1. Smart Intake Engine

- **Anatomical 3D Mapping** *(planned, not built yet)* — patients interact with a 3D body/face model to drop pins on areas of concern
- **Dynamic Branching Quiz** — questions adapt based on the selected procedure (e.g., BMI for BBL, skin laxity for facelifts)
- **Instant Booking** — high-intent patients can book a paid consultation directly within the intake flow

### 2. AI Computer Vision Suite

- **Guided Photo Capture** — mobile-optimized ghosting/transparency overlay for standardized "before" angles
- **Proportion Analysis** — AI computes facial symmetry and Golden Ratio metrics, generating a personalized "Beauty Roadmap"
- **Anatomic Matching** — automatically recommends the optimal procedure based on visual anatomical markers

### 3. Clinic Dashboard (Multi-Tenant)
- **Lead Scoring & Priority Queues** — high-value inquiries automatically surfaced to the top of the coordinator's call list
- **Secure Magic Links** — patient photos and PHI are never sent via standard email; coordinators receive encrypted portal links only
- **Pre-Op Clinical Brief** — structured patient summary delivered to the surgeon before each consultation

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 (PHP 8.4+), Fortify auth, Octane, Reverb |
| Frontend | React 19 + Inertia.js v3 + TypeScript, Wayfinder typed routes |
| Styling | Tailwind CSS 4 + shadcn/ui |
| Database | SQLite locally, PostgreSQL in production (multi-tenant via `tenant_id` Global Scopes, plus Postgres RLS on affiliate tables) |
| Queue | Laravel database queue (`QUEUE_CONNECTION=database`) |
| PHI storage | AWS S3 with SSE-KMS, private bucket, time-limited signed URLs; PHI columns encrypted with AES-256 |
| AI / CV | AWS Rekognition (landmarks, photo quality) and OpenAI `gpt-image-1` via `laravel/ai` (result simulations), behind `FEATURE_AI_VISION` |
| Messaging | Twilio SMS and WhatsApp, Daily.co video consultations |
| Billing | Stripe via Laravel Cashier |
| Auth & Links | Magic links with time-limited tokens, Google sign-in (Socialite), 2FA for privileged roles |

> AWS HealthLake / Google Cloud Healthcare API were the original storage plan. They are not used; PHI lives in S3 + KMS on HIPAA-eligible AWS services.

---

## Compliance & Security

- All patient data stored in **HIPAA-certified cloud environments**
- **Business Associate Agreements (BAA)** signed with every clinic partner
- Patient photos and PHI **never transmitted via standard email**
- All sensitive data accessed through **encrypted, time-limited portal links**
- Full **audit logging** for every data access event

---

## Target Market

Initial focus: high-volume Miami-area aesthetic clinics (Miami Life, 305 Plastic Surgery, etc.)

**Procedures supported:** see `app/Services/ProcedureRegistry.php` for the full list of body (BBL, Lipo 360, J-Plasma, tummy tuck, breast and more) and face procedures. Each clinic enables its own subset.

---

## Documentation

| Document | Description |
|---|---|
| [`ARCHITECTURE.md`](./ARCHITECTURE.md) | Technical architecture, infrastructure, and security design |
| [`ROADMAP.md`](./ROADMAP.md) | Development phases and what is built so far |
| [`API.md`](./API.md) / [`INTEGRATIONS.md`](./INTEGRATIONS.md) | REST v1, `X-Api-Key` auth, outbound webhook HMAC |
| [`SECURITY.md`](./SECURITY.md) | HIPAA controls and their implementation status |
| [`handbook/`](./handbook/README.md) | Clinic staff user handbook (also in-app at `/help`) |
| [`docs/`](./docs) | Technical specs, diagrams, sales decks, and `docs/compliance/` legal drafts |
| [`CLAUDE.md`](./CLAUDE.md) | Project instructions and AI context |

Staff can also read the CRM integration guide in-app at **`/clinic/api-docs`** (authenticated).

## Local Development

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
composer run dev   # app server, queue worker and Vite
php artisan test --compact
```

---

*Proprietary — All rights reserved.*
