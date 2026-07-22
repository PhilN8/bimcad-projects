# BIMCAD Projects MVP

A streamlined management platform built for a BPO business. The platform manages projects, employee hours, and provides high-level financial reporting for the owner. It features a Three-Tier RBAC system, Hybrid Billing Logic, an immutable Rate History using the Snapshot Model, and a unique "Privacy Mode" for safe screen-sharing.

![BIMCAD Projects MVP preview](Custom%20BPO%20Management%20Platform.png)

This MVP is based on a real Upwork project brief for a custom BPO management platform. The README presents the work as a polished portfolio-style summary while keeping the original business goals intact: project oversight, employee time tracking, billing visibility, and owner-level reporting.

## Main Considerations
* **Three-Tier User Roles:** Super Admin (Owner), Admin (Project Manager), and Employee. Each role has strict visibility rules implemented via Laravel Policies.
* **Hybrid Billing Logic:** Supports both Fixed Price and Hourly Billing projects. It tracks internal labor costs vs. the fixed budget to show real-time profit for Super Admins.
* **"Privacy Mode" Feature:** A global UI toggle that instantly blurs or hides all currency and rate values using Alpine.js and Tailwind CSS for safe screen-sharing during client meetings.
* **Immutable Rate History (Snapshot Model):** Financial logs strictly retain historical rates. If a client's hourly rate changes today, it does not retroactively change the data for past entries.
* **Project Dashboard:** A clean list view with advanced filters (Client, Project Lead, Status) for efficient project management.
* **Automated Invoicing & "For Invoicing" Status:** When a project reaches the "For Invoicing" status, the system automatically generates a summary of billable items and allows export to PDF (Invoice) or Excel (Timesheet Report).

## Tech Stack
* **Laravel 13**
* **Filament PHP v5**
* **Tailwind CSS v4 & Alpine.js**
* **Spatie PDF & Maatwebsite Excel**