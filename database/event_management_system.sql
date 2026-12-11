-- Event Management System - database schema + sample data
-- Import with phpMyAdmin (Import tab) or: mysql -u root < event_management_system.sql
-- Demo logins are listed in README.md

CREATE DATABASE IF NOT EXISTS `event_management_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `event_management_system`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `registrations`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `role` ENUM('admin','organizer','participant') NOT NULL DEFAULT 'participant',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(250) DEFAULT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'fa-calendar-days',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `event_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `location` VARCHAR(200) NOT NULL,
  `max_participants` INT UNSIGNED NOT NULL DEFAULT 100,
  `organizer_id` INT UNSIGNED NOT NULL,
  `registration_deadline` DATE NOT NULL,
  `status` ENUM('draft','pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'draft',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_status` (`status`),
  KEY `idx_events_date` (`event_date`),
  KEY `idx_events_category` (`category_id`),
  KEY `idx_events_organizer` (`organizer_id`),
  CONSTRAINT `fk_events_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_events_organizer` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `registrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `registered_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registration` (`event_id`,`user_id`),
  KEY `idx_reg_user` (`user_id`),
  KEY `idx_reg_status` (`status`),
  CONSTRAINT `fk_reg_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(500) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`full_name`,`email`,`password`,`phone`,`role`,`status`,`created_at`) VALUES
('Super Admin','admin@ems.com','$2y$12$apWrLSGpVbJ58z/2KinMMuuCWte98i40Dh6tppRkvRgSrjKWRDhhi','+1 555 0100','admin','active',DATE_SUB(NOW(), INTERVAL 120 DAY)),
('Sarah Johnson','organizer1@ems.com','$2y$12$jtGCIJGLK64Litqg9MNwme7xJGUUXAEr4gmUbUI7pbJRyCAIe8Zzu','+1 555 0111','organizer','active',DATE_SUB(NOW(), INTERVAL 100 DAY)),
('Michael Chen','organizer2@ems.com','$2y$12$jtGCIJGLK64Litqg9MNwme7xJGUUXAEr4gmUbUI7pbJRyCAIe8Zzu','+1 555 0112','organizer','active',DATE_SUB(NOW(), INTERVAL 100 DAY)),
('Amina Rahman','organizer3@ems.com','$2y$12$jtGCIJGLK64Litqg9MNwme7xJGUUXAEr4gmUbUI7pbJRyCAIe8Zzu','+1 555 0113','organizer','active',DATE_SUB(NOW(), INTERVAL 100 DAY)),
('Emily Carter','participant1@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0201','participant','active',DATE_SUB(NOW(), INTERVAL 85 DAY)),
('Daniel Brooks','participant2@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0202','participant','active',DATE_SUB(NOW(), INTERVAL 80 DAY)),
('Sophia Martinez','participant3@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0203','participant','active',DATE_SUB(NOW(), INTERVAL 75 DAY)),
('James Wilson','participant4@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0204','participant','active',DATE_SUB(NOW(), INTERVAL 70 DAY)),
('Olivia Taylor','participant5@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0205','participant','active',DATE_SUB(NOW(), INTERVAL 65 DAY)),
('Liam Anderson','participant6@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0206','participant','active',DATE_SUB(NOW(), INTERVAL 60 DAY)),
('Ava Thompson','participant7@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0207','participant','active',DATE_SUB(NOW(), INTERVAL 55 DAY)),
('Noah Garcia','participant8@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0208','participant','active',DATE_SUB(NOW(), INTERVAL 50 DAY)),
('Isabella Lee','participant9@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0209','participant','active',DATE_SUB(NOW(), INTERVAL 45 DAY)),
('Ethan Walker','participant10@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0210','participant','active',DATE_SUB(NOW(), INTERVAL 40 DAY)),
('Mia Hall','participant11@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0211','participant','active',DATE_SUB(NOW(), INTERVAL 35 DAY)),
('Lucas Young','participant12@ems.com','$2y$12$hfg8oYbHTLXCIykld5JVKuufNWsV4m25DJk69O9qmM5FMUbm/mxnq','+1 555 0212','participant','active',DATE_SUB(NOW(), INTERVAL 30 DAY));

