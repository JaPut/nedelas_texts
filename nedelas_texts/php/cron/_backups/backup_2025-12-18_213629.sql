-- Weekly Message App backup
-- Generated at: 2025-12-18T21:36:29+02:00

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `authors`;
CREATE TABLE `authors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_author_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for authors
INSERT INTO `authors` (`id`,`name`,`email`,`is_active`,`created_at`) VALUES ('1','Anda','anda.gaitniece@gmail.com','1','2025-12-16 20:53:08');
INSERT INTO `authors` (`id`,`name`,`email`,`is_active`,`created_at`) VALUES ('2','Jānis','putsns.janis@gmail.com','1','2025-12-18 20:31:45');

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author_id` int(10) unsigned NOT NULL,
  `iso_year` int(11) NOT NULL,
  `iso_week` tinyint(3) unsigned NOT NULL,
  `message_text` mediumtext NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_author_week` (`author_id`,`iso_year`,`iso_week`),
  KEY `idx_week` (`iso_year`,`iso_week`),
  CONSTRAINT `fk_messages_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for messages
INSERT INTO `messages` (`id`,`author_id`,`iso_year`,`iso_week`,`message_text`,`created_at`,`updated_at`) VALUES ('1','1','2025','51','Sākotnējais otrs ziņojums.','2025-12-16 21:03:33',NULL);

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for settings
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('backup_dom','18');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('backup_enabled','1');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('backup_hour','21');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('backup_to_email','lazdu@lazdu.com');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('base_url','https://example.com');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('footer_text','© lazdu.com');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('reminder_enabled','1');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('reminder_hour','9');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('reminder_weekday','1');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('token_ttl_days','30');
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES ('warnings_enabled','1');

DROP TABLE IF EXISTS `link_tokens`;
CREATE TABLE `link_tokens` (
  `token` char(64) NOT NULL,
  `author_id` int(10) unsigned NOT NULL,
  `iso_year` int(11) NOT NULL,
  `iso_week` tinyint(3) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token`),
  KEY `idx_token_author_week` (`author_id`,`iso_year`,`iso_week`),
  CONSTRAINT `fk_tokens_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (no rows)

DROP TABLE IF EXISTS `email_log`;
CREATE TABLE `email_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author_id` int(10) unsigned NOT NULL,
  `iso_year` int(11) NOT NULL,
  `iso_week` tinyint(3) unsigned NOT NULL,
  `email_type` enum('weekly_reminder','daily_warning') NOT NULL,
  `sent_on` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_send` (`author_id`,`iso_year`,`iso_week`,`email_type`,`sent_on`),
  CONSTRAINT `fk_email_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (no rows)

DROP TABLE IF EXISTS `backup_log`;
CREATE TABLE `backup_log` (
  `sent_month` char(7) NOT NULL,
  `sent_on` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`sent_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for backup_log
INSERT INTO `backup_log` (`sent_month`,`sent_on`,`created_at`) VALUES ('2025-12','2025-12-18','2025-12-18 21:36:29');

SET FOREIGN_KEY_CHECKS=1;
