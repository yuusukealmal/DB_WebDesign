-- =========================================================
--  運動紀錄系統 — 資料庫結構（5 張表）
--  使用方式：phpMyAdmin → 匯入 → 選擇本檔案
--  ⚠ 重新匯入會清空舊資料，請先備份！
-- =========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `fitness_tracker`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `fitness_tracker`;

DROP TABLE IF EXISTS `body_metrics`;
DROP TABLE IF EXISTS `water_logs`;
DROP TABLE IF EXISTS `sleep_logs`;
DROP TABLE IF EXISTS `achievements`;
DROP TABLE IF EXISTS `reminders`;
DROP TABLE IF EXISTS `login_logs`;
DROP TABLE IF EXISTS `goals`;
DROP TABLE IF EXISTS `workouts`;
DROP TABLE IF EXISTS `exercises`;
DROP TABLE IF EXISTS `users`;

-- 1. 使用者
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(60)  NOT NULL,
    `email`         VARCHAR(190) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. 運動項目
CREATE TABLE `exercises` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`             VARCHAR(80)  NOT NULL,
    `category`         VARCHAR(30)  NOT NULL DEFAULT '其他',
    `calories_per_min` TINYINT UNSIGNED NULL DEFAULT NULL,
    `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exercises_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. 運動紀錄
CREATE TABLE `workouts` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `exercise_id`  INT UNSIGNED NULL DEFAULT NULL,
    `workout_date` DATE         NOT NULL,
    `exercise`     VARCHAR(80)  NOT NULL,
    `duration_min` SMALLINT UNSIGNED NOT NULL,
    `calories`     SMALLINT UNSIGNED NULL DEFAULT NULL,
    `notes`        VARCHAR(500) NULL DEFAULT NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_workouts_user_date` (`user_id`, `workout_date`),
    KEY `idx_workouts_exercise` (`exercise_id`),
    CONSTRAINT `fk_workouts_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_workouts_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. 目標
CREATE TABLE `goals` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `title`        VARCHAR(80)  NOT NULL,
    `metric`       VARCHAR(20)  NOT NULL DEFAULT 'count',
    `target_value` INT UNSIGNED NOT NULL,
    `start_date`   DATE         NOT NULL,
    `end_date`     DATE         NOT NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_goals_user` (`user_id`, `start_date`),
    CONSTRAINT `fk_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. 身體數據
CREATE TABLE `body_metrics` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `record_date`  DATE         NOT NULL,
    `weight_kg`    DECIMAL(5,2) NULL DEFAULT NULL,
    `body_fat_pct` DECIMAL(4,2) NULL DEFAULT NULL,
    `notes`        VARCHAR(200) NULL DEFAULT NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_body_metrics_user_date` (`user_id`, `record_date`),
    CONSTRAINT `fk_body_metrics_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. 喝水紀錄
CREATE TABLE `water_logs` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `log_date`   DATE         NOT NULL,
    `amount_ml`  SMALLINT UNSIGNED NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_water_logs_user_date` (`user_id`, `log_date`),
    CONSTRAINT `fk_water_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. 睡眠紀錄
CREATE TABLE `sleep_logs` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `log_date`   DATE         NOT NULL,
    `hours`      DECIMAL(4,1) NOT NULL,
    `notes`      VARCHAR(100) NULL DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sleep_logs_user_date` (`user_id`, `log_date`),
    CONSTRAINT `fk_sleep_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. 成就
CREATE TABLE `achievements` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`   INT UNSIGNED NOT NULL,
    `code`      VARCHAR(40)  NOT NULL,
    `earned_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_achievements_user_code` (`user_id`, `code`),
    KEY `idx_achievements_user` (`user_id`),
    CONSTRAINT `fk_achievements_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. 運動提醒
CREATE TABLE `reminders` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `title`       VARCHAR(60)  NOT NULL,
    `remind_time` CHAR(5)      NOT NULL,
    `weekdays`    VARCHAR(20)  NOT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reminders_user` (`user_id`),
    CONSTRAINT `fk_reminders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. 登入紀錄
