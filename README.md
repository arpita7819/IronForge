# 🏋️ IronForge – Gym Management System

**IronForge** is a web-based Gym Management System designed to simplify and automate daily gym operations. It provides a centralized platform for managing gym members, trainers, attendance, membership plans, payments, workout schedules, equipment maintenance, and financial records.

The system also includes advanced features such as QR-based check-in/check-out, member engagement tracking, churn prediction, progress monitoring, and a personalized member portal.

## 🚀 Project Overview

Managing a gym manually can be time-consuming and difficult, especially when handling multiple members, payments, attendance records, and workout schedules.

IronForge solves these challenges by providing an integrated management platform that improves operational efficiency, reduces manual work, and helps gym administrators make better decisions.

## ✨ Key Features

### 1. Member Management

- Add, update, view, and delete member records.
- Maintain member profiles and membership details.
- Track membership status and expiry dates.

### 2. Attendance Management

- Record daily member attendance.
- QR-based check-in and check-out system.
- Manual member ID entry as an alternative.
- Maintain attendance history and logs.

### 3. Membership & Payment Management

- Manage different membership plans.
- Record gym and trainer payments.
- Track payment history and pending dues.
- Membership renewal and freeze functionality.
- Generate printable payment receipts.

### 4. Workout & Diet Management

- Automatically assign workout and diet plans.
- Supports weight loss, muscle gain, and flexibility goals.
- Different fitness levels: Beginner, Intermediate, and Advanced.
- Trainers can add personalized notes.

### 5. Trainer Management

- Add, edit, and manage trainer information.
- Maintain trainer specializations and contact details.
- Track members assigned to trainers.

### 6. Fitness Progress Tracking

- Monitor member body measurements and weight.
- Calculate and track BMI.
- Visualize weight progress through charts.
- Compare current progress with fitness goals.

### 7. Advanced Features

- **Churn Prediction:** Identifies members who may stop attending the gym using attendance and membership information.
- **QR Kiosk:** Enables QR-based member check-in and check-out.
- **Gamification:** Includes points, streak bonuses, levels, badges, and a leaderboard.
- **Peak Hour Heatmap:** Displays gym attendance patterns and current crowd information.
- **Equipment Management:** Tracks equipment condition and maintenance schedules.
- **Finance Dashboard:** Monitors gym income, trainer payouts, expenses, and net profit.
- **Notification System:** Displays alerts for membership expiry, overdue equipment servicing, and churn-risk members.
- **Member Portal:** Allows members to view their fitness plans, attendance, payments, progress, QR pass, and achievements.

## 🛠️ Technologies Used

| Technology | Purpose                       |
| ---------- | ----------------------------- |
| PHP 8      | Backend development           |
| MySQL      | Database management           |
| HTML5      | Web page structure            |
| CSS3       | Styling and responsive layout |
| JavaScript | Client-side functionality     |
| Chart.js   | Data visualization            |
| XAMPP      | Local development server      |

## 📂 Project Structure

```text
IronForge/
│
├── index.php
├── login.php
├── dashboard.php
├── member_login.php
├── portal.php
│
├── add_member.php
├── edit_member.php
├── view_members.php
├── member_detail.php
├── delete_member.php
│
├── attendance.php
├── attendance_log.php
├── checkin.php
│
├── plans.php
├── workouts.php
├── trainers.php
├── progress.php
│
├── payments.php
├── add_payment.php
├── renew.php
├── receipt.php
├── finance.php
│
├── churn.php
├── leaderboard.php
├── heatmap.php
├── equipment.php
├── reports.php
├── notifications.php
├── activity.php
├── users.php
│
├── db.php
├── gym_db.sql
│
├── css/
│   └── style.css
│
└── includes/
    ├── header.php
    ├── footer.php
    ├── notify.php
    ├── expiring_alert.php
    └── progress_widget.php
```

## ⚙️ Installation & Setup

Follow these steps to run IronForge locally.

**Step 1: Install XAMPP**

Download and install XAMPP. Start Apache and MySQL.

**Step 2: Clone the Repository**

```bash
git clone https://github.com/YOUR-USERNAME/IronForge.git
```

**Step 3: Move the Project**

Copy the project folder into:

```text
C:\xampp\htdocs\gym_project
```

**Step 4: Create the Database**

1. Open `http://localhost/phpmyadmin/`.
2. Select the Import option.
3. Import the `gym_db.sql` file.
4. The database `gym_db` will be created automatically.

**Step 5: Configure Database Connection**

Open `db.php` and update the database credentials if required.

**Step 6: Run the Project**

Open your browser and visit:

```text
http://localhost/gym_project/
```

## 🔐 Demo Login Credentials

The project includes sample accounts for testing.

| Role         | Username  | Password     |
| ------------ | --------- | ------------ |
| Admin        | admin     | admin123     |
| Receptionist | reception | reception123 |
| Trainer      | trainer   | trainer123   |

**Member Login:** Members can log in using their registered mobile number. The default demo password is the same mobile number.

*Note: These are demonstration credentials. Change them before deploying the project publicly.*

## 🔒 Security Features

- Role-based authentication and authorization.
- Password hashing and verification.
- Session management and session ID regeneration.
- CSRF protection for supported forms.
- Restricted access to authorized pages.
- Activity logging for important administrative operations.

## 🎯 Project Objectives

- Digitize gym management operations.
- Reduce manual paperwork and administrative effort.
- Improve attendance and payment tracking.
- Provide personalized workout and diet recommendations.
- Monitor member fitness progress.
- Improve member engagement through gamification.
- Support better decision-making using reports and analytics.

## 🔮 Future Enhancements

- Online payment gateway integration.
- Automated SMS and email notifications.
- Mobile application for members.
- AI-powered personalized workout recommendations.
- Advanced predictive analytics.
- Multi-branch gym management.
- Cloud deployment and backup support.

## 📌 Conclusion

IronForge provides an integrated solution for modern gym management by combining member administration, attendance tracking, financial management, fitness monitoring, and intelligent features into one platform.

The project demonstrates how web technologies and database management can be used to develop a practical, scalable, and user-friendly gym management solution.

---

⭐ **If you find this project useful, consider giving the repository a star!**
