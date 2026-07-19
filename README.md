# Student LMS

This repository contains a lightweight Learning Management System (LMS) built with PHP and MySQL, intended as a teaching/demo platform and a starting point for thesis work or small deployments.

**Quick overview**
- Backend: PHP (procedural), MySQL (mysqli)
- Frontend: HTML + Bootstrap 5, Font Awesome, Google Fonts
- Typical stack: XAMPP / LAMP (Apache + PHP + MySQL)

**Main features**
- Role-based access: `admin`, `instructor`, `student`
- Course management (create/edit/publish)
- Course content upload and ordering
- Enrollment workflow (enroll / drop / waitlist)
- Assignments, file submissions, grading and notifications
- Attendance tracking and timetable
- Simple session management and audit logging

**Repository layout (key files & folders)**
- `index.php` — landing page
- `create_admin.php`, `create_sample_data.php` — helper scripts for setup
- `setup_database.php`, `test_database.php` — DB setup & tests
- `auth/` — `login.php`, `register.php`, `logout.php`, `forgot_password.php`
- `admin/`, `instructor/`, `student/` — role-specific pages and dashboards
- `config/` — `database.php`, `constants.php`, `setup.php`
- `includes/` — shared `header.php`, `footer.php`, navigation parts
- `assets/` — `css/`, `js/`, `images/`

**Quick start (development, Windows / XAMPP)**
1. Install XAMPP and start Apache + MySQL.
2. Place project in `C:\xampp\htdocs\student_lms` (already present).
3. Create the database and tables:
   - Run `setup_database.php` from browser (http://localhost/student_lms/setup_database.php) or import the provided DDL via phpMyAdmin.
4. Create initial admin if needed:
   - Visit `create_admin.php` from browser. For production, update password logic to use `password_hash()`.
5. (Optional) Insert sample data:
   - Run `create_sample_data.php` to populate demo users and courses.
6. Visit `http://localhost/student_lms/` and login using created credentials (admin/instructor/student as seeded).

**Configuration**
- Database connection is defined in `config/database.php`. Typical constants are loaded from `config/constants.php`.
- `SITE_URL` or base path may be defined in `config/constants.php`; adjust if deploying to a subfolder or different host.

**Database & schema notes (summary for thesis)**
- Central entity: `users` with `role` field (admin|instructor|student).
- Course lifecycle: `courses` → `course_content`, `assignments`.
- Student activity: `enrollments`, `submissions`, `grades`, `attendance`.
- Files tracked in `files` table; actual files may be stored on filesystem or remote storage.
- Security: use `password_hash()` for passwords; the codebase currently contains a compatibility layer to accept legacy plaintext in login — migrate to hashes in production.

(See `explanation.md` for a longer, thesis-ready system description and the generated ERD/DFD diagrams.)

**Developer notes**
- Prepared statements: queries use `mysqli` prepared statements in most pages; add central DB helper functions if refactoring.
- Session & role checks: `checkRole()` helper in `config/constants.php` enforces role-based access.
- Recommended changes before production:
  - Migrate all account creation and sample data to `password_hash()`.
  - Add CSRF protection on all forms.
  - Harden session cookies (`HttpOnly`, `Secure`) and regenerate session on privilege change.
  - Centralize error handling and remove `die()` usage in production pages.

**Testing & maintenance**
- Test DB connection: `test_database.php`.
- To re-create schema: run `setup_database.php` (resets tables per that script's behavior).
- To seed demo data: run `create_sample_data.php` (update password handling if you prefer hashed values).

**Common tasks**
- Add a course: `instructor/add_course.php`
- Grade assignments: `instructor/gradebook.php`
- View student courses: `student/my_courses.php`
- Manage users/courses: `admin/manage_users.php`, `admin/manage_courses.php`

**Security & privacy**
- Never ship plaintext passwords. Run a one-time migration to hash existing plaintext sample passwords.
- Use HTTPS in production and set cookies with `Secure` and `SameSite` attributes.
- Consider adding role-based rate limiting and brute-force protections on `auth/login.php`.

**Next steps / recommended improvements**
- Migrate authentication to use `password_hash()` and remove plaintext compatibility fallback.
- Add CSRF tokens (server-generated) to all forms.
- Implement file validation (size/type) and virus scanning for uploads.
- Add tests (PHPUnit) for critical functions (auth, DB layer).
- Consider moving large files to object storage (S3) and serving via CDN.

**Contact / authorship**
- This codebase was prepared as a demo LMS. If you want help hardening, refactoring into MVC, or packaging as a deployable app, I can implement the next steps.

---
Last updated: 2025-12-07