CREATE TABLE `login_logs` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `ip`           VARCHAR(45)  NULL DEFAULT NULL,
    `user_agent`   VARCHAR(255) NULL DEFAULT NULL,
    `logged_in_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_login_logs_user_time` (`user_id`, `logged_in_at`),
    CONSTRAINT `fk_login_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- 預設運動項目
-- ---------------------------------------------------------
INSERT INTO `exercises` (`name`, `category`, `calories_per_min`) VALUES
('跑步',       '有氧',   10),
('健走',       '有氧',    5),
('騎腳踏車',   '有氧',    8),
('游泳',       '有氧',    9),
('重量訓練',   '肌力',    6),
('瑜珈',       '柔軟度',  3),
('伸展',       '柔軟度',  2);

-- ---------------------------------------------------------
-- 示範帳號：demo@example.com / demo1234
-- ---------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password_hash`) VALUES
('示範使用者', 'demo@example.com', '$2y$10$48w..w9rW/L/1JI17Bstw.OPmq2KnhMZR/kUOsrULUN/20KEJ.hH6');

SET @demo = LAST_INSERT_ID();

INSERT INTO `workouts` (`user_id`, `exercise_id`, `workout_date`, `exercise`, `duration_min`, `calories`, `notes`) VALUES
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '跑步'),     CURDATE(),                           '跑步',     30, 300, '輕鬆跑 5 公里'),
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '重量訓練'), CURDATE(),                           '重量訓練', 40, 250, '深蹲 4 組 x 10 下'),
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '騎腳踏車'), DATE_SUB(CURDATE(), INTERVAL 1 DAY), '騎腳踏車', 50, 380, '河濱公園騎乘'),
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '游泳'),     DATE_SUB(CURDATE(), INTERVAL 2 DAY), '游泳',     45, 400, '自由式 1000 公尺'),
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '重量訓練'), DATE_SUB(CURDATE(), INTERVAL 4 DAY), '重量訓練', 60, 350, '胸與肩膀'),
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '瑜珈'),     DATE_SUB(CURDATE(), INTERVAL 6 DAY), '瑜珈',     40, 120, '伸展放鬆'),
(@demo, (SELECT `id` FROM `exercises` WHERE `name` = '跑步'),     DATE_SUB(CURDATE(), INTERVAL 9 DAY), '跑步',     25, 250, NULL);

INSERT INTO `goals` (`user_id`, `title`, `metric`, `target_value`, `start_date`, `end_date`) VALUES
(@demo, '本月運動 12 次',   'count',   12,  DATE_FORMAT(CURDATE(), '%Y-%m-01'), LAST_DAY(CURDATE())),
(@demo, '本月運動 600 分鐘', 'minutes', 600, DATE_FORMAT(CURDATE(), '%Y-%m-01'), LAST_DAY(CURDATE()));

INSERT INTO `body_metrics` (`user_id`, `record_date`, `weight_kg`, `body_fat_pct`, `notes`) VALUES
(@demo, CURDATE(),                          65.50, 18.50, '早晨測量'),
(@demo, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 66.20, 19.00, NULL);

INSERT INTO `water_logs` (`user_id`, `log_date`, `amount_ml`) VALUES
(@demo, CURDATE(),                           500),
(@demo, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 750);

INSERT INTO `sleep_logs` (`user_id`, `log_date`, `hours`, `notes`) VALUES
(@demo, CURDATE(),                           7.5, '還不錯'),
(@demo, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 6.5, NULL);

INSERT INTO `achievements` (`user_id`, `code`) VALUES
(@demo, 'first_workout'),
(@demo, 'five_workouts'),
(@demo, 'calories_1000'),
(@demo, 'goal_setter'),
(@demo, 'body_tracker');

INSERT INTO `reminders` (`user_id`, `title`, `remind_time`, `weekdays`) VALUES
(@demo, '晚間運動', '19:00', '1,2,3,4,5');

INSERT INTO `login_logs` (`user_id`, `ip`, `user_agent`, `logged_in_at`) VALUES
(@demo, '127.0.0.1', '示範資料', NOW());

SET FOREIGN_KEY_CHECKS = 1;

-- 預設登入：demo@example.com / demo1234
