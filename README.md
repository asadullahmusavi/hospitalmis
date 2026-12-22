# Denta MIS

A single-clinic dental management application for Afghanistan. PHP classes use PDO with the MySQL-compatible MariaDB server bundled with XAMPP. HTML, CSS and JavaScript run locally without a frontend build. The interface is English and supports Unicode names and notes. Times use Asia/Kabul. Fees use whole Afghanis (AFN).

## Start on Windows

Install [XAMPP for Windows](https://www.apachefriends.org/download.html) with PHP 8.1 or later and Git. For an existing DentaMIS Desktop checkout run this single line in PowerShell.

```powershell
Set-Location -LiteralPath (Join-Path ([Environment]::GetFolderPath('Desktop')) 'DentaMIS') -ErrorAction Stop; git pull --ff-only origin main; if ($LASTEXITCODE -eq 0) { .\DentaMIS.cmd }
```

For a fresh checkout, clone this repository and double-click DentaMIS.cmd. Run that file again for subsequent sessions. The launcher searches drive roots for xampp. For a custom folder, set XAMPP_HOME to its full path before launching.

The launcher starts XAMPP MySQL if needed, reads its port from mysql/bin/my.ini and prompts for the MySQL root password if required for first setup. It creates a separate dentamis_xampp database and dentamis_app account. Keep %LOCALAPPDATA%\DentaMIS\xampp.json private. It stores the database and initial admin credentials. This setup does not migrate records from other databases.

XAMPP PHP serves the public directory on the first free local port from 8080 through 8089. Apache is optional. The browser opens automatically. On first use, sign in as **admin** with the generated password printed in PowerShell. Change that password from the account menu. The launcher stops printing it after it changes. Keep that window open. Ctrl+C stops the website and leaves the shared database running. Use the XAMPP Control Panel to stop MySQL when no other apps need it.

By default the database starts with 12 fictional Afghan patients, 3 dentists, 6 example services, 44 appointments, 33 completed visits and 33 sample payments. Do not contact the sample numbers. For an empty clinic, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start.ps1 -EmptyClinic` in the project folder on the very first run. This retains the service catalog.

## Desktop workspace

Toggle the sidebar for more space or use the full-screen button in the top bar. The browser remembers the desktop sidebar setting. Press **Ctrl+K**, type part of a patient name, phone or #ID, and use the arrow keys and Enter to open a record. The patient overview shows the admission chart, treatment plan and three latest appointments. **Visit history** has the complete list.

## Staff and permissions

Existing installations keep the administrator account and credentials. The first upgrade creates an employee profile for the original admin. No shared staff passwords or extra demo logins are created.

1. Open **Team → Staff accounts → Add employee**. Enter a name, username, role and initial password. Each employee has one role. For a dentist, first create the clinical profile in **Clinic setup**, then link it to the login. An existing dentist profile does not automatically grant sign-in access.
2. Give the initial password to the employee privately. Each staff member can change it under **My account → Change password**. An administrator can edit other employees, reset passwords or disable accounts. Changes invalidate the employee's existing sessions. Administrators cannot change their own role or disable themselves.
3. Open **Roles & permissions**. Each ring shows the number of enabled permissions out of fifteen configurable areas. Click a role card to filter its employees. Switches affect everyone with the role. Linked switches turn on prerequisites or turn off dependent access. Review the changes and choose **Save permissions**. The next request reads the new policy.

| Role | Default access |
| --- | --- |
| Administrator | All areas. Staff accounts, role editing, clinic setup and database backups remain administrator-only. |
| Dentist | Patient directory, admission, appointments, charts, plans, treatment, prescriptions and X-rays. Dentists can complete their assigned visits and issue and void their own prescriptions. |
| Receptionist | Patient demographics, registration, appointments and check-in. Demographic edits preserve clinical notes, allergies and chart selections. |
| Accountant | Invoices, collections, expenses, reports, financial export, payroll and point of sale. Billing includes the patient identity and service without treatment notes. |

All roles have an overview, a password change form and personal attendance. Anyone granted clinical access can see clinic-wide charts. Restrict clinical and financial access to authorized staff. The role matrix controls areas of work, with one setting per area. The activity panel shows the latest account, permission, attendance correction and recovery events.

## Employee attendance

- Use **Clock in** or **Clock out** in the sidebar or Attendance screen. One shift per employee is supported per Kabul calendar day. A missing entry stays unmarked.
- **Attendance** shows a selected day, a monthly log, total completed hours and CSV export. Regular employees see only their records.
- Administrators and staff granted team attendance access can mark a day present, absent or on leave. They can correct clock times with a required reason. A forgotten clock-out can be corrected by selecting the original date. Open shifts are excluded from totals. Overnight shifts and payroll calculations are outside this version.

## Backup and restore

**Before updating an older installation**, stop the launcher and back up the existing `dentamis_xampp` database with a tool that includes binary data. Keep the existing `%LOCALAPPDATA%\DentaMIS\xampp.json` private. The normal startup creates the new tables without deleting existing data.

1. In **Administration → Backup & restore**, select **Create backup**. Enter a separate passphrase of at least 12 characters twice. Use a password manager to keep it. The application cannot recover that passphrase.
2. Download the encrypted `.denta` file to a separate drive. It includes all app tables, password hashes, images, permissions and attendance. Keep the app version and XAMPP configuration separately. The launcher stores backups in `%LOCALAPPDATA%\DentaMIS\backups`. A server started manually can use DENTA_BACKUPS outside the web root. The default is the ignored storage/backups folder.
3. To recover, stop other work and sign in as an administrator. Use only a trusted file from a compatible Denta MIS schema. Select a local backup or upload a file up to 128 MB. For larger archives copy the file to the local backup directory, then refresh. Enter the backup passphrase, your current account password and the word `RESTORE`. Restoring replaces all application data, including staff accounts and passwords.
4. The app authenticates the file before replacing data, creates a safety snapshot using the same passphrase and imports into InnoDB within a transaction. It keeps foreign keys enabled. All old sessions expire after success. Sign in using an administrator account from the restored file. Check the patients, X-rays, totals and staff list. A safety snapshot can also be restored from this screen.
5. Test recovery regularly on a separate installation. Local snapshots share the computer's failure risk. Backup and restore require the PHP sodium extension. The launcher tries to load the bundled DLL if needed. Ensure sufficient free space for the archive, safety snapshot and database recovery log.

## Prescriptions and X-rays

- Open **Patients → select a patient → Prescriptions → New prescription**. Check the identity and recorded allergies. Select the dentist and issue date. Enter up to 12 medications with strength, dose, directions and duration. The app stores the dentist’s entries without generating recommendations or checking for drug interactions.
- **View & print** opens a copy for review and signature. The printed name, birth date and dentist reflect the issue record. To correct an entry, void it with a reason and create a replacement. The voided record remains visible in history.
- Open **X-rays → Add X-ray** to upload one JPEG or PNG of up to 10 MB and 40 megapixels. Choose the type and capture date, then optionally enter FDI tooth numbers and notes. DICOM files require a separate viewer. This feature is for reference and record management.
- Search by image type, date, tooth or notes. Open a thumbnail to zoom, drag, rotate or adjust contrast. These changes affect the view only. Download the original to retrieve the uploaded bytes. **Archive** hides it from the active list. Select **Include archived** to restore an image.
- Original images and any embedded metadata are stored in the database. Protect exports and backups as patient records. Allow for increased database size, and include binary data when backing up, for example with the MySQL dump option `--hex-blob`.

## Expenses and financial reports

1. Choose **Add expense** from Billing or Expenses. Record a positive whole AFN amount, date paid, payee, category, method and optional note or receipt reference. The ledger supports date, category, status and text filters. Totals cover all paid expenses in the date range. A void requires a reason and excludes the entry from totals.
2. Choose **View report** to carry the selected date range into Financial reports. Quick ranges end today. Custom dates are inclusive in Kabul time.
3. **Treatment fees** counts completed visits by appointment date. **Collected** tracks each payment by the date received, including partial payments for earlier visits. **Net cash flow** subtracts non-voided expenses and POS refunds by payment date from collections. Estimates and unpaid fees do not increase net cash flow.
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
  users ||--o| employees : identifies
  roles ||--o{ employees : assigns
  roles ||--o{ role_permissions : permits
  dentists |o--o| employees : links
  employees ||--o{ attendance : works
  users ||--o{ attendance : records
```

Each completed visit has one treatment, which also serves as its invoice. Its fee is stored independently of the catalog. The remaining balance is computed from payments. Completion and payment recording use database transactions. Cancelled visits remain in the history.

## Architecture and upgrades

- The front controller in `public/index.php` loads the request handler in `src/Application.php`. PHP views are grouped by screen in `src/Views`.
- `Access` maps pages and actions to permissions. `Staff` owns account and grant changes. `WorkforceActions` dispatches staff, attendance and backup writes. `Attendance` handles shift validation and monthly reporting.
- `Backups` obtains the table order from the installed schema, excludes generated columns, and imports bound row values. `BackupStream` uses PHP sodium's Argon2id password derivation and authenticated secret stream. Backups contain data only. Older SQL dumps are not accepted by this screen.
- Edit design tokens in `public/style.css`, the application shell in `public/css/desktop.css` and staff components in `public/css/workforce.css`. Shared views live in `src/Views/partials`. For a new page, add its permission to `Access`, navigation entry to the layout, and register the view with `Application`.
- `PatientRecords`, `Appointments` and `Billing` own their database transactions. `ToothSelection` validates FDI codes for admissions and treatments.
- `public/js/anatomy.js` builds the meshes. `renderer.js` handles projection, shading and surface picking. `chart.js` manages form and interaction state.
- `RecordActions` dispatches writes to `Prescriptions`, `PatientImages`, `Expenses` and the care plan service. Prescription lines, image files and tooth associations use transactions. `ReportPeriod` defines the date boundaries for the ledger and `FinancialReport`.
- Stop the web server with Ctrl+C and back up `dentamis_xampp` before upgrading. Restart with DentaMIS.cmd after updating. Setup uses CREATE TABLE IF NOT EXISTS and skips demo entries when a user already exists. Earlier single-tooth treatment records remain readable.

## Integration checks

Run `node tests/chart.mjs` with Node 22.7+ to test rendering and surface selection at three sizes. The application itself does not require Node.

On a separate test machine with PHP 8.4 and pdo_mysql, provision a disposable MySQL database named denta. Set DB_HOST, DB_PORT, DB_USER, DB_PASSWORD and ADMIN_PASSWORD for the test instance. Run `php database/setup.php` with demo data enabled. Then set DENTA_TEST=yes and run `php tests/integration.php` once. The test writes records and checks the appointment workflow, prescription rollback and voiding, invalid uploads, separate service and payment dates, and expense/report reconciliation.

For image checks, start `php -S 127.0.0.1:8080 -t public` on that disposable instance. In another shell with the same ADMIN_PASSWORD and DENTA_TEST=yes, run `node tests/images.mjs`. This uploads a synthetic PNG to demo patient #1.

For recovery checks run the integration and image tests first. Set DENTA_BACKUPS to an isolated temporary directory. Create a second empty database named denta_test_restore_1 and run setup against it with DEMO_DATA=0. With DB_NAME pointing back to the original **test** database and DENTA_TEST_RESTORE set to denta_test_restore_1, run `php tests/recovery.php`. Both must be disposable. The test user needs trigger privileges in the target to test rollback. This test replaces all target data.

## Scope

Denta MIS runs on localhost using the PHP development server. It supports one clinic, fixed half-hour appointments and one service per visit. Use fictional data for evaluation. Before using identifiable patient data, review deployment security, database permissions, audit coverage, backup retention, privacy requirements and recovery procedures. Keep credentials, exports, backups and patient information out of Git.

## Payroll, inventory and point of sale

Back up the database before updating. The launcher creates missing tables. Existing role permissions are preserved. Sign in as an administrator and grant payroll, inventory, purchasing, point of sale or refund permissions as appropriate in **Roles & permissions**. Payroll access includes viewing everyone's compensation and recording salary expenses. Restoring a previous release's backup replaces the database and leaves the new tables empty.

1. Check **Attendance** for missing or incomplete shifts. Link each dentist to a staff account. In **Payroll**, choose a month and set each employee's salary, scheduled hours, commission percentage, bonus and deduction for that month. Review the calculation before recording payment. A closed month, no open shifts and positive net pay are required.
2. Base salary is prorated by completed hours plus eligible leave. Overtime is added separately. Commission covers treatment money received in the month for the linked dentist, including partial payments on older visits. Review leave limits and overtime rates before posting. Taxes and any additional adjustments are manual. Recording payment creates a single expense dated today and freezes the payslip. It does not transfer funds. Paid entries cannot be edited or voided in the app.
3. In **Inventory**, create a product and receive each batch with quantity, unit cost and optional expiry. Set the retail price to zero for internal supplies. Record patient use, loss or disposal with **Remove units** and a reason. For supplier invoices use **Purchasing** to receive stock and record payment once. Avoid duplicating these entries in Inventory or Expenses. Valuation uses remaining usable stock at purchase cost.
4. In an empty demo inventory, administrators can add 16 fictional products with AFN prices and example batches. Use a separate test database. These records affect stock counts.
5. In **Point of sale**, search by SKU or name, choose a category and optionally show only available products. Enter adds a single matching product. Check quantities and payment method, then record money already received. Reprint under **Receipts**. Financial reports separate POS receipts by payment method. Billing shows treatment money only.
6. Use **Appearance** for six palettes, three density settings and larger text. These are saved per browser. Use the Print button after filtering a list. Open individual receipts and payslips for document printing.

## Desktop workflows

Press **Alt+J** to find a page by name, then use the arrow keys and Enter. Available pages follow the signed-in role. Ctrl+K still opens patient search for authorized staff.

- **Payroll** uses one rule set per employee per month. Mark approved leave in Attendance. New forms suggest 150% of hourly pay for overtime, eight hours per leave day and zero paid leave days until configured. Existing months retain their previous calculation until changed. Missing time and absences reduce pay through one shortfall calculation. Check for missing attendance before posting. There is no automated leave approval, accrual, tax or bank transfer.
- **Purchasing** lets authorized staff add, edit and deactivate suppliers. Select Receive purchase to enter an invoice and up to 50 new batches. Each invoice reference must be unique for that supplier and each batch code unique for the product. Enter payment separately with Review & pay. Each installment is a locked expense. A receipt of goods alone has no cash impact. The invoice register shows outstanding balances, due dates and payment history.
- **Point of sale → Receipts** lets staff with the refund permission select a sold batch, quantity, reason and disposition. Confirm the refund externally using the original method. Discard is the default. Restock only eligible, unopened, unexpired goods. The Returns tab shows the dated log. Original receipts remain gross amounts.
- **Financial reports** compares the selected range with the immediately preceding equal number of days. The supplier aging summary shows unpaid balances on the end date. Retail margin includes refunds by refund date, so a period can have negative margin. CSV includes daily cash flow, retail results and supplier aging.

See [Calculation and processing rules](ALGORITHMS.md) for examples and implementation details.

## Overview and 3D dental studio

The interface runs locally in English. The rotating molar appears once per browser tab session. Press a key or click to dismiss it. A slower navigation or form submission shows a loading indicator after 240 milliseconds. The operating system's reduced motion setting skips the opening animation and disables decorative movement. The animated bars on the opening screen are decorative.

**Overview** shows seven or fourteen days of visits for staff with scheduling access. Click a bar to open the day. Blue counts non-cancelled appointments and green counts completed visits. Staff with billing access and no scheduling access see treatment receipts instead. Overview refreshes chart data every 30 seconds while the tab is visible, pausing during modal interactions. A notice lets staff reload changed appointment rows. Open forms stay intact.

Open **3D dental studio** in the sidebar. Choose Dental implant, Tooth extraction, Orthodontics or Maxillofacial surgery. Select a component to highlight it, drag or use arrow keys to rotate, and use the position slider or Play motion to review the animation. The top, front and side buttons switch viewpoints. Reset restores the initial camera and position.

### Plan a procedure

Back up the clinic before upgrading. The launcher adds the studio table on startup. Staff with patient care permission can open a chart from **Save & plan in 3D** during admission, **Plan in 3D** on a patient record or the studio patient selector.

1. Review the admission findings and select only the sites for this procedure. Use the permanent or primary chart, or select permanent teeth on the jaw illustration. Removing a selection leaves the admission findings intact.
2. Choose a procedure. Check the booking service and total AFN estimate. The studio preselects a matching catalog name when available. For other services, choose the appropriate booking manually or have an administrator add a service under Clinic setup.
3. Set the follow-up date, add notes and save. Each save creates a plan item covering the selected teeth. Book from the treatment plan. Completing the visit records the actual treatment and fee.
4. Open a procedure from history to review the original selection. Saving again creates a new item. Withdrawn items remain in history.

The illustrations use generic geometry. Only the procedure and tooth selection are patient-linked. The geometry is unsuitable for diagnosis, measurement, outcome prediction or surgical guidance.

### Print and finance

Use **Print model** for the current view and selection, **Print plan** for non-withdrawn items and the open estimate, or **Print history** for the complete record including withdrawn items and visits. Use A4 portrait and disable browser headers and footers. Page counters depend on browser support.

**Financial reports** compares the selected range to the preceding period of equal length. Switch between Overview, Balances, Retail margin and Daily ledger. Print report includes all sections. Cash flow follows payment dates. Unpaid treatment balances use visit dates and payments received by the selected end date. Supplier balances use the invoice due date. Retail margin excludes operating expenses.

Run `node tests/chart.mjs` for chart picking, mesh bounds, animation state and camera tests.
