# Developer Guidelines & Scaling Rules

To maintain the integrity of the **Codemy** platform during scaling, all developers from Antigravity must adhere to these architectural laws and coding standards.

## 1. The Architectural Law (MVCSR)
We use a **Modular Monolith** pattern. Logic is grouped by feature, not just by file type.
- **Model:** Data schema.
- **View:** React Frontend (keep API logic in `src/api`).
- **Controller:** Request validation and response routing ONLY.
- **Service:** THE BRAIN. 100% of business logic (calculations, external APIs) must live here.
- **Repository/Listener:** Handle data persistence and event-driven side effects.

## 2. Frontend & Authentication Rules
* **Sanctum Headers:** The frontend **must** send the Bearer Token in the Authorization header for any route marked as `Auth: Student/Lecturer/Admin` in the `API_SPECIFICATION.md`.
* **Standard Envelopes:** All responses use the global JSON format:
    `{ "status": "success", "message": "...", "data": { ... } }`

## 3. Module Isolation Constraints
* **No Direct DB Access:** Module A must NEVER query Module B's tables. Use Service injection or Events.
* **Strict Migrations:** Always place migrations inside the module's `Migrations/` folder. The `ModularServiceProvider` will automatically load them.
* **Standard Envelopes:** All responses must use the global JSON format:
    `{ "status": "success", "message": "...", "data": { ... } }`

## 4. Financial Safety: The Triple-Lock Rule
When modifying payout or enrollment logic, you MUST verify:
1.  **Reference Uniqueness:** Use `transaction_reference` unique constraints to prevent double-crediting.
2.  **Price Gating:** Ensure subscription retainers only apply to courses with `price = 0` or `null`.
3.  **Time Gating:** Enrollments for subscription courses are valid for **30 days**. Logic must check `created_at` before triggering new retainers.

## 5. Module Boilerplate Requirement
Every new module must follow this structure:
`app/Modules/[Name]/`
├── `Controllers/`
├── `Models/`
├── `Services/`
├── `Listeners/`
├── `Migrations/`
└── `Routes/api.php`

## 6. Deployment Rules (Railway)
* Never hardcode credentials. Use `${{Reference_Variables}}`.
* Any database change requires a `php artisan migrate --force` in the deployment start command.