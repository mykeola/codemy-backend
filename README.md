# Codemy Backend (Modular Monolith)

Welcome to the **Codemy** core engine. This platform uses a **Modular Monolith** architecture designed for extreme scalability, data isolation, and secure financial automation.

## 🏗 Architectural Blueprint: MVCSR

This project follows the **Model-View-Controller-Service-Repository/Listener** pattern. Unlike standard Laravel apps, logic is grouped by **Module**, not by file type.

### Directory Structure

```text
app/Modules/
└── [ModuleName]/
    ├── Controllers/  # Entry points & Request validation
    ├── Models/       # Data representation & Relationships
    ├── Services/     # THE BRAIN: All business logic resides here
    ├── Listeners/    # Event-driven side effects (e.g., Payouts)
    ├── Migrations/   # Module-specific schema
    └── Routes/       # Module-specific API endpoints

```

---

## ⚖️ The Core Laws of the System

### 1. The Service Isolation Law

**Never** put business logic in a Controller.

* **Bad:** Calculating a lecturer's 80% cut in `CourseController`.
* **Good:** Calling `EarningService->recordDirectSale()` from a Listener or Controller.

### 2. The Cross-Module Boundary Law

Modules are isolated.

* **Rule:** Module A cannot write directly to Module B's database table.
* **Action:** Module A must call a Service provided by Module B or dispatch a global Event.

### 3. The Triple-Lock Payout Rule

To prevent double-crediting lecturers, every payout must pass three checks:

1. **Reference Lock:** The `transaction_reference` in the `earnings` table must be unique.
2. **Price Lock:** Subscription retainers only trigger for courses with `price = 0` or `null`.
3. **Time Lock:** Subscription enrollments are valid for **30 days**. Re-allocation only triggers a new payout if the previous enrollment is "stale" (> 30 days).

---

## 🚀 Getting Started for Developers

### 1. Environment Setup

Clone the repo and create your `.env`. You **must** define these keys:

```bash
APP_KEY=            # php artisan key:generate --show
DB_CONNECTION=mysql
FRONTEND_URL=       # The React URL (no trailing slash)
PAYSTACK_SECRET_KEY=
GEMINI_API_KEY=

```

### 2. Dependency Installation

```bash
composer install
npm install && npm run build

```

### 3. Database & Migrations

We use a custom `ModularServiceProvider` that automatically finds migrations inside the module folders.

```bash
php artisan migrate --force

```

---

## 📡 API Standards

### Standard Response Envelope

All responses must return this JSON structure:

```json
{
    "status": "success",
    "message": "Action completed",
    "data": { ... }
}

```

### Authentication

* **Driver:** Laravel Sanctum.
* **Header:** `Authorization: Bearer {token}`.

---

## 🛠 Adding a New Module

To add a feature (e.g., "Webinars"):

1. Create `app/Modules/Webinars`.
2. Add sub-folders: `Controllers`, `Models`, `Services`, `Routes`.
3. Define routes in `Routes/api.php`. The system will automatically prefix them with `/api/`.
4. If the feature requires a payout, add a Listener to react to the `PaymentProcessed` event.

---

## 🛡 Security & Content Protection

* **Private Files:** Digital products are stored on the `local` disk. Use `LibraryController@generateLink` to create temporary **Signed URLs** for downloads.
* **Public Assets:** Thumbnails and avatars are stored on the `public` disk and accessed via `asset('storage/...')`.