INSERT INTO `categories` (`name`,`description`,`icon`) VALUES
('Conferences','Large professional gatherings and keynotes','fa-users'),
('Workshops','Hands-on practical learning sessions','fa-screwdriver-wrench'),
('Seminars','Expert talks and academic seminars','fa-chalkboard-user'),
('Graduation Ceremonies','Commencement and award ceremonies','fa-graduation-cap'),
('Sports Events','Tournaments, races and fitness events','fa-futbol'),
('Cultural Events','Festivals, arts and community celebrations','fa-masks-theater'),
('Technology Events','Hackathons, expos and tech meetups','fa-microchip');

INSERT INTO `events` (`title`,`description`,`category_id`,`image`,`event_date`,`start_time`,`end_time`,`location`,`max_participants`,`organizer_id`,`registration_deadline`,`status`,`admin_note`,`created_at`) VALUES
('Global Tech Summit 2027','A two-track summit bringing together engineers, founders and investors to discuss the future of cloud, AI and cybersecurity. Includes keynotes, panel discussions and networking sessions.',1,'sample-conferences.svg',DATE_ADD(CURDATE(), INTERVAL 30 DAY),'09:00:00','17:00:00','Grand Convention Center, Hall A',300,3,DATE_ADD(CURDATE(), INTERVAL 25 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 13 DAY)),
('Web Development Bootcamp','A full-day, hands-on workshop covering modern HTML, CSS, JavaScript and PHP. Bring your laptop - all exercises are guided by experienced instructors.',2,'sample-workshops.svg',DATE_ADD(CURDATE(), INTERVAL 9 DAY),'10:00:00','16:00:00','Innovation Lab, Room 204',40,2,DATE_ADD(CURDATE(), INTERVAL 7 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 7 DAY)),
('Cybersecurity Awareness Seminar','Learn how to protect yourself and your organisation from phishing, ransomware and data breaches. Practical demos and Q&A with security professionals.',3,'sample-seminars.svg',DATE_ADD(CURDATE(), INTERVAL 14 DAY),'14:00:00','16:30:00','City University Auditorium',150,2,DATE_ADD(CURDATE(), INTERVAL 12 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 15 DAY)),
('Class of 2027 Graduation Ceremony','Join us in celebrating the achievements of our graduating class. Guests are welcome and seating is limited, so please register early.',4,'sample-graduation.svg',DATE_ADD(CURDATE(), INTERVAL 60 DAY),'11:00:00','14:00:00','University Main Hall',500,4,DATE_ADD(CURDATE(), INTERVAL 50 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 4 DAY)),
('City Marathon & Fun Run','Choose between the 21 km half marathon, the 10 km run or the family-friendly 3 km fun run along the beautiful riverside route. Medals for all finishers.',5,'sample-sports.svg',DATE_ADD(CURDATE(), INTERVAL 21 DAY),'06:30:00','12:00:00','Riverside Park, Main Gate',500,4,DATE_ADD(CURDATE(), INTERVAL 18 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 5 DAY)),
('Heritage & Arts Festival','An evening of live music, traditional dance, food stalls and art exhibitions celebrating the cultural diversity of our community.',6,'sample-cultural.svg',DATE_ADD(CURDATE(), INTERVAL 45 DAY),'16:00:00','22:00:00','Central Cultural Square',400,4,DATE_ADD(CURDATE(), INTERVAL 40 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 20 DAY)),
('AI & Machine Learning Expo','Explore the latest in applied AI - live demos, startup booths and talks from leading researchers and practitioners.',7,'sample-technology.svg',DATE_ADD(CURDATE(), INTERVAL 5 DAY),'09:30:00','18:00:00','TechHub Expo Center',200,3,DATE_ADD(CURDATE(), INTERVAL 3 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 6 DAY)),
('Photography Masterclass','Small-group masterclass on composition, lighting and editing led by an award-winning photographer. Limited seats!',2,'sample-workshops.svg',DATE_ADD(CURDATE(), INTERVAL 12 DAY),'13:00:00','17:00:00','Creative Studio, 2nd Floor',6,3,DATE_ADD(CURDATE(), INTERVAL 10 DAY),'approved',NULL,DATE_SUB(NOW(), INTERVAL 14 DAY)),
('Leadership Conference 2026','Inspiring sessions on modern leadership, team building and strategic thinking.',1,'sample-conferences.svg',DATE_ADD(CURDATE(), INTERVAL -45 DAY),'09:00:00','16:00:00','Grand Convention Center, Hall B',250,3,DATE_ADD(CURDATE(), INTERVAL -50 DAY),'completed',NULL,DATE_SUB(NOW(), INTERVAL 103 DAY)),
('Data Science Workshop','Introduction to data analysis with Python, pandas and visualization techniques.',2,'sample-workshops.svg',DATE_ADD(CURDATE(), INTERVAL -30 DAY),'10:00:00','15:00:00','Innovation Lab, Room 101',30,2,DATE_ADD(CURDATE(), INTERVAL -34 DAY),'completed',NULL,DATE_SUB(NOW(), INTERVAL 71 DAY)),
('Inter-College Football Cup','Annual football tournament between local colleges - group stage and finals in a single day.',5,'sample-sports.svg',DATE_ADD(CURDATE(), INTERVAL -20 DAY),'08:00:00','18:00:00','National Sports Complex',200,4,DATE_ADD(CURDATE(), INTERVAL -25 DAY),'completed',NULL,DATE_SUB(NOW(), INTERVAL 76 DAY)),
('Autumn Cultural Night','A night of poetry, music and theatre performed by local artists and students.',6,'sample-cultural.svg',DATE_ADD(CURDATE(), INTERVAL -10 DAY),'18:00:00','22:00:00','Community Arts Theatre',150,4,DATE_ADD(CURDATE(), INTERVAL -14 DAY),'completed',NULL,DATE_SUB(NOW(), INTERVAL 56 DAY)),
('Cloud Computing Seminar','Understanding cloud architecture, cost optimisation and migration strategies for small businesses.',3,'sample-seminars.svg',DATE_ADD(CURDATE(), INTERVAL 25 DAY),'15:00:00','17:30:00','City University Auditorium',120,2,DATE_ADD(CURDATE(), INTERVAL 20 DAY),'pending',NULL,DATE_SUB(NOW(), INTERVAL 4 DAY)),
('Hackathon 2027','A 24-hour hackathon. Form teams, build prototypes and pitch to a panel of judges for exciting prizes.',7,'sample-technology.svg',DATE_ADD(CURDATE(), INTERVAL 40 DAY),'09:00:00','17:00:00','TechHub Expo Center',150,3,DATE_ADD(CURDATE(), INTERVAL 33 DAY),'pending',NULL,DATE_SUB(NOW(), INTERVAL 5 DAY)),
('Public Speaking Workshop','Build confidence and learn proven techniques for delivering clear, persuasive presentations.',2,'sample-workshops.svg',DATE_ADD(CURDATE(), INTERVAL 35 DAY),'10:00:00','13:00:00','Innovation Lab, Room 204',25,2,DATE_ADD(CURDATE(), INTERVAL 30 DAY),'draft',NULL,DATE_SUB(NOW(), INTERVAL 16 DAY)),
('Open Air Music Night','A relaxed open-air evening of live local bands and food trucks.',6,'sample-cultural.svg',DATE_ADD(CURDATE(), INTERVAL 50 DAY),'18:00:00','23:00:00','Lakeside Amphitheatre',300,4,DATE_ADD(CURDATE(), INTERVAL 45 DAY),'rejected','Venue permit missing. Please attach the venue permit details to the description and resubmit.',DATE_SUB(NOW(), INTERVAL 16 DAY));

