# Herfaa Practice — Design Spec

**Date:** 2026-06-26
**Project:** Herfaa Skilled-Services System (practice rebuild)
**Source:** `practice design.docx` (Software Design — Activity/Sequence/Class diagrams + ERD)

## 1. Purpose & Scope

Herfaa is a skilled-services marketplace connecting customers with verified service
providers. This is a **fresh practice rebuild** scoped to the **6 use cases documented
in the design doc**:

- **UC1** User Registration
- **UC2** User Login
- **UC3** Search & Filter Professionals
- **UC4** Admin Moderation & Verification
- **UC5** Create Booking Request
- **UC6** Manage Wishlist

To support UC3/UC4/UC5, the build includes a **lightweight provider profile** (category,
city, status, rating) — *not* the full portfolio/services/reviews modules of the
original system. Out of scope: reviews & ratings (write path), provider analytics,
portfolio/services CRUD, FAQ, audit logs, chat, online payment.

### Locked decisions
- **Emails/notifications:** skipped entirely. Booking/approval just update the DB.
- **Booking lifecycle:** simple — `pending → accepted | rejected | cancelled`.
- **UI:** Arabic, **RTL**, Cairo font.
- **No email-verification gate** — accounts are active immediately on registration.

## 2. Architecture

- **Backend:** Laravel 13 REST API under `/api/v1`, **Sanctum** token auth, **MySQL**.
  Consistent JSON envelope `{ data, message, errors }` via an `ApiResponse` trait.
- **Frontend:** React 19 in **JavaScript/JSX** (the Vite TS template is converted to JS),
  Vite, **Tailwind CSS** (RTL), **React Router**, **React Query** (server state) +
  **Context** (auth), Axios.
- **Roles:** `customer`, `provider`, `admin`. User `status`: `active` / `suspended`.

### Project layout
```
backend/herfaa_practice   # Laravel 13 API
front/my-app              # React 19 (JSX) SPA
```

## 3. Data Model

Five domain tables beyond Laravel defaults (cache/jobs kept).

| Table | Columns (beyond id/timestamps) |
|---|---|
| `users` | name, email (unique), phone (nullable), password, `role` enum(customer/provider/admin), `status` enum(active/suspended) default active, city (nullable) |
| `categories` | name, slug (unique) |
| `provider_profiles` | user_id (FK, unique), category_id (FK), city, headline (nullable), bio (nullable), `status` enum(pending/approved/rejected) default pending, rating_avg decimal(3,2) default 0, rating_count int default 0 |
| `bookings` | customer_id (FK users), provider_profile_id (FK), service_description (text), preferred_date (date, nullable), `status` enum(pending/accepted/rejected/cancelled) default pending |
| `wishlists` | customer_id (FK users), provider_profile_id (FK), **unique(customer_id, provider_profile_id)** |

Ratings are **seeded static values** (reviews write-path is out of scope) so `min_rating`
filtering in UC3 remains meaningful.

### Relationships
- `User 1—1 ProviderProfile` (only for role=provider)
- `Category 1—* ProviderProfile`
- `User(customer) 1—* Booking`, `ProviderProfile 1—* Booking`
- `User(customer) *—* ProviderProfile` through `wishlists`

## 4. API Endpoints (`/api/v1`)

### Auth (UC1/UC2)
- `POST /register` — name, email, phone, password, role(customer|provider), city
  (+ category_id, headline when provider). Provider registration also creates a
  **pending** `provider_profile`. Returns token + user.
- `POST /login` — `login` (email **or** phone) + password. **Rejects suspended users**
  (403). Returns token + user.
- `POST /logout` (auth) — revoke current token.
- `GET /me` (auth) — current user (+ provider_profile if provider).

### Providers / Search (UC3)
- `GET /categories` (public) — list categories.
- `GET /providers` (public) — paginated; filters `q` (name/headline/bio/city),
  `category_id`, `city`, `min_rating`; `sort` (rating | newest); **approved + active
  only**. Response `{ items, meta }`. Empty result → empty list (frontend shows
  "no results").
- `GET /providers/{id}` (public) — single approved profile, else 404.

### Admin Moderation (UC4)
- `GET /admin/providers` (admin) — filter by `status` (default pending).
- `PATCH /admin/providers/{id}/approve` (admin) — status → approved.
- `PATCH /admin/providers/{id}/reject` (admin) — status → rejected.
- `GET /admin/users` (admin) + `PATCH /admin/users/{id}/suspend|activate` — minimal,
  so UC2's status check is reachable.

