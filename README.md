# Early Mercy College CBT & Report Card MVP

Laravel 10 source package. This is an application source overlay, not a complete Laravel framework installation (the `vendor` directory is installed by Composer).

## Requirements
- PHP 8.1+
- Composer
- Node.js and npm (to build the local React interface)
- MySQL 8+ or MariaDB

## Deploying on Render
The application is a Laravel site; Render serves both the pages and built frontend assets. It is not currently a separate Vercel frontend and API.

1. Push this project to a Git provider and create a Render Blueprint from the repository. `render.yaml` defines the Docker web service and production environment settings for `https://emc.sch.ng`.
2. Provide an externally hosted, reachable MySQL 8+ or MariaDB database. Enter its host, database name, username, and password when Render requests the `DB_*` environment variables. Do not commit credentials or copy a local database password into this repository.
3. Set `ADMIN_BOOTSTRAP_PASSWORD` in Render to a unique password of at least 12 characters. Keep the generated `APP_KEY` stable; do not regenerate it after the first deployment.
4. The Blueprint requests `emc.sch.ng` as a custom domain. In Render, open **Settings > Custom Domains** and confirm the domain was added. Then configure the exact apex and optional `www` records Render displays at the domain registrar. Use Render's destination hostname and record type; do not guess them. Remove conflicting existing `A`, `AAAA`, `ALIAS`, `ANAME`, or `CNAME` records for the hostname before adding the Render records. Wait for Render to verify the domain and issue its HTTPS certificate. The production environment is configured for secure cookies and Sanctum stateful requests on `emc.sch.ng`.
5. After the database environment variables are set, open the Render Shell and run:
   ```sh
   php artisan migrate --force
   php artisan db:seed --force
   ```
   Seeding creates the initial `admin` account with the password configured above. Sign in and change that password immediately.
6. Use an always-on paid web-service plan for exam sessions; free instances may sleep and cause startup delays. Load-test with the expected number of students before using the app for a live exam.

The Docker image builds frontend assets with `npm ci` and `npm run build`, serves Laravel from Apache on Render's assigned `PORT`, and sends application logs to Render. Database-backed sessions avoid losing student/admin sessions when an instance restarts. Render deployment, DNS, database provisioning, and traffic capacity still need to be verified in the Render account; this repository cannot guarantee zero downtime or latency.

## Install
1. Create a fresh Laravel 10 project:
   ```bash
   composer create-project laravel/laravel early-mercy-cbt "10.*"
   cd early-mercy-cbt
   ```
2. Resolve packages for the PHP version used by Apache (the school XAMPP setup uses PHP 8.1):
   ```bash
   composer config platform.php 8.1.0
   composer update --with-all-dependencies
   ```
3. Copy the contents of this package into the Laravel project, allowing files to merge/overwrite. (No Kernel.php edit is needed: middleware is referenced by class name in routes/web.php.)
4. Install React and build the offline-ready interface assets:
   ```bash
   npm install react react-dom
   npm run build
   ```
   Do not set `ASSET_URL` to a machine-specific URL when building: Vite embeds it in dynamically loaded JavaScript, and other devices would try to load assets from that build machine. Remove any `ASSET_URL` entry from `.env` and rebuild if the built assets contain an old host or port.
5. Configure `.env` with your MySQL database details. Create the database first, e.g. `early_mercy_cbt`.
6. Run:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
7. Visit `http://127.0.0.1:8000/login`

Seeded administrator:
- Username: `admin`
- Password: `password`
Change this password immediately before using real student data.

## First test workflow
1. Sign in as admin.
2. Create a class and subject. In Admin > Students, register a student; the app generates their login ID and temporary password.
3. Create an examination for that class and subject. Set objective count and the two time limits.
4. Add objective questions and options; mark the correct option using A, B, C or D.
5. Add the fixed theory questions.
6. Open `/student/login` in another browser or incognito window and sign in with the credentials given by the administrator.
7. Start the available examination. Objective answers are automatically scored. After objective submission/timeout, the theory questions are displayed for copying onto paper. No theory answer is entered online.
8. Open Admin > **CBT results and scores** to see each student's objective score as soon as the objective section ends. Enter or bulk-upload the theory marks after marking physical scripts.
9. From Admin > **Enter student marks**, select the class and subject. Upload the class CSV for continuous assessment marks, then use **Import CBT scores** to copy the combined objective + theory result into the report-card Exam column.
10. Open Admin > **Class results and report cards**. Printing is enabled only after all required subject marks for every student are complete.

