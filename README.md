# Denta MIS v1

A single-clinic dental management application for Afghanistan. PHP 8.4 classes use PDO and MySQL 8.4. HTML, CSS and JavaScript run locally without a frontend build. The interface is English and supports Unicode names and notes. Times use Asia/Kabul. Fees use whole Afghanis (AFN).

## Start on Windows

Install Git for Windows and Docker Desktop with Linux containers. Start Docker Desktop, then paste this into PowerShell.

```powershell
Set-Location ([Environment]::GetFolderPath('Desktop'))
git clone https://github.com/asadullahmusavi/hospitalmis.git DentaMIS
if ($LASTEXITCODE -ne 0) { throw 'Clone failed. Check Git or the existing DentaMIS folder.' }
Set-Location .\DentaMIS
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start.ps1
```

The first launch downloads images, builds PHP with pdo_mysql, creates the schema and opens [Denta MIS](http://127.0.0.1:8080). Sign in as **admin** with the generated password printed in PowerShell. The password is the full value after the first equals sign. Keep the local .env file private and retain it across restarts. Changing ADMIN_PASSWORD after initialization does not reset the stored login.

By default the database starts with 12 fictional Afghan patients, 3 dentists, 6 example services, 44 appointments, 33 completed visits and 33 sample payments. Names and mobile numbers are illustrative. Do not contact them. To omit demo patients, dentists and visits, append `-EmptyClinic` to the Start.ps1 command on the first run. This retains the example service catalog.

### Later sessions

```powershell
Set-Location (Join-Path ([Environment]::GetFolderPath('Desktop')) 'DentaMIS')
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start.ps1
```

Run `docker compose stop` from the same folder to stop the app. The named MySQL volume persists. Removing the volume deletes the clinic records. Keep the folder name stable because Compose uses it to identify the project. Use `docker compose logs web` for startup errors. Check that port 8080 is free.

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

Use a disposable database. The test inserts records. From the project folder after initial setup, run the following once with the separate project name shown. The test service has no published web port.

```powershell
docker compose -p dentatest run --rm -e DENTA_TEST=yes -e DEMO_DATA=1 web sh -c "php database/setup.php && php tests/integration.php"
docker compose -p dentatest stop
```

## Scope

This is a localhost prototype with one administrator, fixed half-hour visits, one service per visit and a PHP development server. Use fictional records for evaluation. Before storing identifiable patient data, arrange individual staff accounts and permissions, access auditing, protected backups and restore tests, secure deployment and a privacy review. Keep credentials, exports and patient information out of Git.
