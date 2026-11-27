-- IRONFORGE GYM MANAGEMENT SYSTEM v2 — Schema + demo data
-- Run: mysql -u root -p < gym_db.sql   (or import in phpMyAdmin)
-- NOTE: drops and recreates gym_db so the demo data is fresh.
DROP DATABASE IF EXISTS gym_db;
CREATE DATABASE gym_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gym_db;

CREATE TABLE ADMIN (
  AID INT AUTO_INCREMENT PRIMARY KEY,
  USERNAME VARCHAR(50) NOT NULL UNIQUE,
  PASSWORD VARCHAR(255) NOT NULL,
  ROLE ENUM('admin','receptionist','trainer') NOT NULL DEFAULT 'admin',
  CREATED_AT TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Plain-text seeds are upgraded to password_hash() automatically on first login.
INSERT INTO ADMIN (USERNAME, PASSWORD, ROLE) VALUES
('admin','admin123','admin'),('reception','reception123','receptionist'),('trainer','trainer123','trainer');

CREATE TABLE TRAINER (
  TID INT AUTO_INCREMENT PRIMARY KEY, NAME VARCHAR(100) NOT NULL,
  SPECIALIZATION VARCHAR(100), TPHONE VARCHAR(15), CREATED_AT TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO TRAINER (NAME, SPECIALIZATION, TPHONE) VALUES
('Arjun Singh','Strength & Conditioning','9876543210'),
('Priya Sharma','Yoga & Flexibility','9876543211'),
('Rohit Verma','Cardio & Weight Loss','9876543212');

CREATE TABLE PLANS (
  PLID INT AUTO_INCREMENT PRIMARY KEY, PLAN_NAME VARCHAR(100) NOT NULL,
  FEES_INR_MONTH DECIMAL(10,2) NOT NULL, DURATION_MONTH INT NOT NULL, CREATED_AT TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO PLANS (PLAN_NAME, FEES_INR_MONTH, DURATION_MONTH) VALUES
('Basic Monthly',999,1),('Standard Quarter',2499,3),('Premium Half Year',4499,6),('Elite Annual',7999,12);

CREATE TABLE MEMBERS (
  MID INT AUTO_INCREMENT PRIMARY KEY, NAME VARCHAR(100) NOT NULL,
  GENDER ENUM('M','F','Other') NOT NULL, AGE TINYINT UNSIGNED NOT NULL, MPHONE VARCHAR(15) NOT NULL,
  TID INT NULL, PLID INT NOT NULL, START_DATE DATE NOT NULL, END_DATE DATE NOT NULL,
  PASSWORD VARCHAR(255) NULL,                       -- member portal password (NULL = phone number)
  GOAL ENUM('weight_loss','muscle_gain','flexibility') NULL,
  LEVEL ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  TRAINER_NOTES TEXT NULL,
  FROZEN_DAYS INT NOT NULL DEFAULT 0,
  CREATED_AT TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (TID) REFERENCES TRAINER(TID) ON DELETE SET NULL,
  FOREIGN KEY (PLID) REFERENCES PLANS(PLID) ON DELETE RESTRICT
);
INSERT INTO MEMBERS (NAME,GENDER,AGE,MPHONE,TID,PLID,START_DATE,END_DATE,GOAL,LEVEL) VALUES
('Rahul Kumar','M',25,'9123456780',1,2,DATE_SUB(CURDATE(),INTERVAL 20 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 20 DAY),INTERVAL 3 MONTH),'muscle_gain','intermediate'),
('Anjali Mehta','F',28,'9123456781',2,3,DATE_SUB(CURDATE(),INTERVAL 60 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 60 DAY),INTERVAL 6 MONTH),'flexibility','beginner'),
('Vikram Nair','M',32,'9123456782',1,1,DATE_SUB(CURDATE(),INTERVAL 26 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 26 DAY),INTERVAL 1 MONTH),'weight_loss','beginner'),
('Sneha Reddy','F',22,'9123456783',3,4,DATE_SUB(CURDATE(),INTERVAL 100 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 100 DAY),INTERVAL 12 MONTH),'weight_loss','advanced'),
('Aryan Gupta','M',19,'9123456784',NULL,1,DATE_SUB(CURDATE(),INTERVAL 40 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 40 DAY),INTERVAL 1 MONTH),NULL,'beginner'),
('Neha Joshi','F',26,'9123456785',3,2,DATE_SUB(CURDATE(),INTERVAL 30 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 30 DAY),INTERVAL 3 MONTH),'weight_loss','beginner'),
('Karan Malhotra','M',30,'9123456786',1,1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 5 DAY),INTERVAL 1 MONTH),'muscle_gain','advanced'),
('Divya Iyer','F',24,'9123456787',2,3,DATE_SUB(CURDATE(),INTERVAL 15 DAY),DATE_ADD(DATE_SUB(CURDATE(),INTERVAL 15 DAY),INTERVAL 6 MONTH),'flexibility','intermediate');

