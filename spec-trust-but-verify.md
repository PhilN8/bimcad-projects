# Spec: Trust-but-Verify — BIMCAD Projects Against Its Brief and README

## Problem Statement

BIMCAD Projects is presented — in its README and in the original client brief it was built from — as a BPO management platform with three-tier role-based visibility, hybrid Fixed Price / Hourly billing with real-time profit for the Super Admin (Owner), immutable historical rates, a Privacy Mode for safe screen-sharing, a filterable project dashboard, and invoicing on a "For Invoicing" status.

A trust-but-verify audit found that every one of those claims is at best partially true in the running code: money fields leak to roles that should never see them, an Employee can edit far more than task status, the per-project profit view is dead code, the global profit figure counts money that has not been invoiced, Privacy Mode misses the very form fields where rates are typed, historical rate snapshots can be rewritten, invoicing is manual rather than generated, the README names the wrong PDF library, and the test suite is effectively empty — the one meaningful test is not even executed, and the factories needed to write real tests are empty stubs.

The problem, from the owner's perspective: the platform cannot be trusted with client money or internal costs until each documented claim is either proven by a test or made true in code — and there is currently no safety net that would catch a regression.

## Solution

Treat the client brief as the requirements authority and the README as the set of claims under test. Write spec-first automated tests for each claim (a failing test first, then fix the code to green — never encode contradicted behaviour as "expected"), fix every contradiction the audit found, in risk order — visibility leaks first, then money correctness, then invoicing, then dashboard, then Privacy Mode cosmetics — and correct the README where it, rather than the code, is wrong.

The end state: every documented behaviour is backed by a passing test at the highest available seam; no internal cost, margin, or rate reaches a role that should not see it, including in page payloads; historical rates are tamper-proof at the model layer; an immutable invoice record is generated when a project reaches "For Invoicing"; and the test suite actually runs.

## User Stories

1. As a Super Admin (Owner), I want to see all financial data — revenue, internal labor cost, and profit — across all projects, so that I can judge the business's real profitability.
2. As a Super Admin, I want per-project financials (budget or hourly revenue vs. internal cost vs. profit) on the project itself, so that I can assess a single engagement without leaving it.
3. As a Super Admin, I want the global profit figure to count only projects that have reached "For Invoicing" or "Completed", so that reported profit is money earned, not pipeline fiction.
4. As an Admin (Project Manager), I want to manage projects and their status, including seeing client-facing billing values (fixed budget, hourly rate) I need to do that job, so that I can run engagements day to day.
5. As an Admin, I want internal labor costs, internal rates, and profit margins to be completely invisible to me — absent from pages, forms, tables, and payloads, not merely hidden — so that the brief's confidentiality rule holds even against a curious user inspecting page source.
6. As an Employee, I want to see only the projects I am assigned to, so that other clients' work is not exposed to me.
7. As an Employee, I want to log my hours only against my own name and my assigned projects' tasks, so that tampered submissions cannot attribute hours to someone else or to unassigned work.
8. As an Employee, I want to update only the status of tasks on my assigned projects, so that I can report progress without being able to rename, reassign, or rewrite tasks.
9. As a Super Admin, I want hourly projects billed as total hours × the client's agreed hourly rate, so that invoices reflect the contracted rate.
10. As a Super Admin, I want Fixed Price projects billed at the agreed fixed amount, with internal labor cost tracked against that budget, so that real-time profit on fixed work is visible.
11. As a Super Admin, I want every timesheet entry to snapshot the employee's internal rate and the project's billing rate at logging time, so that later rate changes never rewrite history.
12. As a Super Admin, I want historical snapshots to be impossible to alter — by form, by mass assignment, or by direct model update — so that financial logs are truly immutable.
13. As a Super Admin, I want a timesheet entry's employee and task locked after creation (hours may still be corrected), so that cost attribution cannot silently shift to a different person or project.
14. As a Super Admin, I want an intentional zero rate to be respected rather than overwritten by a fallback, so that free-of-charge or internal-only entries record correctly.
15. As an Admin, I want a project reaching "For Invoicing" to automatically produce a persisted invoice summary of billable items, so that issuing an invoice is a download, not an assembly task.
16. As a Super Admin, I want each entry into "For Invoicing" to create a new immutable invoice version — the latest being current, earlier ones retained untouched — so that what was issued remains auditable even if the project later moves back and returns.
17. As a client reviewing an invoice, I want every line shown rounded to the cent and the total to equal the sum of the displayed lines exactly, so that the document foots correctly.
18. As an Admin, I want to download the invoice as a PDF and a detailed timesheet report (Excel) for a project at "For Invoicing", so that I can send professional documents for client review before payment.
19. As a Super Admin, I want the Excel timesheet to show each entry's hours and snapshot billing rate for hourly work, and the fixed amount to appear on the invoice for Fixed Price work, so that each document type carries the numbers appropriate to it.
20. As any user screen-sharing in a client meeting, I want one click on Privacy Mode to blur every currency and rate value on screen — tables, widgets, and form inputs alike — so that no money figure is visible to the client.
21. As a Project Manager, I want the project dashboard to filter by Client, Project Lead, and Status, so that I can find engagements quickly.
22. As the Owner, I want the README to describe the platform as it actually is, so that portfolio claims never again drift from reality.
23. As a developer, I want a real, runnable automated test suite with usable factories, so that every claim above stays proven and regressions fail loudly instead of silently.

