-- ============================================================
--  Feedback System – Full Schema (Rebuilt with all new features)
--  Includes: categories, post_categories, user_category_stats,
--             gamification / badges, notifications, master_students,
--             threaded comments (parent_comment_id), leaderboard support
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ============================================================
-- 1. master_students  (pre-loaded roster for registration validation)
-- ============================================================
CREATE TABLE `master_students` (
  `school_id`   VARCHAR(20)  NOT NULL,
  `full_name`   VARCHAR(100) NOT NULL,
  PRIMARY KEY (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample roster – replace with your real data
INSERT INTO `master_students` VALUES
  ('2024-00001','Juan dela Cruz'),
  ('2024-00002','Maria Santos'),
  ('2024-00003','Pedro Reyes'),
  ('2024-00004','Ana Gomez'),
  ('2024-00005','Carlos Bautista');

-- ============================================================
-- 2. users
-- ============================================================
CREATE TABLE `users` (
  `user_id`        INT(11)     NOT NULL AUTO_INCREMENT,
  `username`       VARCHAR(50) NOT NULL,
  `password`       VARCHAR(255) NOT NULL,
  `role`           ENUM('admin','user') NOT NULL DEFAULT 'user',
  `school_id`      VARCHAR(20) DEFAULT NULL,          -- Optional student identifier; NULL for admin
  `anonymous_name` VARCHAR(50) DEFAULT NULL,
  `total_comments` INT(11)     NOT NULL DEFAULT 0,    -- student comment counter (admin posts excluded)
  `status`         ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username`   (`username`),
  UNIQUE KEY `school_id`  (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin (password: admin123)
INSERT INTO `users` (`username`,`password`,`role`,`school_id`,`anonymous_name`,`total_comments`,`status`)
VALUES ('admin','$2y$10$2wVc3ECs4U3HUFWbqghOx.AAmj/4sivcEiKS/GRj.GIvSurOKH1Ge','admin',NULL,'Administrator',0,'active');

-- ============================================================
-- 3. categories
-- ============================================================
CREATE TABLE `categories` (
  `category_id` INT(11)     NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(50) NOT NULL,
  `icon`        VARCHAR(10) DEFAULT '📂',
  `created_at`  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`,`icon`) VALUES
  ('Academics','📚'),
  ('Facilities','🏛️'),
  ('Cafeteria','🍽️'),
  ('Events','🎉'),
  ('Library','📖'),
  ('IT Support','💻'),
  ('Parking','🚗'),
  ('Dormitory','🏠'),
  ('Student Services','🎓'),
  ('General','💬');

-- ============================================================
-- 4. posts
-- ============================================================
CREATE TABLE `posts` (
  `post_id`    INT(11)      NOT NULL AUTO_INCREMENT,
  `admin_id`   INT(11)      NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `content`    TEXT         NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. post_categories  (many-to-many)
-- ============================================================
CREATE TABLE `post_categories` (
  `post_id`     INT(11) NOT NULL,
  `category_id` INT(11) NOT NULL,
  PRIMARY KEY (`post_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `pc_ibfk_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`) ON DELETE CASCADE,
  CONSTRAINT `pc_ibfk_cat`  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. comments  (supports threading via parent_comment_id)
-- ============================================================
CREATE TABLE `comments` (
  `comment_id`        INT(11)  NOT NULL AUTO_INCREMENT,
  `post_id`           INT(11)  NOT NULL,
  `user_id`           INT(11)  NOT NULL,
  `parent_comment_id` INT(11)  DEFAULT NULL,           -- NULL = top-level; set for replies
  `comment_text`      TEXT     NOT NULL,
  `is_anonymous`      TINYINT(1) DEFAULT 1,
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`comment_id`),
  KEY `post_id`           (`post_id`),
  KEY `user_id`           (`user_id`),
  KEY `parent_comment_id` (`parent_comment_id`),
  CONSTRAINT `comments_ibfk_post`   FOREIGN KEY (`post_id`)           REFERENCES `posts`    (`post_id`)    ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_user`   FOREIGN KEY (`user_id`)           REFERENCES `users`    (`user_id`)    ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_parent` FOREIGN KEY (`parent_comment_id`) REFERENCES `comments` (`comment_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. reactions
-- ============================================================
CREATE TABLE `reactions` (
  `reaction_id`   INT(11) NOT NULL AUTO_INCREMENT,
  `post_id`       INT(11) NOT NULL,
  `user_id`       INT(11) NOT NULL,
  `reaction_type` ENUM('like','dislike') NOT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reaction_id`),
  UNIQUE KEY `unique_reaction` (`post_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reactions_ibfk_post` FOREIGN KEY (`post_id`) REFERENCES `posts`  (`post_id`) ON DELETE CASCADE,
  CONSTRAINT `reactions_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `users`  (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. user_category_stats  (personal analytics)
-- ============================================================
CREATE TABLE `user_category_stats` (
  `user_id`       INT(11) NOT NULL,
  `category_id`   INT(11) NOT NULL,
  `comment_count` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `ucs_ibfk_user` FOREIGN KEY (`user_id`)     REFERENCES `users`      (`user_id`)     ON DELETE CASCADE,
  CONSTRAINT `ucs_ibfk_cat`  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. notifications
-- ============================================================
CREATE TABLE `notifications` (
  `notification_id` INT(11)  NOT NULL AUTO_INCREMENT,
  `user_id`         INT(11)  NOT NULL,                   -- recipient
  `actor_id`        INT(11)  NOT NULL,                   -- who triggered it
  `type`            ENUM('reply','new_comment') NOT NULL,
  `post_id`         INT(11)  NOT NULL,
  `comment_id`      INT(11)  DEFAULT NULL,
  `is_read`         TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `user_id`    (`user_id`),
  KEY `actor_id`   (`actor_id`),
  KEY `post_id`    (`post_id`),
  KEY `comment_id` (`comment_id`),
  CONSTRAINT `notif_ibfk_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`user_id`)    ON DELETE CASCADE,
  CONSTRAINT `notif_ibfk_actor`   FOREIGN KEY (`actor_id`)   REFERENCES `users`    (`user_id`)    ON DELETE CASCADE,
  CONSTRAINT `notif_ibfk_post`    FOREIGN KEY (`post_id`)    REFERENCES `posts`    (`post_id`)    ON DELETE CASCADE,
  CONSTRAINT `notif_ibfk_comment` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`comment_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. profanity_list  (simple filter table)
-- ============================================================
CREATE TABLE `profanity_list` (
  `word_id` INT(11)     NOT NULL AUTO_INCREMENT,
  `word`    VARCHAR(50) NOT NULL,
  PRIMARY KEY (`word_id`),
  UNIQUE KEY `word` (`word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `profanity_list` (`word`) VALUES ('badword1'),('badword2');

-- ============================================================
-- Views for leaderboard
-- ============================================================

CREATE OR REPLACE VIEW `v_leaderboard` AS
SELECT
  u.user_id,
  u.username,
  u.anonymous_name,
  u.total_comments,
  RANK() OVER (ORDER BY u.total_comments DESC) AS overall_rank
FROM users u
WHERE u.role = 'user' AND u.status = 'active'
ORDER BY overall_rank
LIMIT 100;

COMMIT;