CREATE TABLE ATTENDANCE (
  AID INT AUTO_INCREMENT PRIMARY KEY, MID INT NOT NULL, ATTENDANCE_DATE DATE NOT NULL,
  MARK ENUM('P','A') NOT NULL DEFAULT 'P',
  CHECKIN_TIME TIME NULL, CHECKOUT_TIME TIME NULL,
  FOREIGN KEY (MID) REFERENCES MEMBERS(MID) ON DELETE CASCADE,
  UNIQUE KEY uniq_attend (MID, ATTENDANCE_DATE)
);
-- 30 days of realistic demo attendance (morning + evening peaks)
INSERT IGNORE INTO ATTENDANCE (MID,ATTENDANCE_DATE,MARK,CHECKIN_TIME,CHECKOUT_TIME)
SELECT x.MID,x.d,x.mk,IF(x.mk='P',IF(x.d=CURDATE(),GREATEST('00:00:00',SUBTIME(CURTIME(),SEC_TO_TIME(600+FLOOR(RAND()*3000)))),x.ci),NULL),IF(x.mk='P' AND x.d<CURDATE(),ADDTIME(x.ci,'01:10:00'),NULL)
FROM (SELECT M.MID, DATE_SUB(CURDATE(),INTERVAL (a.n+10*b.n) DAY) AS d,
        IF(RAND()<IF(M.MID=5,0.1,IF(M.MID IN (3,6),0.35,0.85)),'P','A') AS mk,
        MAKETIME(ELT(1+FLOOR(RAND()*6),6,7,8,18,19,20),FLOOR(RAND()*60),0) AS ci
      FROM MEMBERS M
      JOIN (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) a
      JOIN (SELECT 0 n UNION SELECT 1 UNION SELECT 2) b
      WHERE DATE_SUB(CURDATE(),INTERVAL (a.n+10*b.n) DAY) BETWEEN M.START_DATE AND M.END_DATE
      LIMIT 100000) x;

CREATE TABLE PAYMENT (
  PID INT AUTO_INCREMENT PRIMARY KEY, MID INT NOT NULL, GYM_PAYMENT DECIMAL(10,2) NOT NULL,
  TRAINER_PAYMENT DECIMAL(10,2) DEFAULT 0, TID INT NULL, PAYMENT_DATE DATE NOT NULL,
  FOREIGN KEY (MID) REFERENCES MEMBERS(MID) ON DELETE CASCADE,
  FOREIGN KEY (TID) REFERENCES TRAINER(TID) ON DELETE SET NULL
);
INSERT INTO PAYMENT (MID,GYM_PAYMENT,TRAINER_PAYMENT,TID,PAYMENT_DATE) VALUES
(1,7497,1500,1,DATE_SUB(CURDATE(),INTERVAL 20 DAY)),(2,26994,1500,2,DATE_SUB(CURDATE(),INTERVAL 60 DAY)),
(3,999,0,NULL,DATE_SUB(CURDATE(),INTERVAL 26 DAY)),(4,95988,2000,3,DATE_SUB(CURDATE(),INTERVAL 100 DAY)),
(5,999,0,NULL,DATE_SUB(CURDATE(),INTERVAL 40 DAY)),(6,5000,1000,3,DATE_SUB(CURDATE(),INTERVAL 30 DAY)),
(7,999,500,1,DATE_SUB(CURDATE(),INTERVAL 5 DAY)),(8,10000,1200,2,DATE_SUB(CURDATE(),INTERVAL 2 DAY));

