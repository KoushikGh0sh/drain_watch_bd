# DrainWatch BD

## Web UI submission and GitHub Pages

The browser-only UI is in `docs/`. It uses HTML, CSS, JavaScript and browser storage to demonstrate the project workflow. Open `docs/index.html` or serve the project folder and visit `/docs/`. The demo includes Resident, Authority and Response Team accounts. Select an account at login and enter `DrainWatchDemo123`.

Demo changes are local to the current browser. Accounts created during the demo appear in the account selector. Use fictional passwords because this static classroom demo stores its account information in browser storage. Use **Reset demo data** on the login screen to restore the sample accounts and reports.

In the GitHub repository, choose **Settings → Pages → Deploy from a branch → main → /docs → Save**. The expected site address is `https://KoushikGh0sh.github.io/drain_watch_bd/`. Check the published page after GitHub finishes deployment.

For a five-minute presentation, submit a report as Resident, switch to Authority to review and assign a team, then mark it In Progress and Resolved. Return to Resident and show the report history. Categories, individual authority employee accounts, photo attachments and editing/deletion before review are also demonstrated.

A CSE311L database project for reporting and tracking waterlogging and drainage incidents. The interface uses plain PHP and CSS, and all application data uses MySQL. The app uses local assets and runs offline once PHP and MySQL are installed.

## Run on another computer

1. Install XAMPP and start Apache and MySQL in its control panel; XAMPP includes PHP and MariaDB. The full project is tested with PHP 8.0.30, MySQL 8.0.46, and XAMPP MariaDB 10.4.32. Alternatively, use PHP 8.0 or later with `pdo_mysql` and `fileinfo`, plus MySQL 8.0.16 or later. Use one running database server and match its port in the app configuration.
2. Open phpMyAdmin from XAMPP (or MySQL Workbench/the MySQL client) as a local database administrator. Create the database and a local user. Replace the example password below.

   ```sql
   CREATE DATABASE drainwatch_bd CHARACTER SET utf8mb4;
   CREATE USER 'drainwatch'@'localhost' IDENTIFIED BY 'replace-with-your-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON drainwatch_bd.* TO 'drainwatch'@'localhost';
   USE drainwatch_bd;
   ```

3. With `drainwatch_bd` selected, execute `database/schema.sql`, then `database/seed.sql`. Import them once into an empty database. You can open and execute the files in Workbench, use phpMyAdmin's Import tab, or use the MySQL client's `source` command.
4. Copy `app/config.example.php` to `app/config.php` and enter your local MySQL settings. Keep this file out of the submitted ZIP and source control.
5. From the project directory, create the demo accounts and start PHP. If `php` is missing from PATH, use the full path to your PHP executable.

   ```text
   php scripts/create-demo-users.php YourDemoPassword
   php -S 127.0.0.1:8000 -t public
   ```

6. Open <http://127.0.0.1:8000>. PHP creates `storage/uploads` on the first upload. The directory must be writable by the PHP process.

The demo script creates `resident@example.test` and `staff@example.test` with the password you provide, plus five fictional response teams with password `Drainwatch` (case sensitive). Team emails are `responder@example.test`, `responder2@example.test`, `responder3@example.test`, `responder4@example.test`, and `responder5@example.test`. Re-running the script adds missing accounts, updates previous demo names, and retains existing passwords and assignments. To transfer an existing installation, export the database and copy the uploaded image files separately.

For an older installation with the 24-team demo roster, run `php scripts/update-responder-roster.php` once. It removes only the surplus unused demo accounts and resets all remaining responder passwords to `Drainwatch`. If a surplus team has any linked records, the update stops and rolls back instead of removing its history.

### Verify a fresh installation

1. Extract the source ZIP into a new folder and follow the setup above using a fresh database. For a parallel installation on the same computer, choose a different database name and HTTP port and put the new database name in `app/config.php`.
2. Create the demo users and reports. Open the app, log in as Staff, and search for `[Demo` on **Dashboard**. The report table should show ten matches on a fresh database.
3. In the filter form, choose **Resolved** and select **Filter**. Two demo reports should match. Click a report number and confirm its **Assignments** are ended and **Report history** shows resolution.
4. Follow the classroom demo below to verify a fresh report from submission through resolution using all three roles.

If the login page loads but login fails, check that MySQL is running, the schema and seed were imported into the configured database, and the demo account script completed. If PHP cannot bind to port 8000, use another port in the startup command and browser address.

## SQL submission sample

