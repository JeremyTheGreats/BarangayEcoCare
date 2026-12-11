# BarangayEcoCare

BarangayEcoCare is a web-based waste reporting and community eco-care system for residents, waste collectors, barangay officials, and administrators. It provides a shared place to submit waste concerns, record collection and segregation activity, manage reward points, and track community progress.

## Features

- **Resident accounts:** Register with an email and password or use Google/Facebook sign-in. New accounts wait for administrator approval.
- **Waste reports:** Residents submit a concern, location, description, and optional photo. Officials and administrators update report status and can award points when resolving a report.
- **Collection schedules:** Officials and administrators create schedules for a purok, choose a waste type, and optionally assign a collector. Collectors start a route with “On my way”, grade it with a QR and photo from the Observations section, then approve it in My Schedule.
- **Segregation observations:** Collectors record bin checks for an active resident. The area field fills from the resident's saved address. Officials and administrators review observations and can award points when approving them.
- **Points and rewards:** Residents see their points and transaction history, request available rewards, and track request status. Staff can approve a request or cancel it and refund its points.
- **Account administration:** Administrators review accounts, assign roles, and activate or deactivate accounts.
- **Staff account creation:** Administrators can create active collector and official accounts with hashed local passwords.
- **Purok-wide grading:** Collectors scan the purok QR code, submit a grade and photo evidence, and award the same point amount to every active resident whose saved address matches that route. Grade events and resident ledger transactions are stored separately and linked. QR labels use the registered barangay ID format `PUROK:100001` through `PUROK:100015`.
- **Resident updates:** The resident dashboard checks every 10 seconds for changes to reports, schedules, rewards, points, and reward requests, then reloads the current tab when data changes. Residents also see unread/read alerts for collector messages, purok grades, and point awards without waiting for a page reload.
- **Community leaderboard:** Dashboards show the five highest performing areas based on approved observations and the share of bins sorted correctly.

## User roles

| Role | Main tasks |
| --- | --- |
| Resident | Submit waste reports, view report status and collection schedules, earn points, request rewards, and update a phone number. |
| Collector | View assigned collection schedules, mark a route complete, and submit resident segregation observations. |
| Official | Review and resolve reports, manage schedules, review reward requests and segregation observations, and award points. |
| Administrator | Manage accounts and rewards, and access the official reporting, scheduling, and review tools. |

Names, email addresses, and addresses are read-only in profile pages. Users can edit their phone number and password.

## Technology

- PHP 8.1 or later
- MySQL or MariaDB
- Apache (XAMPP is supported)
- HTML, CSS, and JavaScript
- PHP extensions: `mysqli` with mysqlnd, `fileinfo`, and `curl` for social sign-in

## Run locally with XAMPP

1. Copy the project folder into XAMPP's `htdocs` directory. The default social sign-in callback URLs expect the folder name `CapstoneProject`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Create/import the database by importing [`database/ecocare.sql`](database/ecocare.sql) in phpMyAdmin. The script creates and selects the `ecocare` database and includes sample data and starter rewards.
4. The default database connection is `127.0.0.1:3306`, database `ecocare`, username `root`, and an empty password. To change it, create a `.env` file in the project root:

   ```dotenv
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=ecocare
   DB_USER=root
   DB_PASSWORD=
   ```

5. Open [http://localhost/BarangayEcoCare/](http://localhost/CapstoneProject/) in a browser.
6. Create a resident account from the signup page. An administrator must approve it before the resident can log in.

The SQL file contains sample accounts. Their passwords are not documented here; use your own account setup for local development and do not use sample credentials in a live deployment.

### Updating an existing database

If `ecocare` is already installed, run [`database/migrations/2026_12_purok_grading_notifications.sql`](database/migrations/2026_12_purok_grading_notifications.sql), then [`database/migrations/2026_12_collector_purok_grade_evidence.sql`](database/migrations/2026_12_collector_purok_grade_evidence.sql), and finally [`database/migrations/2026_12_collector_qr_observation_workflow.sql`](database/migrations/2026_12_collector_qr_observation_workflow.sql), each once, in phpMyAdmin before using the grading workflow or resident notifications. These migrations preserve existing grade history and do not alter the `users` table.

## Google and Facebook sign-in

Social sign-in requires provider application credentials. Add them to the root `.env` file:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost/BarangayEcoCare/connection/google_callback.php

FACEBOOK_APP_ID=
FACEBOOK_APP_SECRET=
FACEBOOK_REDIRECT_URI=http://localhost/BarangayEcoCare/connection/facebook_callback.php
```

Configure the same callback URLs in each provider's developer console. If the project runs at a different hostname or folder path, update the redirect URI values to match.

## Project layout

```text
CapstoneProject/
|-- config/       Database, environment, and dashboard helpers
|-- connection/   Google and Facebook sign-in handlers
|-- database/     MySQL/MariaDB schema and starter data
|-- images/       Static image assets
|-- src/          Authentication pages, dashboards, and form actions
|-- style/        Site and dashboard stylesheets
|-- index.php     Public landing page
`-- README.md     Project documentation
```

## Data and points

The current system stores users, waste reports, schedules, rewards, reward claims, point transactions, segregation observations, purok grades, and resident notifications in MySQL/MariaDB. Point balances are calculated from the resident's point transaction history. Resolving a waste report awards the amount entered by staff (the form defaults to 50 points); a report is rewarded only once. Approving a segregation observation can also award points. Purok grading records one grade event and one linked point transaction per active resident in the selected area; a request token prevents duplicate processing if the same form is resubmitted.

Landing-page figures and sample records should be treated as demonstration data unless they are connected to an operational database and verified by the barangay.