CREATE TABLE MEASUREMENTS (
  MEID INT AUTO_INCREMENT PRIMARY KEY, MID INT NOT NULL, WEIGHT_KG DECIMAL(5,1) NOT NULL,
  HEIGHT_CM DECIMAL(5,1) NOT NULL, BODY_FAT DECIMAL(4,1) NULL, GOAL_WEIGHT DECIMAL(5,1) NULL,
  MEASURED_ON DATE NOT NULL, FOREIGN KEY (MID) REFERENCES MEMBERS(MID) ON DELETE CASCADE
);
INSERT INTO MEASUREMENTS (MID,WEIGHT_KG,HEIGHT_CM,BODY_FAT,GOAL_WEIGHT,MEASURED_ON) VALUES
(3,92.0,175,28.5,80,DATE_SUB(CURDATE(),INTERVAL 26 DAY)),(3,90.5,175,27.6,80,DATE_SUB(CURDATE(),INTERVAL 18 DAY)),
(3,89.2,175,26.9,80,DATE_SUB(CURDATE(),INTERVAL 10 DAY)),(3,87.8,175,26.1,80,DATE_SUB(CURDATE(),INTERVAL 2 DAY)),
(1,70.0,178,18.0,76,DATE_SUB(CURDATE(),INTERVAL 20 DAY)),(1,71.2,178,17.6,76,DATE_SUB(CURDATE(),INTERVAL 8 DAY));

CREATE TABLE WORKOUT_TEMPLATES (
  WID INT AUTO_INCREMENT PRIMARY KEY,
  GOAL ENUM('weight_loss','muscle_gain','flexibility') NOT NULL,
  LEVEL ENUM('beginner','intermediate','advanced') NOT NULL,
  TITLE VARCHAR(100) NOT NULL, PLAN_TEXT TEXT NOT NULL, DIET_TEXT TEXT NOT NULL
);
INSERT INTO WORKOUT_TEMPLATES (GOAL,LEVEL,TITLE,PLAN_TEXT,DIET_TEXT) VALUES
('weight_loss','beginner','Fat Burn Starter','Mon: 30 min brisk walk/treadmill + core basics\nTue: Full-body machines 3x12\nWed: Rest / light stretching\nThu: 30 min cycling + planks\nFri: Full-body machines 3x12\nSat: 45 min walk or swim\nSun: Rest','~1600 kcal. High protein (dal, eggs, paneer), 2 fruits, no sugary drinks, 3 L water.'),
('weight_loss','intermediate','HIIT Lean Cut','Mon: HIIT 20 min + upper body\nTue: Lower body circuit\nWed: 40 min steady cardio\nThu: HIIT + core\nFri: Full-body circuit\nSat: 60 min outdoor cardio\nSun: Rest','~1800 kcal. 1.8 g protein/kg, complex carbs around workouts, avoid fried food.'),
('weight_loss','advanced','Shred Protocol','Mon: Push + 15 min HIIT\nTue: Pull + 15 min HIIT\nWed: Legs + sled/bike intervals\nThu: Conditioning circuits\nFri: Upper hypertrophy\nSat: Long cardio 60 min\nSun: Mobility','~2000 kcal with carb cycling, 2 g protein/kg, track weekly weight.'),
('muscle_gain','beginner','Muscle Foundations','Mon: Chest + triceps (machines)\nTue: Back + biceps\nWed: Rest\nThu: Legs (leg press, curls)\nFri: Shoulders + abs\nSat: Light cardio\nSun: Rest','Calorie surplus ~+300. Milk, eggs, chicken/soya, rice/roti, banana + peanut butter.'),
('muscle_gain','intermediate','Push-Pull-Legs','Mon: Push (bench, OHP, dips)\nTue: Pull (rows, pull-ups)\nWed: Legs (squat, RDL)\nThu: Push\nFri: Pull\nSat: Legs\nSun: Rest','~+400 kcal surplus, 2 g protein/kg, creatine optional, sleep 7-8 h.'),
('muscle_gain','advanced','Power Hypertrophy','Mon: Heavy squat + accessories\nTue: Heavy bench + back volume\nWed: Rest / mobility\nThu: Deadlift + hamstrings\nFri: OHP + arms\nSat: Weak-point day\nSun: Rest','~+500 kcal, 2.2 g protein/kg, periodised deload every 6th week.'),
('flexibility','beginner','Gentle Flow','Mon: 30 min beginner yoga\nTue: Mobility + foam rolling\nWed: Rest\nThu: Yoga + breathing\nFri: Stretch routine\nSat: Light walk\nSun: Rest','Balanced diet, plenty of water, magnesium-rich foods (nuts, greens).'),
('flexibility','intermediate','Vinyasa & Mobility','Mon: Vinyasa 45 min\nTue: Hip + shoulder mobility\nWed: Core + balance\nThu: Vinyasa 45 min\nFri: Active stretching\nSat: Pilates\nSun: Rest','Anti-inflammatory foods: turmeric milk, berries, omega-3.'),
('flexibility','advanced','Advanced Yoga & Mastery','Mon: Power yoga\nTue: Deep splits/backbend work\nWed: Arm balances\nThu: Power yoga\nFri: Mobility + PNF stretching\nSat: Handstand practice\nSun: Restorative','Light meals before practice, protein within 1 h after.');