INSERT INTO `registrations` (`event_id`,`user_id`,`status`,`registered_at`) VALUES
(1,6,'pending',DATE_SUB(NOW(), INTERVAL 38 DAY)),
(1,8,'rejected',DATE_SUB(NOW(), INTERVAL 37 DAY)),
(1,16,'pending',DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1,13,'rejected',DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1,11,'pending',DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1,9,'pending',DATE_SUB(NOW(), INTERVAL 37 DAY)),
(1,12,'approved',DATE_SUB(NOW(), INTERVAL 12 DAY)),
(1,14,'approved',DATE_SUB(NOW(), INTERVAL 37 DAY)),
(2,15,'approved',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(2,8,'approved',DATE_SUB(NOW(), INTERVAL 21 DAY)),
(2,10,'approved',DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2,6,'approved',DATE_SUB(NOW(), INTERVAL 16 DAY)),
(2,13,'pending',DATE_SUB(NOW(), INTERVAL 16 DAY)),
(2,9,'approved',DATE_SUB(NOW(), INTERVAL 20 DAY)),
(2,11,'pending',DATE_SUB(NOW(), INTERVAL 19 DAY)),
(3,14,'approved',DATE_SUB(NOW(), INTERVAL 32 DAY)),
(3,6,'approved',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3,15,'pending',DATE_SUB(NOW(), INTERVAL 37 DAY)),
(3,13,'pending',DATE_SUB(NOW(), INTERVAL 21 DAY)),
(3,11,'approved',DATE_SUB(NOW(), INTERVAL 23 DAY)),
(3,16,'pending',DATE_SUB(NOW(), INTERVAL 38 DAY)),
(3,7,'pending',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4,6,'pending',DATE_SUB(NOW(), INTERVAL 37 DAY)),
(4,9,'rejected',DATE_SUB(NOW(), INTERVAL 29 DAY)),
(4,12,'approved',DATE_SUB(NOW(), INTERVAL 25 DAY)),
(4,16,'cancelled',DATE_SUB(NOW(), INTERVAL 23 DAY)),
(4,10,'approved',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(5,6,'approved',DATE_SUB(NOW(), INTERVAL 32 DAY)),
(5,12,'approved',DATE_SUB(NOW(), INTERVAL 29 DAY)),
(5,8,'cancelled',DATE_SUB(NOW(), INTERVAL 28 DAY)),
(5,9,'cancelled',DATE_SUB(NOW(), INTERVAL 18 DAY)),
(5,16,'pending',DATE_SUB(NOW(), INTERVAL 23 DAY)),
(5,10,'pending',DATE_SUB(NOW(), INTERVAL 25 DAY)),
(5,11,'rejected',DATE_SUB(NOW(), INTERVAL 10 DAY)),
(5,13,'approved',DATE_SUB(NOW(), INTERVAL 10 DAY)),
(6,8,'approved',DATE_SUB(NOW(), INTERVAL 19 DAY)),
(6,15,'approved',DATE_SUB(NOW(), INTERVAL 27 DAY)),
(6,16,'pending',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(6,12,'pending',DATE_SUB(NOW(), INTERVAL 33 DAY)),
(6,11,'rejected',DATE_SUB(NOW(), INTERVAL 4 DAY)),
(6,9,'approved',DATE_SUB(NOW(), INTERVAL 36 DAY)),
(7,11,'approved',DATE_SUB(NOW(), INTERVAL 13 DAY)),
(7,16,'approved',DATE_SUB(NOW(), INTERVAL 14 DAY)),
(7,15,'approved',DATE_SUB(NOW(), INTERVAL 8 DAY)),
(7,14,'approved',DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7,6,'approved',DATE_SUB(NOW(), INTERVAL 37 DAY)),
(7,8,'approved',DATE_SUB(NOW(), INTERVAL 7 DAY)),
(7,10,'rejected',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(9,6,'approved',DATE_SUB(NOW(), INTERVAL 49 DAY)),
(9,8,'approved',DATE_SUB(NOW(), INTERVAL 49 DAY)),
(9,11,'approved',DATE_SUB(NOW(), INTERVAL 55 DAY)),
(9,7,'approved',DATE_SUB(NOW(), INTERVAL 55 DAY)),
(9,10,'approved',DATE_SUB(NOW(), INTERVAL 55 DAY)),
(9,12,'approved',DATE_SUB(NOW(), INTERVAL 55 DAY)),
(9,13,'approved',DATE_SUB(NOW(), INTERVAL 52 DAY)),
(9,9,'cancelled',DATE_SUB(NOW(), INTERVAL 50 DAY)),
(10,6,'approved',DATE_SUB(NOW(), INTERVAL 41 DAY)),
(10,10,'approved',DATE_SUB(NOW(), INTERVAL 38 DAY)),
(10,9,'approved',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(10,12,'approved',DATE_SUB(NOW(), INTERVAL 44 DAY)),
(10,7,'approved',DATE_SUB(NOW(), INTERVAL 41 DAY)),
(10,14,'approved',DATE_SUB(NOW(), INTERVAL 33 DAY)),
(10,16,'rejected',DATE_SUB(NOW(), INTERVAL 43 DAY)),
(11,6,'approved',DATE_SUB(NOW(), INTERVAL 26 DAY)),
(11,9,'approved',DATE_SUB(NOW(), INTERVAL 32 DAY)),
(11,13,'approved',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(11,10,'approved',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(11,7,'approved',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(11,12,'approved',DATE_SUB(NOW(), INTERVAL 26 DAY)),
(11,16,'approved',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(11,15,'approved',DATE_SUB(NOW(), INTERVAL 26 DAY)),
(11,11,'approved',DATE_SUB(NOW(), INTERVAL 29 DAY)),
(11,8,'cancelled',DATE_SUB(NOW(), INTERVAL 26 DAY)),
(12,13,'approved',DATE_SUB(NOW(), INTERVAL 17 DAY)),
(12,12,'approved',DATE_SUB(NOW(), INTERVAL 16 DAY)),
(12,10,'approved',DATE_SUB(NOW(), INTERVAL 24 DAY)),
(12,16,'approved',DATE_SUB(NOW(), INTERVAL 18 DAY)),
(12,11,'approved',DATE_SUB(NOW(), INTERVAL 20 DAY)),
(12,7,'approved',DATE_SUB(NOW(), INTERVAL 25 DAY)),
(12,8,'rejected',DATE_SUB(NOW(), INTERVAL 18 DAY)),
(8,7,'approved',DATE_SUB(NOW(), INTERVAL 6 DAY)),
(8,9,'approved',DATE_SUB(NOW(), INTERVAL 4 DAY)),
(8,16,'approved',DATE_SUB(NOW(), INTERVAL 8 DAY)),
(8,15,'approved',DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8,13,'approved',DATE_SUB(NOW(), INTERVAL 8 DAY)),
(8,14,'pending',DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2,5,'approved',DATE_SUB(NOW(), INTERVAL 21 DAY)),
(3,5,'pending',DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7,5,'approved',DATE_SUB(NOW(), INTERVAL 22 DAY)),
(9,5,'approved',DATE_SUB(NOW(), INTERVAL 60 DAY)),
(10,5,'approved',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(5,5,'cancelled',DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO `notifications` (`user_id`,`title`,`message`,`link`,`is_read`,`created_at`) VALUES
(1,'Event awaiting approval','The event "Cloud Computing Seminar" was submitted for approval.','admin/events.php?status=pending',0,DATE_SUB(NOW(), INTERVAL 25 HOUR)),
(1,'Event awaiting approval','The event "Hackathon 2027" was submitted for approval.','admin/events.php?status=pending',0,DATE_SUB(NOW(), INTERVAL 46 HOUR)),
(2,'Event approved','Your event "Web Development Bootcamp" has been approved and is now open for registration.','organizer/event_view.php?id=2',1,DATE_SUB(NOW(), INTERVAL 13 HOUR)),
(2,'New registration','Emily Carter registered for "Web Development Bootcamp".','organizer/event_view.php?id=2',0,DATE_SUB(NOW(), INTERVAL 31 HOUR)),
(4,'Event rejected','Your event "Open Air Music Night" was rejected. Reason: Venue permit missing.','organizer/event_form.php?id=16',0,DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(5,'Welcome!','Your account has been created. Browse events and register for the ones you like.','participant/events.php',1,DATE_SUB(NOW(), INTERVAL 28 HOUR)),
(5,'Registration confirmed','Registration confirmed! Event: "AI & Machine Learning Expo".','participant/my_registrations.php',0,DATE_SUB(NOW(), INTERVAL 41 HOUR)),
(5,'Registration received','Registration received! It is pending approval by the organizer. Event: "Cybersecurity Awareness Seminar".','participant/my_registrations.php',0,DATE_SUB(NOW(), INTERVAL 22 HOUR));

INSERT INTO `system_settings` (`setting_key`,`setting_value`) VALUES
('site_name','Event Management System'),
('site_tagline','Discover, register and manage events'),
('contact_email','support@ems.local'),
('auto_approve_registrations','0'),
('allow_public_signup','1'),
('events_need_approval','1');