## Uploading marks and completing report cards
- Mark sheets use the configured report-card maxima in `config/school.php` (default: 1st CA 15, 2nd CA 10, Assignment 5, Exam 70). The upload template adapts to the class's configured columns.
- In Admin > **Enter student marks** (or a teacher's assigned mark sheet), select a class and subject. Download the populated CSV, keep `admission_no` unchanged, fill the CA/manual mark columns, then upload and preview it. Blank CSV cells leave existing marks unchanged; enter `0` for an actual zero. An invalid row blocks the whole import. Use `admission_no,ca1,ca2,ca3,exam` as the default columns.
- For a CBT exam, Admin > Examinations > **Theory marks** shows each objective score. Assigned teachers can review objective/theory scores and save theory marks from their class-subject mark sheet. The theory score must be within that exam's configured maximum.
- Subject mark sheets show the professional mark columns: 1st CA /15, 2nd CA /10, Assignment /5, CBT /30, Theory /40, and Exam /70. When an exam includes theory, CBT is scaled to 30 and theory to 40, then combined into the 70-mark Exam column. Assignments and imports are saved without deleting or changing existing student records.
- Return to the class/subject mark sheet and select **Import CBT scores**. The app combines the objective + theory raw scores and scales the result to the report-card Exam maximum (70 by default). This fills only the Exam column and preserves CA marks.
- Check the class broadsheet for missing marks. Report-card printing stays blocked until every required CA and Exam mark is present for every student. A blank is "not entered"; `0` is a real mark.
- Admin > **CBT results and scores** lists attempts, objective marks, theory marks, combined CBT totals and completion status. Objective marks appear after the student completes the objective section; theory remains pending until marked.

## Important MVP limitations
- Offline exam timing uses the student's device clock until progress synchronizes; device clock changes cannot be independently verified by the server. Over plain HTTP, browsers do not enable the service worker for a LAN IP address, so an exam can continue while the device remains connected to the school Wi-Fi, but offline reload/recovery is not available. HTTPS is required for service-worker-based recovery. Test offline behavior before a real examination.
- Random objective questions are selected once per student and persisted, so refreshing does not reshuffle them. Answer options are NOT yet shuffled (planned).
- All students assigned to the same exam receive the same theory questions.
- This package does not implement parent/teacher portals, printable PDF report cards, audit logs, advanced grading scales, or hardened exam proctoring.
- Do not deploy publicly or use for a high-stakes examination until security review, backups, LAN load tests, and recovery tests have been completed.


## Running offline on the school network (XAMPP + Wi-Fi) - Early Mercy setup
**Principle:** the main school computer is the server. Phones and PCs only need a browser and the school Wi-Fi - nothing installed on them.

1. Install XAMPP (PHP 8.1 or newer) on the server PC. If the app folder you transfer includes `vendor` and `public/build/manifest.json`, Composer and Node.js are not needed on that server; otherwise prepare those dependencies and assets before transferring the folder. Prepare/import questions while you have internet access if needed.
2. Start Apache and MySQL in XAMPP. Use the server's `.env` DB settings (`DB_HOST=127.0.0.1`).
3. Give the server PC a fixed IP in the router (DHCP reservation), e.g. `10.159.97.6`. Find it with `ipconfig`. Without a DHCP reservation, the address can change when the PC reconnects or its lease renews.
4. Serve the app with XAMPP Apache (NOT `php artisan serve`). Put the project in `C:\project\htdocs\early-mercy-cbt-app`, paste `deploy/xampp-vhost.conf` into `C:\project\apache\conf\extra\httpd-vhosts.conf`, confirm `Listen 8080` and `Include conf/extra/httpd-vhosts.conf` are enabled in `httpd.conf`, then restart Apache. Allow port 8080 in Windows Firewall on the Private network.
5. On any phone or PC connected to the school Wi-Fi open `http://10.159.97.6:8080/student/login` (replace the sample address with the current server IP).
6. **After setup, unplug the internet.** All pages, styles and exams are served from the server itself (Bootstrap is bundled in `public/vendor`; there are no CDN or online calls).
7. Test with the router's internet cable removed before exam day.

When the school server remains reachable over Wi-Fi, the exam works without internet. If a student's device loses access to the server during an exam, the already-open exam can continue and synchronize when access returns. Offline page reload and cached exam recovery require HTTPS (or localhost); browsers do not enable service workers for an ordinary HTTP LAN address. Set up HTTPS on the school server and trust its certificate on student devices before relying on offline reload.

Student flow: the administrator creates the account, gives the student the generated login ID and temporary password, and the student signs in at `/student/login`.

## Student accounts, phone link and QR
- Student self-registration is disabled by default. An unknown login ID/password is rejected and cannot start an exam. Admin > Students > **Register student** creates a unique `EMC` login ID and temporary password; both are shown once in the success message. Students can change a known password on their dashboard; if it is lost, Admin > Students or the class teacher can **Reset password**. For CSV imports, print the generated login slips immediately.
- To find the phone link, on the XAMPP server run `ipconfig` and note the IPv4 address of the Wi-Fi/LAN adapter (for example `10.159.97.6`). Reserve that address in the router. Phones connected to the same Wi-Fi open `http://10.159.97.6:8080/student/login` (replace the sample IP with the server's IP).
- Admin > Students displays a QR code for the student login page. Scan it with a phone camera. The QR opens the login page only; the student still needs an account, login ID and password. Download/print the QR for students.
- Leave `STUDENT_LOGIN_URL` blank in the local `.env` to make the student QR use the hostname and port the admin used to open the app. For a stable printed QR, set a router-reserved address explicitly (for example, `STUDENT_LOGIN_URL=http://10.159.97.6:8080/student/login`). After changing `.env`, run `php artisan config:clear` (or rebuild the config cache with `php artisan config:cache`).
- Allow Apache through Windows Firewall on the Private network. Test the link and QR from a phone on the school Wi-Fi before exam day. If the server's IP changes, update the QR link and print it again.

## Answer protection
- Objective answers are saved in the student's browser and synced to the server while connected. If access to the server drops during an exam, the cached exam page and theory questions remain available, the device clock continues the timers, and saved progress syncs when connectivity returns. Start the exam while connected first.
- Signing out clears that browser's cached exam pages and locally saved exam progress. Do not sign out or clear browser data before offline progress has synchronized.
- Objective questions AND answer options are shuffled per student and saved, so refreshing does not reshuffle.

## Not built yet (per the Early Mercy requirements)
Report card module (CA + exam, total, grade, print/PDF); bulk import of questions/students; teacher accounts; edit/delete of questions; branding (logo and colours); a nicer home page.


## Error-prevention checklist (read before exam day)
1. XAMPP must have PHP 8.1+ (Laravel 10). Check at `http://localhost:8080/dashboard`. The student CSV confirmation raises the PHP execution limit to 300 seconds; if the host disallows `set_time_limit`, increase `max_execution_time` in XAMPP's `php.ini` and restart Apache.
2. Set `APP_DEBUG=false` and `APP_ENV=production` in `.env` so errors never show internals to students. If serving the LAN over plain HTTP, also set `SESSION_SECURE_COOKIE=false` so browsers send the login session cookie. This does not encrypt passwords or session traffic; use a trusted, password-protected school network, and set it to `true` when HTTPS is enabled.
3. Change the admin password; reset students' default passwords if you created them manually.
4. Make sure the class dropdown is populated (the seeder adds Primary 1 - SS 3).
5. Create each exam, add AT LEAST as many objective questions as "objective count", and check that the question marks add up to the objective total.
6. Publish the exam only on exam day.
7. Test with 20+ devices on the Wi-Fi with the internet cable removed. Home routers often drop at 20-30 devices: use a router/access point rated for the class size, or several access points.
8. Keep the server PC on a charger/UPS and disable sleep. Run `deploy/backup.bat` after each exam; it prompts for the MySQL root password and saves the dump under `storage/backups`.
9. If a student's phone dies: they log in again and continue; the timer is fixed on the server and their answers were autosaved. If time already ran out, their saved answers are scored automatically.

## Design decisions (MVP vs agreed requirements)
- Framework: keep Laravel (already built; fastest for the 2-week deadline) but run it on XAMPP Apache/MySQL as agreed.
- Scoring happens on the server when the objective section closes, from the autosaved answers, so a lost connection or dead phone never loses marks.
- Timers: the server owns the deadline while connected. Offline, the browser continues from the cached deadline and submits the recorded completion times when connectivity returns.

## CSV imports (work offline - the file is uploaded from the admin's own computer)
- **Students:** Admin > Students > "Import from CSV". Columns: `name`, `class` (e.g. `JSS 1` or `SS 2 A`). Upload > preview (problems are marked red and skipped) > confirm. Login IDs and passwords are generated, then printable login slips appear. Passwords are only shown on that page (they are stored hashed), so print or save the slips at once; later you can only reset a password.
- For a large student import on the school LAN, set `BCRYPT_ROUNDS=10` in `.env` before importing to reduce password-hashing time. This lowers the cost of newly created password hashes; existing hashes keep their original cost. Use the default 12 unless the performance tradeoff is needed, and keep the admin password strong.
- **Objective questions:** Admin > Exams > Questions > "Import questions from CSV". Columns: `question, option_a, option_b, option_c, option_d, correct, mark`. Save from Excel as "CSV UTF-8".
- **Theory questions:** Admin > Exams > Questions > "Import theory questions from CSV", or type them into the question form. CSV columns: `question, mark` (`mark` is optional and defaults to 0). Upload > preview > confirm. Students see the theory questions during the separate theory timer and write their answers on paper; the admin enters the marks afterward.
- This is also the "upload questions while internet is available" step: prepare and import the question files, then work fully offline.

## Managing exams and questions
- **Publish / Unpublish** from the Exams list (a LIVE badge shows what students can see). Publishing is refused if the bank has fewer objective questions than the exam needs.
- **Edit / Delete** exams, objective questions and theory questions.
- **Readiness check** at the top of each question page: question count, objective marks vs total, theory marks vs total.
- **Preserving past results:** an exam with student attempts cannot be hard-deleted; Unpublish it to hide it from students while keeping the attempts and results. Objective questions can still be fully edited or removed. If an attempt already used a question, edits create a new version and removal archives it, preserving the original question and score for that attempt. These changes apply to future attempts; archived questions can be restored.

## Teachers, marks and report cards (works for ALL students, with or without CBT)
Setup order (admin):
1. **Terms:** add a term (e.g. 2026/2027 First Term) and press "Make current".
2. **Classes and students:** students are the same everywhere (self-registration, admin add, or CSV import). A class that never does CBT still gets full report cards.
3. **Subjects per class:** tick the subjects each class offers.
4. **Teachers:** add teachers; make one the *class teacher* of a class (can record ALL subjects of that class and print its report cards) and/or assign individual class+subject pairs.

Teachers (`/teacher/login`) open their mark sheets and enter CA1, CA2, CA3 and Exam. Teachers can change a known password from their dashboard; if it is lost, an admin can reset it from Admin > Teachers. Admins can enter the same scores from Admin > **Enter student marks**. An empty box means "not entered" (different from 0); a mark above its maximum rejects the whole save so nothing is half-saved. Objective CBT answers are scored automatically; the admin enters theory marks, then an admin or teacher can import the combined objective + theory score into the report-card Exam column, scaled to its maximum (70 by default). This replaces the existing Exam-column value for students with completed CBT scores.

Subject teachers may open only the mark sheet for their assigned class-subject pair and cannot open another subject or class report cards. Class teachers can manage their class's student list and login IDs, enter marks for all subjects offered by their class, view every subject result for each student, set attendance/comments/ratings, and print report cards. The dashboard shows the registered student count for each class.

Automatic: total, grade, remark, subject class average, student average, class position (ties share a position), and a list of what each student is still awaiting. All report-card printing stays locked until every student in the selected class has every required CA/test and Exam mark. Registered students get cards whether or not they took CBT.
Class teacher / admin: *Class results and report cards* > choose class and term > print all cards when complete, or an individual completed student's card. Use the browser's Print > Save as PDF. Everything runs offline.
Lock a term (Terms page) after approval so marks can no longer be changed.
Edit marks maximums and grade bands in `config/school.php` (assumed: CA1 20, CA2 20, Exam 60; A 70+, B 60+, C 50+, D 45+, E 40+, F below).
The card layout is a clean default; it will be restyled to the school's own format when you send it.

## Attendance and comments (completes the report card)
- Admin: on the **Terms** page enter "Days opened" for each term.
- Class teacher (or admin): *Class results and report cards* > **Attendance and comments**. Enter days present and the class teacher's comment. The button "Fill empty comments with suggestions" writes a comment from each student's average (edit as you like; wording is in `config/school.php`). The head teacher's comment is typed by the administrator.
- All of it prints on the report card automatically. Locking a term freezes it.


## Report card = the school's own format (v10)
Built from the photo of the Early Mercy College booklet:
- **Marks:** CA 30 (1st CA 15 + 2nd CA 10 + Assignment 5) + Exam 70 = 100. Labels/maxima are in `config/school.php` (`parts`, `exam_max`) - change them there if the three CA columns are different.
- **Grades:** A1 75-100, B2 70-74, B3 65-69, C4 60-64, C5 55-59, C6 50-54, D7 45-49, E8 40-44, F9 0-39.
- **Page 1:** student info, times school opened / present / absent, next term begins/ends, subjects (CA parts, CA total, Exam, Total, Grade, Remark, Class average, subject teacher), affective / psychomotor ratings (5-1), grade key, promotion stamp, class teacher and principal comments with signature lines.
- **Page 2 (optional):** school bills (fee items per class and term, outstanding fees per student, grand total, parent acknowledgment).
- Enter once: Terms (days opened, next term dates), School fees, then per class: Attendance and comments (+ promotion, outstanding fees) and Ratings (use the quick-start button, then adjust exceptions).
- Print: *Class results and report cards* > "Print all report cards" (or "Results pages only"). Use Print > Save as PDF, margins Default, Background graphics ON.
- After copying the files run `php artisan migrate` and `php artisan db:seed` (adds the classes and the subjects from the booklet).

## Junior, senior and primary classes (v11)
- The class name decides the level: **JSS 1-3 = junior**, **SS 1-3 = senior**, **Primary / Nursery = primary** (see `levels` in `config/school.php`). All levels use the same report card design, CA 30 + Exam 70 and the A1-F9 key until you give a level its own rules under `override`. (I have only seen the SS2 booklet - if the junior booklet differs, send a photo and I will set its own marks, grades or layout.)
- `php artisan db:seed` ticks the standard subjects for classes that have none yet (junior and primary lists are in the config; senior subjects differ by department, so tick them on "Subjects offered by each class"). Nothing already ticked is changed.
- **Every student needs a login ID**, even if the class never does CBT, because the ID is the student's record that links them to their class and report card. IDs are created automatically by self-registration, CSV import, or by the **class teacher** (Teacher dashboard > "students and login IDs": register one student, see IDs, make a new password).
- Class teachers/subject teachers pick the class and subject, type the marks, and the card is produced from the same design for every class.
- Self-registration can be closed (so only teachers/admin register students): add `STUDENT_SELF_REGISTRATION=false` to `.env`.

## Junior (JSS) subjects
JSS 1-3 use the same report card; only the subjects differ. Standard list (in `config/school.php`): English Language, Mathematics, Basic Science, Basic Technology, Computer Studies, Social Studies, Civic Education, Security Education, Business Studies, Agricultural Science, Home Economics, Physical & Health Education, Cultural & Creative Art, CRS/IRS, Yoruba Language, French Language.
On *Subjects offered by each class* every class has a button "Use the standard subjects for ..." that applies its level's list in one tap (missing subjects are created automatically). Remove or add any subject afterwards with the tick boxes.