`DrainWatch-BD-submission.sql` and the copy under `database/` contain the same schema and fictional sample data. Import either into an empty database as an alternative to importing `schema.sql` and `seed.sql`; do not import both paths into the same database. This sample includes `admin@gmail.com` / `admin`, five response team accounts (`responder@example.test` through `responder5@example.test`) with password `Drainwatch`, and `ayesha@example.test`, `tanvir@example.test`, and `farhan@example.test` with password `DrainWatchDemo123`. The sample photo records illustrate database metadata and do not include actual image files; upload your own photos in the full application. Running the demo-user script after this import is optional and adds its separate resident/employee accounts.

## Classroom demo

In the full PHP application, the single administrator can open **Authority dashboard → Employees** to create individual Authority employee accounts and view the directory. Other Authority employees can review, assign, reject, and update incidents and manage categories. They cannot access employee or responder account management. Enter the employee's name, unique email, and password to create an ordinary Staff account with a generated employee ID. Report details and history show the employee name and ID.

The administrator is the unique Staff account whose email matches `admin_email` in `app/config.php`. The default is `admin@gmail.com`. The demo setup creates this account with password `admin`. Resident and employee demo accounts use the password passed to the setup script; the five demo responder accounts use `Drainwatch`. To designate another existing Authority account, change that single setting locally. New member creation cannot grant administrator access. No database migration is required.

As administrator, open **Authority dashboard → Responders** to see the response teams and their login emails. Enter a team or company name, unique email, and a password of at least 8 characters, then select **Create responder**. New accounts use the password entered by the administrator and immediately appear in report assignment choices. The five original demo teams retain their existing passwords. To sign in as a team, log out and select **Responder sign-in**.

To remove an unused account, open **Employees** or **Responders**, select **Delete** in its directory row, and confirm with **Delete account**. **Cancel** returns without deleting. Only the administrator can delete accounts. The administrator account is protected, and MySQL foreign keys prevent deletion of any account linked to reports, assignments, or history. A deleted account can no longer sign in or continue an existing session.

The login page has an **Authority sign-in** link for accounts with the MySQL `Staff` role. Sign in as `staff@example.test` with your demo password. The **Authority dashboard** opens the full incident list and provides shortcuts to the pending review and urgent queues. Select a report number to review it, set priority, assign responders, or reject it. After assignment, use **Update incident status** to mark the report **In Progress** or **Resolved**. Resolution requires a note and ends all active assignments. Use **Categories** to manage the category list.

To populate the dashboard with ten fictional incidents after creating the demo accounts, run:

```text
php scripts/create-demo-reports.php
```

The script adds two incidents per status, including a report with two active responders and a reassigned report. Existing examples are skipped. As Staff, open **Dashboard** and search for `[Demo` to see the examples. Open a report number to see assignments and history. Search for `[Demo 3]` to see both active responders or `[Demo 6]` to see the ended assignment and its replacement.

To attach photos, log in as Resident and open **Submit report**. Under **Incident photos**, select up to five JPEG or PNG files, 2 MB each. Click **+ Add photos** to choose another batch while keeping your earlier selections. After submission, the **Incident photos** gallery appears on the report details page. Select a photo to open it at full size. To find it later, select **Dashboard**, then open the report number in **My reports**.

For five photos at the maximum size, PHP needs a request limit above 10 MB. If your PHP installation has a lower limit, start the development server with:

```text
php -d post_max_size=12M -d upload_max_filesize=2M -S 127.0.0.1:8000 -t public
```

### Upgrade an existing database for multiple photos

With `drainwatch_bd` selected, run `database/migrations/001_report_images.sql` as a MySQL administrator. The migration adds the `report_image` table. Existing photos remain available through their original references. A fresh install already includes the new table in `schema.sql`.

### Correct a report before review

As Resident, open **Dashboard**, then select a report number from **My reports**. Use **Edit report** to change its details or photos, or **Delete report** to open the confirmation page. These options are available only to the resident who submitted it and only before an authority saves a review or changes the status. Edits are recorded in report history.

1. As Resident, submit a blocked-drain incident and open its history.
2. As Staff, set High priority and check one or both responders, then save assignments.
3. As an assigned Responder, start work, add a progress note, and resolve with a note.
4. As Resident, reopen the report and confirm the final status and history.
5. As Staff, filter the dashboard by status and try rejecting a second report with a reason.
6. Run examples from `database/queries.sql` in MySQL Workbench.

## Database rules

The five original tables cover accounts, categories, incidents, assignments, and history. The `report_image` table links each new photo to its incident with a foreign key. An incident can have multiple responders. Staff change the active set by checking the intended responders. Removed assignments retain their original records with an end time. Resolution or rejection closes all active assignments. Former responders retain read access to previously assigned reports, while only active responders can change them.

MySQL enforces keys, foreign keys, allowed column values, and row checks. PHP enforces role and transition rules and locks the incident row while applying changes. Transactions keep the report, assignments, and history consistent. Dates use Bangladesh time in both PHP and MySQL.
