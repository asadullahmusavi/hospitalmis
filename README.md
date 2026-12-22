# Denta MIS v1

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
