# Denta MIS

A single-clinic dental management application for Afghanistan. PHP classes use PDO with the MySQL-compatible MariaDB server bundled with XAMPP. HTML, CSS and JavaScript run locally without a frontend build. The interface is English and supports Unicode names and notes. Times use Asia/Kabul. Fees use whole Afghanis (AFN).

## Start on Windows

Install [XAMPP for Windows](https://www.apachefriends.org/download.html) with PHP 8.1 or later and Git. For an existing DentaMIS Desktop checkout run this single line in PowerShell.

```powershell
Set-Location -LiteralPath (Join-Path ([Environment]::GetFolderPath('Desktop')) 'DentaMIS') -ErrorAction Stop; git pull --ff-only origin main; if ($LASTEXITCODE -eq 0) { .\DentaMIS.cmd }
```

For a fresh checkout, clone this repository and double-click DentaMIS.cmd. Run that file again for subsequent sessions. The launcher searches drive roots for xampp. For a custom folder, set XAMPP_HOME to its full path before launching.

The launcher starts XAMPP MySQL if needed, reads its port from mysql/bin/my.ini and prompts for the MySQL root password if required for first setup. It creates a separate dentamis_xampp database and dentamis_app account. Keep %LOCALAPPDATA%\DentaMIS\xampp.json private. It stores the database and initial admin credentials. This setup does not migrate records from other databases.

XAMPP PHP serves the public directory on the first free local port from 8080 through 8089. Apache is optional. The browser opens automatically. Use **admin** and the generated password printed in PowerShell. Keep that window open. Ctrl+C stops the website and leaves the shared database running. Use the XAMPP Control Panel to stop MySQL when no other apps need it.

By default the database starts with 12 fictional Afghan patients, 3 dentists, 6 example services, 44 appointments, 33 completed visits and 33 sample payments. Do not contact the sample numbers. For an empty clinic, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start.ps1 -EmptyClinic` in the project folder on the very first run. This retains the service catalog.

## Desktop workspace

Toggle the sidebar for more space or use the full-screen button in the top bar. The browser remembers the desktop sidebar setting. Press **Ctrl+K**, type part of a patient name, phone or #ID, and use the arrow keys and Enter to open a record. The patient overview shows the admission chart, treatment plan and three latest appointments. **Visit history** has the complete list.

## Prescriptions and X-rays

- Open **Patients → select a patient → Prescriptions → New prescription**. Check the identity and recorded allergies. Select the dentist and issue date. Enter up to 12 medications with strength, dose, directions and duration. The app stores the dentist’s entries without generating recommendations or checking for drug interactions.
- **View & print** opens a copy for review and signature. The printed name, birth date and dentist reflect the issue record. To correct an entry, void it with a reason and create a replacement. The voided record remains visible in history.
- Open **X-rays → Add X-ray** to upload one JPEG or PNG of up to 10 MB and 40 megapixels. Choose the type and capture date, then optionally enter FDI tooth numbers and notes. DICOM files require a separate viewer. This feature is for reference and record management.
- Search by image type, date, tooth or notes. Open a thumbnail to zoom, drag, rotate or adjust contrast. These changes affect the view only. Download the original to retrieve the uploaded bytes. **Archive** hides it from the active list. Select **Include archived** to restore an image.
- Original images and any embedded metadata are stored in the database. Protect exports and backups as patient records. Allow for increased database size, and include binary data when backing up, for example with the MySQL dump option `--hex-blob`.

## Expenses and financial reports

1. Choose **Add expense** from Billing or Expenses. Record a positive whole AFN amount, date paid, payee, category, method and optional note or receipt reference. The ledger supports date, category, status and text filters. Totals cover all paid expenses in the date range. A void requires a reason and excludes the entry from totals.
2. Choose **View report** to carry the selected date range into Financial reports. Quick ranges end today. Custom dates are inclusive in Kabul time.
3. **Treatment fees** counts completed visits by appointment date. **Collected** tracks each payment by the date received, including partial payments for earlier visits. **Net cash flow** subtracts non-voided expenses by payment date from collections. Estimates and unpaid fees do not increase net cash flow.
4. Hover over or focus a chart column to see its date range and amounts. Review expenses by category, receipts by method, and fees by service. Print the report or export the daily totals and overall total as CSV. Days with no activity are omitted from the table and CSV. The CSV contains no patient identifiers.

## Patient admission

Select **Patient admission** in the sidebar or **Add patient** on Overview. Record patient information and the reason for the visit. The chart is optional for general visits.

- Select teeth directly on the model or by their FDI numbers. Choose Review, Decay, Fracture, Missing, Filling or Crown before selecting a tooth. Each tooth holds one current finding. Use Undo to reverse an accidental change before saving. R and L refer to the patient’s right and left.
- Switch between **Permanent** (32 teeth) and **Primary** (20 teeth). Both sets of selections are retained for mixed dentition. Use the number grid for keyboard entry.
- Drag to turn the arches, expand for a larger view, or zoom and drag to pan. Restore labels resets the viewing angle. Click a tooth with another finding to reclassify it. Click with the same finding or remove its chip to deselect it.
- Save and reopen the patient to review or change the chart. At visit completion, **Use marked teeth** copies the current selection into an editable list. Confirm only the treated teeth. Changes to the admission chart do not rewrite completed treatments.

The 3D model is a general illustration for selection. It does not represent a scan of the patient or provide a diagnosis. Rendering is local and uses no external services.

## Plans, follow-ups and the front desk

1. On a patient profile, select **Add plan item**. Pick a service, select teeth from the chart chips or enter FDI codes, and set the proposed fee and follow-up date. The catalog price is a starting estimate.
2. **Follow-ups** lists unbooked items. Filter by overdue, due today or upcoming. The sidebar count includes overdue and today. This worklist does not send messages.
3. Use **Book** on a plan item to keep the appointment linked. The time picker shows half-hour starts from 08:00 to 17:30 Kabul time and excludes collisions for both the dentist and patient. Other half-hour times can be typed. The server checks again on save.
4. **Manage → Reschedule** retains the link and allows a dentist change before check-in. Cancelling the appointment returns the plan item to Follow-ups. Withdrawing an unbooked item removes it from the active plan.
5. On the appointment day, use **Check in** and **Seat patient**. The overview and **Appointments** show who is waiting or in the chair. Filter by stage and dentist. Refresh to see changes made in another window.
6. Confirm treated teeth and the final fee before completing the visit. The linked item then counts as completed. Only the final fee affects the balance. Use separate plan items for services requiring separate visits.

## Try the workflow

1. Open **Clinic setup** to add dentists and services. Select **Add patient** to register a patient with a mobile number starting with 07 or +937.
2. Search the patient directory, open a patient, and book a 30-minute appointment. You can enter a past visit. The schedule prevents overlapping slots for either the patient or dentist.
3. In **Appointments**, choose the date and select **Manage**. Cancel to free a slot, or complete a visit after its start time. Record notes, optional comma-separated FDI tooth numbers and the agreed fee.
4. Open **Billing** to record partial or full payments and print invoices. Payment entries document funds collected outside the application. The patient profile shows visit history and payment details.

## Database relationships

See [schema.sql](database/schema.sql) for keys, constraints and indexes.

```mermaid
erDiagram
  patients ||--o{ appointments : books
  dentists ||--o{ appointments : handles
  services ||--o{ appointments : defines
  appointments ||--o| treatments : produces
  treatments ||--o{ payments : receives
  users ||--o{ treatments : records
  users ||--o{ payments : collects
  patients ||--o| patient_intakes : describes
  users ||--o{ patient_intakes : updates
  patient_intakes ||--o{ intake_teeth : flags
  treatments ||--o{ treatment_teeth : records
  intake_teeth ||--o| tooth_findings : classifies
  patients ||--o{ care_items : plans
  services ||--o{ care_items : estimates
  care_items ||--o{ care_teeth : includes
  appointments |o--o| care_items : schedules
  appointments ||--o| visit_flow : tracks
  patients ||--o{ prescriptions : receives
  dentists ||--o{ prescriptions : issues
  prescriptions ||--|{ prescription_lines : contains
  patients ||--o{ patient_xrays : has
  patient_xrays ||--o{ xray_teeth : covers
  patient_xrays ||--|{ xray_chunks : stores
  users ||--o{ expenses : records
```

Each completed visit has one treatment, which also serves as its invoice. Its fee is stored independently of the catalog. The remaining balance is computed from payments. Completion and payment recording use database transactions. Cancelled visits remain in the history.

## Architecture and upgrades

- The front controller in `public/index.php` loads the request handler in `src/Application.php`. PHP views are grouped by screen in `src/Views`.
- `PatientRecords`, `Appointments` and `Billing` own their database transactions. `ToothSelection` validates FDI codes for admissions and treatments.
- `public/js/anatomy.js` builds the meshes. `renderer.js` handles projection, shading and surface picking. `chart.js` manages form and interaction state.
- `RecordActions` dispatches writes to `Prescriptions`, `PatientImages`, `Expenses` and the care plan service. Prescription lines, image files and tooth associations use transactions. `ReportPeriod` defines the date boundaries for the ledger and `FinancialReport`.
- Stop the web server with Ctrl+C and back up `dentamis_xampp` before upgrading. Restart with DentaMIS.cmd after updating. Setup uses CREATE TABLE IF NOT EXISTS and skips demo entries when a user already exists. Earlier single-tooth treatment records remain readable.

## Integration checks

Run `node tests/chart.mjs` with Node 22.7+ to test rendering and surface selection at three sizes. The application itself does not require Node.

On a separate test machine with PHP 8.4 and pdo_mysql, provision a disposable MySQL database named denta. Set DB_HOST, DB_PORT, DB_USER, DB_PASSWORD and ADMIN_PASSWORD for the test instance. Run `php database/setup.php` with demo data enabled. Then set DENTA_TEST=yes and run `php tests/integration.php` once. The test writes records and checks the appointment workflow, prescription rollback and voiding, invalid uploads, separate service and payment dates, and expense/report reconciliation.

For image checks, start `php -S 127.0.0.1:8080 -t public` on that disposable instance. In another shell with the same ADMIN_PASSWORD and DENTA_TEST=yes, run `node tests/images.mjs`. This uploads a synthetic PNG to demo patient #1.

## Scope

This is a localhost prototype with one administrator, fixed half-hour visits, one service per visit and a PHP development server. Use fictional records for evaluation. Before storing identifiable patient data, arrange individual staff accounts and permissions, access auditing, protected backups and restore tests, secure deployment and a privacy review. Keep credentials, exports and patient information out of Git.
