# 🏋️ IronForge Gym Management System — v2

PHP 8 + MySQL + vanilla JS + Chart.js. A college mini-project that goes well beyond basic CRUD.

## 🚀 Quick start
1. Copy this folder to `htdocs/gym_project/` (XAMPP/WAMP) or `/var/www/html/gym_project/`.
2. Import **`gym_db.sql`** (phpMyAdmin → Import, or `mysql -u root -p < gym_db.sql`).
   ⚠️ It *drops and recreates* `gym_db` and seeds 30 days of demo data (relative to today, so charts are never empty).
3. Edit DB credentials in `db.php` if needed. Change `QR_SALT` in `db.php` before real use.
4. Open `http://localhost/gym_project/`

| Role | Username | Password | Can do |
|---|---|---|---|
| Admin | `admin` | `admin123` | everything |
| Receptionist | `reception` | `reception123` | members, attendance, payments, renewals |
| Trainer | `trainer` | `trainer123` | view members, attendance, workout plans, progress |
| Member (portal) | member's mobile no. e.g. `9123456780` | same as mobile (changeable) | own profile at `member_login.php` |

Seed passwords are plain text in the SQL and are **converted to `password_hash()` on first login**.

## ✨ New in v2
| # | Feature | Where |
|---|---|---|
| 1 | **Churn predictor** – risk score (0-100) from last visit, 30-day attendance and expiry; one-click WhatsApp | `churn.php` |
| 2 | **QR kiosk** – scan member QR (signed, tamper-proof) → check-in, scan again → check-out; manual ID fallback | `checkin.php` |
| 3 | **Gamification** – points, streak bonuses, levels (Rookie→Legend), badges, leaderboard | `leaderboard.php`, profile, portal |
| 4 | **Peak-hour heatmap + live crowd meter** (day × hour, "in gym now") | `heatmap.php` |
| 5 | **Body progress tracker** – BMI, weight chart vs goal | `progress.php`, portal |
| 6 | **One-click renewal + membership freeze** (transactional, auto receipt) | `renew.php` |
| 7 | **Auto workout & diet plans** by goal × level + trainer notes (9 templates) | `workouts.php` |
| 8 | **Member self-service portal** – plan, days left, QR pass, badges, attendance grid, payments, plan, progress, change password | `member_login.php`, `portal.php` |
| 9 | **Equipment & maintenance manager** with overdue alerts | `equipment.php` |
| 10 | **Finance** – income, trainer payouts, expenses, net profit, pending dues, CSV export, print-to-PDF | `finance.php` |
| 11 | **Role-based access + activity log** (who did/deleted what) | `users.php`, `activity.php` |
| 12 | **Notification bell** – expiring, overdue equipment, churn-risk members | `notifications.php` |
| 13 | Printable **receipts** + WhatsApp share | `receipt.php` |

## 🔒 Security fixes in v2
- Every page now requires login (central guard in `db.php`); role checks via `require_role()`.
- Passwords hashed with `password_hash()` / `password_verify()`; session ID regenerated on login.
- Delete is **POST + CSRF token** (was a GET link). CSRF on all new forms.
- `edit_member.php`: removed duplicate `bind_param`, handles missing plan.
- DB connection errors now show the friendly message on PHP 8.1+.

## 🧱 Structure
```
index.php  member_login.php  portal.php  logout.php  dashboard.php
view_members / add_member / edit_member / delete_member / member_detail .php
attendance / attendance_log / checkin .php      payments / add_payment / receipt / renew / finance .php
churn / leaderboard / heatmap / progress / workouts / equipment / reports .php
plans / trainers / users / activity / notifications .php
db.php (connection, auth guard, helpers)   gym_db.sql   css/style.css
includes/ header, footer, notify, expiring_alert, progress_widget
```

## ⚠️ Known limitations (good "future scope" talking points)
- QR camera scanning needs **HTTPS or localhost**; otherwise use manual ID entry.
- `plans.php` / `trainers.php` still delete via GET links (admin-only); convert to POST + CSRF like members.
- Filter queries in `view_members`, `payments`, `attendance_log` use escaped strings, not prepared statements.
- Crowd capacity (25) is a constant in `heatmap.php`. PDF export = browser "Print → Save as PDF".
- Not included: online payments (Razorpay), SMS/email cron alerts, multi-branch.

## 🧮 How the scores work
- **Points**: 10 per present day + streak bonuses (3d +15, 7d +50, 14d +100, 30d +300). Levels: Warrior ≥100, Beast ≥300, Legend ≥700.
- **Churn risk** = min(45, 3×days since last visit) + 30×(1 − visits30/12) + expiry (≤7d: 25, ≤14d: 12).
- **Net profit** = gym income − expenses (trainer fees are pass-through to trainers).
- **Pending dues** = plan fee × duration − gym payments since the start date.