## Implementation Decisions

- **Authority order:** the original client brief is the requirements source; the README is the claim set under test. Where the README promises more than the brief, the code is held to the README as well. Purely descriptive README errors are fixed in the README, not in code.
- **Test posture:** spec-first. Each claim gets a failing test before its fix; contradicted current behaviour is never pinned as expected. Implementation is ordered by risk: visibility leaks, money correctness, invoicing, dashboard/filters, Privacy Mode cosmetics.
- **Visibility is server-side:** hiding a money value means the unauthorized role never receives it — not present in rendered HTML, form/table payloads, or underlying records served to that role. Employee sees no money fields at all. Admin sees client-facing billing values needed to manage projects, but never internal rates, internal costs, or profit. Super Admin sees everything.
- **Employee constraints are policy-enforced:** task editing is status-only for Employees; timesheet creation is restricted to the Employee's own identity and assigned projects' tasks at the policy/model layer, so tampered form payloads cannot bypass them. List scoping alone is not accepted as enforcement.
- **Profit recognition:** per-project revenue, internal cost, and profit remain computed in real time from snapshot rates (Fixed: agreed budget; Hourly: Σ hours × snapshot billing rate; profit = revenue − internal cost). The global summary counts only projects at "For Invoicing" or "Completed". The per-project financials view is restored for Super Admin.
- **Snapshot immutability:** snapshots are written once at creation from the employee's internal rate and the project's billing rate; they are not mass-assignable and cannot be changed by any subsequent update. An entry's employee and task are likewise locked after creation; correcting hours remains possible. A zero internal rate is a valid snapshot value.
- **Invoice generation:** entering "For Invoicing" automatically persists an invoice record capturing its billable lines and total at that moment. Re-entering the status creates a new version; superseded versions are never mutated. Downloads (PDF invoice, Excel timesheet) render from the current persisted record. Invoice totals equal the sum of the displayed, cent-rounded lines for both billing types.
- **Privacy Mode** remains a cosmetic, client-side blur for screen-sharing, applied to every money-bearing surface including form inputs. It is not a security control and is never relied on for authorization.
- **Dashboard** keeps the list view with Client, Project Lead, and Status filters; no Kanban is built (the brief allowed list *or* Kanban, and the README claims the list).
- **Test infrastructure prerequisites:** the non-executable snapshot test is repaired and made runnable; domain factories are completed (users gain role states; projects gain hourly/fixed/for-invoicing states) so tests do not depend on per-call attribute scaffolding; tests run on the project's supported PHP version against an isolated in-memory database.
- **Documentation correction:** the README's PDF library attribution is corrected to the library actually in use; no library swap is performed to satisfy prose.

## Testing Decisions

- A good test asserts externally observable behaviour — what a role sees and can do, what numbers a document shows, what a rate change does to history — never internal implementation details such as which columns are fillable or which method computed a value.
- **Primary seam (existing, highest):** authenticated feature tests driving the admin panel's list/edit/create pages and dashboard as each role — covering visibility leakage (including payload absence), Employee status-only editing, timesheet tampering resistance, dashboard filters, invoice action availability by status, and Privacy Mode markup on every money surface.
- **Model seam (existing, same harness):** tests through the public model API for money arithmetic (both billing types, recognized-status profit rule, invoice sums-to-the-cent), snapshot creation and non-retroactivity under both employee-rate and project-rate changes, snapshot immutability, and locked entry attribution. Several of these behaviours have no UI surface, so the model API is the highest honest seam for them.
- **Export seam (existing):** the Excel timesheet's mapped rows and the rendered invoice document are asserted as output — Fixed shows the agreed amount; Hourly shows hours × snapshot rate per line with a footing total.
- **Prior art:** one existing snapshot test (currently non-runnable) establishes the intended style — Pest feature tests with `RefreshDatabase` and factories. The two scaffold example tests are not a meaningful pattern to follow. There is no browser-test infrastructure and none is added in this pass; Privacy Mode's toggle behaviour itself is therefore verified by render assertions, with true browser testing deferred.
- All new tests must be discovered and executed by the default test run; a test that does not run does not count as coverage.

## Out of Scope

- Kanban dashboard view (brief offered list *or* Kanban; list is delivered).
- Word-format export (brief allowed Word *or* Excel; Excel is delivered, PDF invoice included).
- Swapping the PDF library to match legacy README wording.
- Real-browser (Playwright-style) testing of the Privacy Mode toggle, including installing browser-test tooling.
- Re-snapshotting rates when a timesheet entry is reassigned — reassignment is prevented instead.
- Any change to the three-tier role model itself (no new roles, no external permissions package).
- Publishing/triage workflow changes beyond applying the `ready-for-agent` label to this spec.

## Further Notes

- Audit baseline at spec time: filters verified working; RBAC, billing/profit, Privacy Mode, snapshot immutability, and invoicing each only partially implemented, with the specific gaps enumerated in the stories and decisions above; the test suite effectively empty (two scaffold tests run; the one domain test written but undiscovered and unrunnable).
- The `triage` skill was installed as part of producing this spec so the standard label vocabulary (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`) is configured in the repo; publication of this spec to the GitHub issue tracker additionally requires the GitHub CLI to be installed and authenticated, which it currently is not on the development machine.
- "Project Lead" in the dashboard filter denotes the assigned-user relationship on a project, per current behaviour; no separate lead concept is introduced.