### Bookings (UC5)
- `POST /bookings` (customer) — provider_profile_id, service_description,
  preferred_date. Validates target provider is **approved + active**; creates `pending`.
- `GET /bookings` (auth) — role-aware: customer sees their bookings; provider sees
  bookings for their profile.
- `PATCH /bookings/{id}/accept` (provider, owner) — pending → accepted.
- `PATCH /bookings/{id}/reject` (provider, owner) — pending → rejected.
- `PATCH /bookings/{id}/cancel` (customer, owner) — pending|accepted → cancelled.

Invalid transitions → 422. Cross-user access → 403.

### Wishlist (UC6)
- `GET /wishlist` (customer) — saved providers.
- `POST /wishlist` (customer) — provider_profile_id; **idempotent** (`firstOrCreate`),
  prevents duplicates (returns existing without error).
- `DELETE /wishlist/{providerProfile}` (customer) — remove.

### Cross-cutting
- `auth:sanctum` on protected routes; custom `role:{roles}` middleware for RBAC.
- Form Request validation; Policies for booking ownership.

## 5. Frontend Structure

```
src/
  lib/axios.js            # axios instance + token + 401 interceptor
  api/{auth,providers,bookings,wishlist,admin}.js
  context/AuthContext.jsx # token in localStorage, user, login/logout
  router.jsx              # createBrowserRouter
  routes/{GuestRoute,ProtectedRoute}.jsx   # role-based guards
  layouts/{PublicLayout,AuthLayout,DashboardLayout,AdminLayout}.jsx
  components/ui/{Button,Field,Alert,Spinner}.jsx
  components/{ProviderCard,FavoriteButton}.jsx
  pages/
    Home.jsx Search.jsx ProviderProfile.jsx
    auth/{Login,Register}.jsx
    customer/{MyBookings,Wishlist}.jsx
    provider/IncomingBookings.jsx
    admin/ProvidersApproval.jsx
  index.css               # Tailwind + RTL + Cairo + brand tokens
```

- **Pages:** Home (hero + search bar + category tiles) · Search (filter sidebar +
  provider card grid + pagination) · ProviderProfile (details + Book modal + wishlist
  heart) · Login · Register (role toggle) · MyBookings (customer, cancel) · Wishlist ·
  IncomingBookings (provider accept/reject) · ProvidersApproval (admin approve/reject).
- **Styling:** Tailwind, `dir="rtl"` / `lang="ar"`, Cairo font, teal (#0f766e) +
  gold/amber (#d97706) brand tokens.

## 6. Error Handling

- **Backend:** validation → 422 `{ errors: { field: [...] } }`; auth → 401;
  RBAC/ownership → 403; missing → 404; invalid state transitions → 422. All wrapped in
  the `{ data, message, errors }` envelope.
- **Frontend:** axios interceptor surfaces `error.response.data.message`; **401 →
  auto-logout + redirect to login**; forms render per-field errors; shared `Alert`
  component shows API messages.

## 7. Testing

- **Backend — PHPUnit feature tests** on sqlite `:memory:`, one file per use case:
  - Register (customer + provider creates pending profile)
  - Login (success; **suspended user blocked**; email-or-phone)
  - Search (filters by category/city/min_rating; approved-only; pagination shape)
  - Admin (approve/reject provider; 403 for non-admin)
  - Booking (create pending; accept/reject by owner provider; cancel by customer;
    422 invalid transition; 403 cross-user)
  - Wishlist (add; duplicate is idempotent; remove; 403 for non-customer)
  - Factories: User, Category, ProviderProfile, Booking (states).
- **Frontend:** clean `vite build` + manual run-through of each page. (No automated FE
  tests in this practice scope.)

## 8. Seed Data

- 1 admin (`admin@herfaa.ly`), 1 customer (`ali@herfaa.ly`), several **approved**
  providers across categories with seeded ratings, 1 **pending** provider
  (`pending@herfaa.ly`). All passwords: `password`. Categories seeded (e.g. plumbing,
  electrical, carpentry, painting, AC).

## 9. Build Order (high level)

1. Backend foundation — Sanctum, `/api/v1`, ApiResponse envelope, `role` middleware,
   CORS, MySQL config.
2. Migrations + models + factories + seeders.
3. UC1/UC2 Auth.
4. UC3 Providers/Search + categories.
5. UC4 Admin moderation.
6. UC5 Bookings.
7. UC6 Wishlist.
8. Feature tests (alongside each module).
9. Frontend: convert template to JS, foundation (axios/Tailwind/RTL/router/auth),
   then pages per use case.
10. Manual end-to-end verification.
