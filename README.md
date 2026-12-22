# Denta MIS v1

A single-clinic dental management application for Afghanistan. PHP 8.4 classes use PDO and MySQL 8.4. HTML, CSS and JavaScript run locally without a frontend build. The interface is English and supports Unicode names and notes. Times use Asia/Kabul. Fees use whole Afghanis (AFN).

## Start on Windows

On x64 Windows with Git and internet access, run this once in PowerShell.

```powershell
Set-Location ([Environment]::GetFolderPath('Desktop'))
git clone https://github.com/asadullahmusavi/hospitalmis.git DentaMIS
if ($LASTEXITCODE -eq 0) { & .\DentaMIS\DentaMIS.cmd }
```

For an existing Desktop copy, update and start with this single line.

```powershell
Set-Location -LiteralPath (Join-Path ([Environment]::GetFolderPath('Desktop')) 'DentaMIS') -ErrorAction Stop; git pull --ff-only origin main; if ($LASTEXITCODE -eq 0) { & .\DentaMIS.cmd }
```

For later sessions, double-click **DentaMIS.cmd**. Keep the window open and press Ctrl+C to stop. The first run downloads about 315 MB of PHP and MySQL ZIP archives, checks SHA-256 hashes, extracts them under `%LOCALAPPDATA%\DentaMIS`, and prepares a local database. No global server installation is required. If a runtime DLL is missing, install the [Microsoft x64 Visual C++ runtime](https://aka.ms/vs/17/release/vc_redist.x64.exe) and retry.

The launcher opens [Denta MIS](http://127.0.0.1:8080). Sign in as **admin** with the password printed in the window. Keep the entire local application data folder private. It contains the database, credentials.json, and MySQL logs. Changing the password in the JSON file does not reset the database login. The launcher uses localhost ports 8080 and 33306 and shares one database across checkouts under the same Windows account. It does not migrate previous installations.

By default the database starts with 12 fictional Afghan patients, 3 dentists, 6 example services, 44 appointments, 33 completed visits and 33 sample payments. Do not contact the sample numbers. For an empty clinic, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start.ps1 -EmptyClinic` in the project folder on the very first run. This retains the service catalog.

## Try the workflow

1. Open **Clinic setup** to add dentists and services. Select **Add patient** to register a patient with a mobile number starting with 07 or +937.
2. Search the patient directory, open a patient, and book a 30-minute appointment. You can enter a past visit. The schedule prevents overlapping slots for either the patient or dentist.
3. In **Appointments**, choose the date and select **Manage**. Cancel to free a slot, or complete a visit after its start time. Record notes, the optional two-digit FDI tooth number and the agreed fee.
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
```

Each completed visit has one treatment, which also serves as its invoice. Its fee is stored independently of the catalog. The remaining balance is computed from payments. Completion and payment recording use database transactions. Cancelled visits remain in the history.

## Integration checks

On a separate test machine with PHP 8.4 and pdo_mysql, provision a disposable MySQL database named denta. Set DB_HOST, DB_PORT, DB_USER, DB_PASSWORD and ADMIN_PASSWORD for the test instance. Run `php database/setup.php` with demo data enabled. Then set DENTA_TEST=yes and run `php tests/integration.php` once. The test writes records.

## Scope

This is a localhost prototype with one administrator, fixed half-hour visits, one service per visit and a PHP development server. Use fictional records for evaluation. Before storing identifiable patient data, arrange individual staff accounts and permissions, access auditing, protected backups and restore tests, secure deployment and a privacy review. Keep credentials, exports and patient information out of Git.