CREATE TABLE EQUIPMENT (
  EQID INT AUTO_INCREMENT PRIMARY KEY, NAME VARCHAR(100) NOT NULL, CATEGORY VARCHAR(50),
  PURCHASE_DATE DATE NULL, CONDITION_STATUS ENUM('good','fair','poor','out_of_service') NOT NULL DEFAULT 'good',
  LAST_SERVICE DATE NULL, NEXT_SERVICE DATE NULL
);
INSERT INTO EQUIPMENT (NAME,CATEGORY,PURCHASE_DATE,CONDITION_STATUS,LAST_SERVICE,NEXT_SERVICE) VALUES
('Treadmill #1','Cardio','2023-03-10','good',DATE_SUB(CURDATE(),INTERVAL 60 DAY),DATE_ADD(CURDATE(),INTERVAL 30 DAY)),
('Treadmill #2','Cardio','2022-06-01','fair',DATE_SUB(CURDATE(),INTERVAL 120 DAY),DATE_SUB(CURDATE(),INTERVAL 5 DAY)),
('Olympic Bench Press','Strength','2023-08-20','good',DATE_SUB(CURDATE(),INTERVAL 30 DAY),DATE_ADD(CURDATE(),INTERVAL 60 DAY)),
('Cable Crossover','Strength','2021-11-05','poor',DATE_SUB(CURDATE(),INTERVAL 200 DAY),DATE_SUB(CURDATE(),INTERVAL 20 DAY)),
('Spin Bike #3','Cardio','2024-01-15','good',DATE_SUB(CURDATE(),INTERVAL 15 DAY),DATE_ADD(CURDATE(),INTERVAL 75 DAY));

CREATE TABLE EXPENSES (
  EXID INT AUTO_INCREMENT PRIMARY KEY, CATEGORY VARCHAR(50) NOT NULL, AMOUNT DECIMAL(10,2) NOT NULL,
  EXP_DATE DATE NOT NULL, NOTE VARCHAR(200)
);
INSERT INTO EXPENSES (CATEGORY,AMOUNT,EXP_DATE,NOTE) VALUES
('Rent',25000,DATE_SUB(CURDATE(),INTERVAL 3 DAY),'Monthly rent'),
('Electricity',8200,DATE_SUB(CURDATE(),INTERVAL 6 DAY),'Power bill'),
('Maintenance',3500,DATE_SUB(CURDATE(),INTERVAL 10 DAY),'Treadmill belt');

CREATE TABLE ACTIVITY_LOG (
  LID INT AUTO_INCREMENT PRIMARY KEY, USERNAME VARCHAR(50), ACTION VARCHAR(60) NOT NULL,
  DETAIL VARCHAR(255), CREATED_AT TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
