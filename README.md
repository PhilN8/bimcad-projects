# BIMCAD Projects MVP

A streamlined management platform built for a BPO business. The platform manages projects, employee hours, and provides high-level financial reporting for the owner. It features a Three-Tier RBAC system, Hybrid Billing Logic, an immutable Rate History using the Snapshot Model, and a unique "Privacy Mode" for safe screen-sharing.

![BIMCAD Projects MVP preview](Custom%20BPO%20Management%20Platform.png)

This MVP is based on a real Upwork project brief for a custom BPO management platform. The README presents the work as a polished portfolio-style summary while keeping the original business goals intact: project oversight, employee time tracking, billing visibility, and owner-level reporting.

## Main Considerations
* **Three-Tier User Roles:** Super Admin (Owner), Admin (Project Manager), and Employee. Visibility is enforced with Laravel Policies, Filament visibility rules, and model-level guards — internal costs and profit margins never reach Admin or Employee roles, including in page payloads.
* **Hybrid Billing Logic:** Supports both Fixed Price and Hourly Billing projects. It tracks internal labor costs vs. the fixed budget to show real-time profit for Super Admins; the global financial summary counts only "For Invoicing" and "Completed" projects as recognized profit.
* **"Privacy Mode" Feature:** A global UI toggle (Alpine.js) that instantly blurs all currency and rate values with a CSS filter for safe screen-sharing during client meetings. It is a cosmetic screen-share aid, not a security control.
* **Immutable Rate History (Snapshot Model):** Timesheet entries snapshot the employee's internal rate and the project's hourly rate at logging time, and the snapshots (and the entry's employee/task assignment) cannot be altered afterwards. If a rate changes today, it does not retroactively change the data for past entries.
* **Project Dashboard:** A clean list view with advanced filters (Client, Project Lead, Status) for efficient project management.
* **Automated Invoicing & "For Invoicing" Status:** When a project reaches the "For Invoicing" status, the system automatically generates and persists an immutable invoice record (a new version each time the project re-enters the status) summarizing billable items, and allows export of that record to PDF (Invoice, via DomPDF) or Excel (Timesheet Report). Invoice totals always equal the sum of the displayed lines.

## Testing
* **Pest feature tests:** Role visibility and Employee constraints, snapshot immutability, billing arithmetic and recognized profit, persisted invoicing and exports, dashboard filters, and Privacy Mode rendering are covered by Pest tests that run against an in-memory SQLite database (`php artisan test`).

## Tech Stack
* **Laravel 13**
* **Filament PHP v5**
* **Tailwind CSS v4 & Alpine.js**
* **DomPDF (Barryvdh Laravel DomPDF) & Maatwebsite Excel**