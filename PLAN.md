# BIMCAD Projects MVP - Architecture & Development Plan

## 1. Technology Stack
* **Framework:** Laravel 13
* **Admin/UI Engine:** Filament PHP v5 (Native Tables & Forms)
* **Styling & Interactivity:** Tailwind CSS v4, Alpine.js
* **Exports:** `spatie/laravel-pdf` (Invoices), `maatwebsite/excel` (Timesheets)
* **Versioning:** Trunk-based development (GitHub Flow) with Semantic Versioning (SemVer)

## 2. Database Schema & Models
* **`User`**: Core authentication. 
  * Added columns: `role` (Enum: `super_admin`, `admin`, `employee`), `internal_rate` (Decimal).
* **`Client`**: Basic client profiles (Name, Company, Contact).
* **`Project`**: The core entity.
  * Columns: `billing_type` (Enum: `hourly`, `fixed`), `fixed_budget` (Nullable Decimal), `hourly_rate` (Nullable Decimal), `status`.
* **`Project_User`** (Pivot): Explicitly links Employees to their assigned Projects.
* **`Task`**: Granular work items attached to a Project. 
  * Columns: `title`, `status` (Enum: `pending`, `in_progress`, `completed`, `cancelled`).
* **`TimesheetEntry`**: The immutable financial ledger (Snapshot Model).
  * Columns: `task_id`, `user_id`, `date_worked`, `hours` (Decimal), `description`, `snapshot_internal_rate` (Decimal), `snapshot_billing_rate` (Decimal - for hourly projects).

## 3. Core Features & Considerations
* **Three-Tier RBAC:** Implemented via strict Laravel Policies bound to the User `role` Enum. Filament will natively hide navigation items and columns (like `internal_rate`) from unauthorized roles.
* **Hybrid Billing & Real-time Profit:** 
  * *Hourly:* Revenue = `SUM(hours * snapshot_billing_rate)`.
  * *Fixed:* Profit = `fixed_budget` - `SUM(hours * snapshot_internal_rate)`. Calculated dynamically for Super Admin dashboard widgets.
* **Privacy Mode:** An Alpine.js toggle injected into the Filament header. Instantly applies a `.privacy-blur` CSS class to the `<body>`, blurring all elements tagged with a specific money class. State persists via session fallback.
* **Project Dashboard:** A highly optimized native Filament List View. Grouped by `status` to simulate pipeline visibility. Advanced table filters added for Client, Project Lead (Admin), and Status.
* **Automated Invoicing:** A Custom Filament Action Button ("Generate Billing") appears when a Project reaches the "For Invoicing" status. It triggers the generation of a PDF Invoice and/or an Excel Timesheet export based on the timesheet snapshot data.

## 4. Implementation Steps
1. **Foundation:** Initialize Laravel, configure database, and set up base Models/Migrations/Factories.
2. **Filament Setup:** Install Filament v5, configure the admin panel, and set up authentication.
3. **RBAC:** Implement the `role` Enum on the User model and create Laravel Policies.
4. **Core Resources:** Build Filament Resources for Clients, Projects (with Hybrid Billing reactive forms), and Tasks.
5. **Timesheets:** Implement TimesheetEntry resource with Snapshot Model logic (auto-filling rates on save).
6. **Financial Dashboards:** Build the Super Admin dashboard widgets for real-time profit and cost calculations.
7. **Privacy Mode:** Implement the Alpine.js global toggle and session persistence.
8. **Exports:** Integrate PDF and Excel generation for the "For Invoicing" workflow.
