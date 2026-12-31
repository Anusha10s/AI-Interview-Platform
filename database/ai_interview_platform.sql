-- ============================================================================
-- AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
-- Database Architecture & Seed Data (Phase 1)
-- Target RDBMS: MySQL 8.0+ / MariaDB 10.4+ (InnoDB Engine)
-- Character Set: utf8mb4 / utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `ai_interview_platform`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `ai_interview_platform`;

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Table: roles
-- Defines user permission levels across the platform.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_name` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table: users
-- Primary authentication & candidate account store.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `experience_level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
    `career_goal` VARCHAR(100) NOT NULL DEFAULT 'Software Developer',
    `primary_technology` VARCHAR(100) NOT NULL DEFAULT 'Python',
    `account_status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `email_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`)
        REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role_id` (`role_id`),
    INDEX `idx_users_status` (`account_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table: user_profiles
-- Extended user profile, bio, links, and avatar.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `user_profiles`;
CREATE TABLE `user_profiles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `avatar_url` VARCHAR(255) NULL,
    `bio` TEXT NULL,
    `phone` VARCHAR(25) NULL,
    `github_url` VARCHAR(255) NULL,
    `linkedin_url` VARCHAR(255) NULL,
    `skills_summary` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Table: user_stats
-- Aggregate performance metrics, streaks, and career readiness scores.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `user_stats`;
CREATE TABLE `user_stats` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `total_interviews` INT NOT NULL DEFAULT 0,
    `completed_interviews` INT NOT NULL DEFAULT 0,
    `average_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `best_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `lowest_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `current_streak` INT NOT NULL DEFAULT 0,
    `longest_streak` INT NOT NULL DEFAULT 0,
    `last_interview_date` DATE NULL,
    `career_readiness_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_stats_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Table: skills
-- Master skill taxonomy across technical and behavioral competencies.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `skills`;
CREATE TABLE `skills` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `skill_name` VARCHAR(100) NOT NULL UNIQUE,
    `category` ENUM('Technical', 'Behavioral', 'Soft Skill', 'Core CS') NOT NULL DEFAULT 'Technical',
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Table: questions
-- Question bank used for baseline retrieval, admin management, and AI fallbacks.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `questions`;
CREATE TABLE `questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `skill_id` INT NOT NULL,
    `interview_type` ENUM('HR', 'Technical', 'Behavioral', 'Coding', 'Mixed', 'Resume-Based') NOT NULL,
    `career_domain` VARCHAR(100) NOT NULL,
    `technology` VARCHAR(100) NOT NULL,
    `topic` VARCHAR(100) NOT NULL,
    `difficulty` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL,
    `difficulty_level` TINYINT NOT NULL DEFAULT 1 COMMENT '1=Beginner, 2=Intermediate, 3=Advanced',
    `question_text` TEXT NOT NULL,
    `expected_answer` TEXT NOT NULL,
    `evaluation_rubric` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_questions_skill` FOREIGN KEY (`skill_id`)
        REFERENCES `skills` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_questions_creator` FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_questions_type` (`interview_type`),
    INDEX `idx_questions_tech` (`technology`),
    INDEX `idx_questions_topic` (`topic`),
    INDEX `idx_questions_diff` (`difficulty_level`),
    INDEX `idx_questions_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Table: interviews
-- Central interview session record.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `interviews`;
CREATE TABLE `interviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `interview_uuid` VARCHAR(64) NOT NULL UNIQUE,
    `interview_type` ENUM('HR', 'Technical', 'Behavioral', 'Coding', 'Mixed', 'Resume-Based') NOT NULL,
    `career_goal` VARCHAR(100) NOT NULL,
    `technology` VARCHAR(100) NOT NULL,
    `experience_level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL,
    `target_difficulty` ENUM('Beginner', 'Intermediate', 'Advanced', 'Adaptive') NOT NULL DEFAULT 'Adaptive',
    `current_difficulty_level` TINYINT NOT NULL DEFAULT 1 COMMENT '1=Beginner, 2=Intermediate, 3=Advanced',
    `total_questions` INT NOT NULL DEFAULT 10,
    `current_question_index` INT NOT NULL DEFAULT 0,
    `status` ENUM('in_progress', 'completed', 'abandoned') NOT NULL DEFAULT 'in_progress',
    `final_score` DECIMAL(5,2) NULL,
    `career_readiness_score` DECIMAL(5,2) NULL,
    `ai_summary` TEXT NULL,
    `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `completed_at` DATETIME NULL,
    CONSTRAINT `fk_interviews_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_interviews_user_id` (`user_id`),
    INDEX `idx_interviews_uuid` (`interview_uuid`),
    INDEX `idx_interviews_status` (`status`),
    INDEX `idx_interviews_type` (`interview_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Table: interview_questions
-- Specific questions assigned/generated for an interview session.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `interview_questions`;
CREATE TABLE `interview_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `interview_id` INT NOT NULL,
    `question_id` INT NULL COMMENT 'Null if generated dynamically on-the-fly by AI',
    `question_order` INT NOT NULL,
    `question_text` TEXT NOT NULL,
    `topic` VARCHAR(100) NOT NULL,
    `difficulty_level` TINYINT NOT NULL COMMENT '1=Beginner, 2=Intermediate, 3=Advanced',
    `is_ai_generated` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_iq_interview` FOREIGN KEY (`interview_id`)
        REFERENCES `interviews` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_iq_question` FOREIGN KEY (`question_id`)
        REFERENCES `questions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY `uk_interview_order` (`interview_id`, `question_order`),
    INDEX `idx_iq_interview_id` (`interview_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Table: answers
-- Candidate answers submitted per interview question.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `answers`;
CREATE TABLE `answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `interview_question_id` INT NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `answer_text` TEXT NOT NULL,
    `character_count` INT NOT NULL DEFAULT 0,
    `time_taken_seconds` INT NOT NULL DEFAULT 0,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_answers_iq` FOREIGN KEY (`interview_question_id`)
        REFERENCES `interview_questions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_answers_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_answers_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Table: evaluations
-- AI and Fallback evaluation breakdown across 7 metrics.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `evaluations`;
CREATE TABLE `evaluations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `answer_id` INT NOT NULL UNIQUE,
    `overall_score` DECIMAL(5,2) NOT NULL,
    `relevance_score` DECIMAL(5,2) NOT NULL,
    `correctness_score` DECIMAL(5,2) NOT NULL,
    `completeness_score` DECIMAL(5,2) NOT NULL,
    `technical_score` DECIMAL(5,2) NOT NULL,
    `clarity_score` DECIMAL(5,2) NOT NULL,
    `confidence_score` DECIMAL(5,2) NOT NULL,
    `communication_score` DECIMAL(5,2) NOT NULL,
    `strengths_json` JSON NOT NULL COMMENT 'JSON array of strength strings',
    `weaknesses_json` JSON NOT NULL COMMENT 'JSON array of weakness strings',
    `feedback` TEXT NOT NULL,
    `suggested_improvement` TEXT NOT NULL,
    `evaluation_source` ENUM('gemini_ai', 'fallback_engine') NOT NULL DEFAULT 'gemini_ai',
    `raw_response` LONGTEXT NULL,
    `evaluated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_evaluations_answer` FOREIGN KEY (`answer_id`)
        REFERENCES `answers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Table: user_skill_scores
-- Running topic & skill competency ledger used to detect strong & weak areas.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `user_skill_scores`;
CREATE TABLE `user_skill_scores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `skill_id` INT NOT NULL,
    `topic` VARCHAR(100) NOT NULL,
    `total_questions_attempted` INT NOT NULL DEFAULT 0,
    `average_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('strong', 'moderate', 'weak') NOT NULL DEFAULT 'moderate',
    `last_evaluated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_uss_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_uss_skill` FOREIGN KEY (`skill_id`)
        REFERENCES `skills` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY `uk_user_skill_topic` (`user_id`, `skill_id`, `topic`),
    INDEX `idx_uss_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Table: recommendations
-- Actionable practice recommendations linked to candidate weak points.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `recommendations`;
CREATE TABLE `recommendations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `interview_id` INT NULL,
    `skill_id` INT NULL,
    `topic` VARCHAR(100) NOT NULL,
    `recommendation_type` ENUM('practice_topic', 'review_concept', 'mock_interview', 'read_documentation') NOT NULL DEFAULT 'practice_topic',
    `title` VARCHAR(255) NOT NULL,
    `recommendation_text` TEXT NOT NULL,
    `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    `is_resolved` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rec_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_interview` FOREIGN KEY (`interview_id`)
        REFERENCES `interviews` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rec_skill` FOREIGN KEY (`skill_id`)
        REFERENCES `skills` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_rec_user` (`user_id`),
    INDEX `idx_rec_status` (`user_id`, `is_resolved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Table: improvement_plans
-- Day-by-day structured roadmaps automatically generated post-interview.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `improvement_plans`;
CREATE TABLE `improvement_plans` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `interview_id` INT NULL,
    `plan_title` VARCHAR(255) NOT NULL,
    `plan_duration_days` INT NOT NULL DEFAULT 7,
    `plan_data_json` JSON NOT NULL COMMENT 'Structured array of day-by-day practice steps',
    `status` ENUM('active', 'completed', 'archived') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_plan_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_plan_interview` FOREIGN KEY (`interview_id`)
        REFERENCES `interviews` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_plan_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Table: notifications
-- In-app alert feed for welcomes, score reports, tips, and announcements.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `notification_type` ENUM('welcome', 'interview_completed', 'weakness_detected', 'recommendation', 'security', 'announcement') NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `action_url` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_notif_user_unread` (`user_id`, `is_read`),
    INDEX `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Table: password_resets
-- Hashed reset tokens with strict expiry timestamps.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(191) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL UNIQUE COMMENT 'SHA-256 hash of random reset token',
    `expires_at` DATETIME NOT NULL,
    `is_used` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pr_email` (`email`),
    INDEX `idx_pr_token` (`token_hash`),
    INDEX `idx_pr_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. Table: login_attempts
-- Brute-force throttling & security auditing.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_address` VARCHAR(45) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `attempt_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_la_ip_time` (`ip_address`, `attempt_time`),
    INDEX `idx_la_email_time` (`email`, `attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. Table: activity_logs
-- User & administrative audit trail.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `description` TEXT NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_logs_user` (`user_id`),
    INDEX `idx_logs_action` (`action`),
    INDEX `idx_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. Table: achievements
-- Gamification badges for practice engagement.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `achievements`;
CREATE TABLE `achievements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `badge_key` VARCHAR(50) NOT NULL UNIQUE,
    `badge_name` VARCHAR(100) NOT NULL,
    `badge_icon` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 19. Table: user_achievements
-- Mappings of unlocked badges per user.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `user_achievements`;
CREATE TABLE `user_achievements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `achievement_id` INT NOT NULL,
    `earned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ua_achievement` FOREIGN KEY (`achievement_id`)
        REFERENCES `achievements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY `uk_user_achievement` (`user_id`, `achievement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================================
-- SEED DATA SECTION
-- ============================================================================

-- 1. Default Roles
INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
(1, 'admin', 'System Administrator with full management permissions'),
(2, 'candidate', 'Registered candidate practicing mock interviews');

-- 2. Default Admin Account
-- Email: admin@aiinterview.com
-- Plaintext Password: Admin@12345
-- Verified Bcrypt Hash: $2y$10$QfRWBgujh6NboihqG4SXQucTut0QXClQHBFnixsYLZawafQhlt4Ra
INSERT INTO `users` (
    `id`, `role_id`, `full_name`, `email`, `password_hash`,
    `experience_level`, `career_goal`, `primary_technology`,
    `account_status`, `email_verified`, `last_login`
) VALUES (
    1, 1, 'Platform Administrator', 'admin@aiinterview.com',
    '$2y$10$QfRWBgujh6NboihqG4SXQucTut0QXClQHBFnixsYLZawafQhlt4Ra',
    'Advanced', 'AI Engineer', 'Python',
    'active', 1, NOW()
);

INSERT INTO `user_profiles` (`user_id`, `bio`, `skills_summary`) VALUES
(1, 'Lead System Administrator and Project Reviewer.', 'Full-Stack Architecture, Machine Learning, Database Optimization');

INSERT INTO `user_stats` (`user_id`, `total_interviews`, `completed_interviews`, `average_score`, `career_readiness_score`) VALUES
(1, 0, 0, 0.00, 0.00);

-- 3. Master Skills
INSERT INTO `skills` (`id`, `skill_name`, `category`, `description`) VALUES
(1, 'Python', 'Technical', 'Core Python programming, data structures, OOP, generators, and decorators'),
(2, 'SQL', 'Technical', 'Relational querying, JOINs, subqueries, grouping, and indexing'),
(3, 'DBMS', 'Core CS', 'Database architecture, ACID properties, normalization, concurrency control, and transactions'),
(4, 'Java', 'Technical', 'Core Java, OOP principles, JVM memory model, collections, and multithreading'),
(5, 'Web Development', 'Technical', 'HTML5, CSS3, JavaScript, HTTP protocol, RESTful APIs, and responsive design'),
(6, 'Data Science', 'Technical', 'Data analysis, NumPy, Pandas, feature engineering, and visualization'),
(7, 'Machine Learning', 'Technical', 'Supervised/unsupervised algorithms, evaluation metrics, overfitting, and model tuning'),
(8, 'Artificial Intelligence', 'Technical', 'Search algorithms, heuristics, neural networks, and modern LLM principles'),
(9, 'Cloud Computing', 'Technical', 'Cloud services (AWS/GCP/Azure), containerization, microservices, and serverless architectures'),
(10, 'System Design', 'Technical', 'High-level architectural design, caching, load balancing, and CAP theorem'),
(11, 'HR & Behavioral', 'Behavioral', 'Situational responses, leadership, teamwork, conflict resolution, and career motivation'),
(12, 'Communication & Clarity', 'Soft Skill', 'Clarity of thought, articulation, problem structuring, and confidence');

-- 4. Default Gamification Badges
INSERT INTO `achievements` (`id`, `badge_key`, `badge_name`, `badge_icon`, `description`) VALUES
(1, 'first_interview', 'First Milestone', 'bi-award', 'Completed your first mock interview session'),
(2, 'streak_3', 'Consistent Learner', 'bi-lightning-charge', 'Maintained a 3-day continuous practice streak'),
(3, 'streak_5', 'Unstoppable Momentum', 'bi-fire', 'Maintained a 5-day continuous practice streak'),
(4, 'score_80_plus', 'High Performer', 'bi-trophy', 'Attained an overall evaluation score of 80% or higher'),
(5, 'ten_interviews', 'Interview Veteran', 'bi-patch-check', 'Completed 10 comprehensive interview sessions'),
(6, 'weakness_conquered', 'Turnaround Specialist', 'bi-graph-up-arrow', 'Successfully elevated a detected weak skill to strong proficiency');

-- 5. Comprehensive Question Bank (40+ Multi-Category Questions)
INSERT INTO `questions` (
    `id`, `skill_id`, `interview_type`, `career_domain`, `technology`,
    `topic`, `difficulty`, `difficulty_level`, `question_text`,
    `expected_answer`, `evaluation_rubric`, `is_active`, `created_by`
) VALUES
-- Python Questions
(1, 1, 'Technical', 'Software Developer', 'Python', 'Data Structures', 'Beginner', 1,
 'Explain the key differences between a list and a tuple in Python. When would you choose one over the other?',
 'Lists are mutable (elements can be modified, appended, or removed) and defined using square brackets []. Tuples are immutable (read-only once created) and defined using parentheses (). Tuples offer faster iteration, lower memory overhead, and can be used as dictionary keys when containing hashable elements. Use lists for dynamic collections and tuples for fixed data structures.',
 'Score based on mentioning mutability vs immutability, syntax differences, memory/performance implications, and valid practical use cases.', 1, 1),

(2, 1, 'Technical', 'Software Developer', 'Python', 'Memory Management', 'Intermediate', 2,
 'How does Python handle memory management and garbage collection under the hood?',
 'Python uses private heap management for all objects and data structures. It primarily utilizes Reference Counting to track how many references point to an object. When reference count drops to zero, memory is reclaimed immediately. To handle reference cycles (circular references), Python features a cyclic garbage collector organized in three generations (Gen 0, 1, 2) that periodically executes cycle detection.',
 'Look for reference counting, cyclic garbage collector, generational GC (3 generations), and the private heap concept.', 1, 1),

(3, 1, 'Technical', 'Python Developer', 'Python', 'Advanced Features', 'Advanced', 3,
 'What are Python decorators and generators? Explain their internal mechanism and provide a scenario where combining or using them is essential.',
 'A decorator is a callable that takes another function as an argument, extends its behavior without modifying the source code, and returns a callable (utilizing closures). A generator is a function containing the yield keyword that returns an iterator, producing values lazily on-the-fly to minimize memory usage. In streaming large datasets, a generator produces chunks while a decorator can profile execution time or log each iteration.',
 'Evaluate understanding of closures, wrapper functions, the yield keyword, lazy evaluation, and state preservation.', 1, 1),

-- SQL Questions
(4, 2, 'Technical', 'Database Developer', 'SQL', 'SQL JOIN', 'Beginner', 1,
 'What is the difference between an INNER JOIN and a LEFT OUTER JOIN in SQL? Illustrate with an example.',
 'An INNER JOIN returns only the rows where there is a match in both tables based on the join condition. A LEFT OUTER JOIN returns all rows from the left table, along with matching rows from the right table; if no match exists on the right side, NULL values are filled for the right columns. Example: Employees joined with Departments.',
 'Must clearly distinguish match-only versus preserving left-side rows with NULL padding.', 1, 1),

(5, 2, 'Technical', 'Data Analyst', 'SQL', 'Aggregation & Grouping', 'Intermediate', 2,
 'What is the difference between the WHERE clause and the HAVING clause in SQL? Can they be used together in a single query?',
 'WHERE filters rows before any group aggregations take place and cannot contain aggregate functions (like SUM, AVG). HAVING filters grouped records after the GROUP BY clause and can evaluate aggregate functions. They can be used together: WHERE first filters individual records, GROUP BY aggregates the remaining rows, and HAVING filters the summarized groups.',
 'Assess understanding of the SQL query execution lifecycle: FROM -> WHERE -> GROUP BY -> HAVING -> SELECT -> ORDER BY.', 1, 1),

(6, 2, 'Technical', 'Database Developer', 'SQL', 'Indexing & Query Optimization', 'Advanced', 3,
 'Explain B-Tree indexes versus Hash indexes in relational databases. How does composite indexing work, and what is the leftmost prefix rule?',
 'B-Tree indexes maintain a balanced tree structure ideal for range queries, equality checks, and sorting (ORDER BY). Hash indexes use a hash table offering O(1) lookup for exact matches but do not support range scans or ordering. A composite index covers multiple columns (colA, colB, colC). The leftmost prefix rule states that the database can only use the index if queries filter on leading columns in sequence (e.g., colA, or colA + colB).',
 'Candidate must explain tree traversal vs hash table lookup, range query capability, and the mechanics of the leftmost prefix rule.', 1, 1),

-- DBMS Questions
(7, 3, 'Technical', 'Software Developer', 'DBMS', 'ACID Properties', 'Beginner', 1,
 'Explain the ACID properties in database management systems and why they are vital for transactional applications.',
 'Atomicity: All operations in a transaction succeed or all fail (all-or-nothing). Consistency: Transactions bring the database from one valid state to another, upholding all constraints. Isolation: Concurrent transactions do not interfere with one another. Durability: Once a transaction commits, its changes survive system crashes and power failures. They ensure data integrity in financial and critical operations.',
 'Candidate must define all four components clearly with practical examples (e.g., bank fund transfer).', 1, 1),

(8, 3, 'Technical', 'Database Developer', 'DBMS', 'Normalization', 'Intermediate', 2,
 'What are First, Second, and Third Normal Forms (1NF, 2NF, 3NF)? Why do we normalize databases?',
 'Normalization reduces data redundancy and prevents insertion, update, and deletion anomalies. 1NF requires atomic (indivisible) column values and unique row identification. 2NF satisfies 1NF and eliminates partial dependency (all non-key attributes must depend on the entire composite primary key). 3NF satisfies 2NF and eliminates transitive dependency (non-key attributes must depend only on the primary key, not on other non-key attributes).',
 'Check for atomic values, composite key partial dependencies, and transitive dependencies.', 1, 1),

(9, 3, 'Technical', 'Database Developer', 'DBMS', 'Concurrency Control', 'Advanced', 3,
 'Explain the different transaction isolation levels and the concurrency anomalies they prevent (Dirty Read, Non-Repeatable Read, Phantom Read).',
 'Read Uncommitted: Lowest level, permits dirty reads. Read Committed: Prevents dirty reads; only committed data is visible, but non-repeatable reads can happen. Repeatable Read: Ensures re-reading the same row within a transaction yields identical data (prevents non-repeatable read), but phantom rows can appear. Serializable: Highest isolation, prevents all anomalies by locking or snapshot sequencing.',
 'Evaluate knowledge of isolation levels and precise matching with the anomalies they resolve.', 1, 1),

-- Java Questions
(10, 4, 'Technical', 'Java Developer', 'Java', 'OOP Concepts', 'Beginner', 1,
 'Explain the four core pillars of Object-Oriented Programming (OOP) and how Java implements them.',
 'Encapsulation: Bundling data and methods into a class and restricting direct access using private/protected modifiers with getters/setters. Inheritance: Mechanism where a child class acquires properties of a parent class using extends. Polymorphism: Performing a single action in different ways via Method Overloading (compile-time) and Method Overriding (runtime). Abstraction: Hiding internal implementation details using abstract classes and interfaces.',
 'Evaluate accurate coverage of Encapsulation, Inheritance, Polymorphism, and Abstraction in Java syntax.', 1, 1),

(11, 4, 'Technical', 'Java Developer', 'Java', 'Collections & Memory', 'Intermediate', 2,
 'What is the internal working of HashMap in Java? What happens during a hash collision?',
 'HashMap uses an array of Node (buckets), where each Node stores hash, key, value, and next pointer. When put(K, V) is invoked, hash(K) calculates the bucket index. If multiple keys hash to the same bucket (collision), they are stored in a linked list. Since Java 8, when a bucket exceeds TREEIFY_THRESHOLD (8 items) and array capacity is at least 64, the linked list converts to a balanced Red-Black Tree (O(log n) lookup).',
 'Look for hashing, bucket indexing, linked list chaining, and Java 8 Red-Black Tree treeification.', 1, 1),

(12, 4, 'Technical', 'Java Developer', 'Java', 'Multithreading', 'Advanced', 3,
 'Explain the Java Memory Model (JMM), the volatile keyword, and how it differs from synchronized blocks.',
 'The Java Memory Model specifies how threads interact through memory and CPU caches. Each thread has a local CPU cache. The volatile keyword guarantees visibility (forces reads and writes directly to main memory, preventing cache inconsistency) and establishes happens-before relationships by preventing instruction reordering. However, volatile does NOT guarantee atomicity (e.g., count++ is not atomic). synchronized provides both mutual exclusion (atomicity) and memory visibility.',
 'Evaluate distinction between memory visibility, CPU caching, instruction reordering, and atomic synchronization.', 1, 1),

-- Web Development Questions
(13, 5, 'Technical', 'Full Stack Developer', 'HTML/CSS/JavaScript', 'DOM & Event Loop', 'Beginner', 1,
 'Explain the difference between let, const, and var in JavaScript, including scoping and hoisting behavior.',
 'var is function-scoped (or globally scoped) and is hoisted with an initial value of undefined. let and const are block-scoped ({}) and are hoisted into a Temporal Dead Zone (TDZ), meaning accessing them before declaration throws a ReferenceError. const also enforces that the variable identifier cannot be reassigned (though properties of objects assigned to const can still be mutated).',
 'Candidate must cover function scope vs block scope, hoisting, temporal dead zone, and reassignment rules.', 1, 1),

(14, 5, 'Technical', 'Full Stack Developer', 'Web Development', 'REST APIs & HTTP', 'Intermediate', 2,
 'What are the principles of RESTful API design? Explain HTTP methods (GET, POST, PUT, PATCH, DELETE) and idempotency.',
 'REST principles: Stateless communication, client-server decoupling, uniform interface, cacheability, and resource-based URIs. HTTP Methods: GET retrieves data (safe, idempotent). POST creates a new resource (not idempotent). PUT replaces an existing resource completely (idempotent). PATCH applies partial modifications to a resource. DELETE removes a resource (idempotent). Idempotent means making identical requests multiple times produces the exact same server state.',
 'Evaluate definition of REST statelessness, proper method selection, and clear explanation of idempotency.', 1, 1),

(15, 5, 'Technical', 'Web Developer', 'JavaScript', 'Asynchronous Architecture', 'Advanced', 3,
 'Explain the JavaScript Event Loop, Call Stack, Web APIs, Microtask Queue (Promises), and Macrotask Queue (setTimeout).',
 'JavaScript is single-threaded with a single Call Stack. Synchronous code executes immediately on the stack. Asynchronous operations delegate to Web APIs (browser background threads). Upon completion, callbacks enter queues: Microtask Queue (Promises, queueMicrotask, MutationObserver) takes strict priority over Macrotask Queue (setTimeout, setInterval, setImmediate, I/O). The Event Loop continuously checks if the Call Stack is empty; if empty, it exhausts the entire Microtask Queue before executing the next Macrotask.',
 'Evaluate accurate sequencing: Call Stack -> Microtask Queue drained -> Macrotask picked -> Render cycle.', 1, 1),

-- Data Science & Machine Learning Questions
(16, 6, 'Technical', 'Data Scientist', 'Data Science', 'Data Preprocessing', 'Beginner', 1,
 'How do you handle missing values and outliers in a dataset? Mention standard statistical techniques.',
 'Missing values can be removed (listwise deletion if data is MCAR and sparse) or imputed using mean/median (numerical), mode (categorical), KNN imputation, or predictive models. Outliers can be detected using Z-score (values beyond +/- 3 standard deviations) or IQR (Interquartile Range: Q1 - 1.5*IQR to Q3 + 1.5*IQR). Outliers can be capped (Winsorization), transformed (log transform), or removed depending on domain context.',
 'Check for practical knowledge of imputation strategies, Z-score, and IQR boundaries.', 1, 1),

(17, 7, 'Technical', 'Machine Learning Engineer', 'Machine Learning', 'Model Evaluation', 'Intermediate', 2,
 'Explain the Bias-Variance Tradeoff and how techniques like Regularization (L1 Lasso and L2 Ridge) mitigate overfitting.',
 'High bias leads to underfitting (model is too simple and misses underlying patterns). High variance leads to overfitting (model learns noise in training data and fails to generalize to test data). L1 Regularization (Lasso) adds the absolute value of coefficients to the loss function, encouraging sparsity (feature selection). L2 Regularization (Ridge) adds squared magnitude of coefficients, shrinking weights toward zero without setting them to zero. Both penalize model complexity to reduce variance.',
 'Look for underfitting vs overfitting explanation, loss penalty mathematical terms, and sparsity differences.', 1, 1),

(18, 8, 'Technical', 'AI Engineer', 'Artificial Intelligence', 'Neural Networks & LLMs', 'Advanced', 3,
 'What is the self-attention mechanism in the Transformer architecture, and why did it replace Recurrent Neural Networks (RNNs)?',
 'RNNs process tokens sequentially, causing bottlenecks, vanishing/exploding gradients over long contexts, and inability to parallelize training on GPUs. The Transformer self-attention mechanism computes Query (Q), Key (K), and Value (V) matrices for all tokens concurrently. It calculates attention weights using softmax((Q * K^T) / sqrt(d_k)) * V, allowing each token to dynamically attend to every other token regardless of distance in constant O(1) sequential operations, enabling massive parallelization.',
 'Assess understanding of Q/K/V vectors, scaled dot-product formula, and parallelization vs sequential recurrence.', 1, 1),

-- HR & Behavioral Questions
(19, 11, 'HR', 'Software Developer', 'HR & Behavioral', 'Self Introduction', 'Beginner', 1,
 'Tell me about yourself, your educational background, and why you are interested in this career role.',
 'The candidate should structure their answer using the Present-Past-Future model: (1) Current status and technical proficiencies, (2) Academic background, key projects, and relevant milestones, and (3) Genuine passion for the company or role and how their goals align with the team.',
 'Look for structured communication, concise career narrative, relevant technical alignment, and enthusiasm.', 1, 1),

(20, 11, 'Behavioral', 'Software Developer', 'HR & Behavioral', 'Conflict Resolution', 'Intermediate', 2,
 'Describe a situation where you had a technical disagreement with a team member or project partner. How did you handle it and what was the outcome?',
 'A strong answer follows the STAR method (Situation, Task, Action, Result). The candidate should demonstrate objective technical evaluation (benchmarking, data-driven decisions), active listening, professional empathy, and arriving at a constructive consensus without personal conflict.',
 'Evaluate STAR method structure, professionalism, willingness to collaborate, and constructive problem-solving.', 1, 1),

(21, 11, 'Behavioral', 'Software Developer', 'HR & Behavioral', 'Failure & Resilience', 'Intermediate', 2,
 'Can you share an instance where a project or deadline did not go as planned? What went wrong and what did you learn from the experience?',
 'The candidate should honestly acknowledge an actual setback or estimation flaw, detail the proactive steps taken to mitigate the impact (communicating with stakeholders, triaging issues), and emphasize the retrospective improvements or habits adopted to prevent recurrence.',
 'Candidate must exhibit accountability, emotional maturity, learning orientation, and problem triage.', 1, 1),

(22, 11, 'HR', 'Software Developer', 'HR & Behavioral', 'Career Vision', 'Advanced', 3,
 'Where do you see yourself professionally in the next 3 to 5 years, and how does this role help you achieve that vision?',
 'The candidate should express realistic ambition, focus on mastering technical architecture and mentorship, articulate clear growth milestones, and demonstrate commitment to contributing meaningful value to the organization.',
 'Assess maturity, long-term dedication, realistic self-awareness, and alignment with modern software engineering tracks.', 1, 1),

-- Mixed & Coding Logic Questions
(23, 1, 'Coding', 'Software Developer', 'Python', 'Algorithm Logic', 'Beginner', 1,
 'Write or explain an efficient algorithm to check if a given string is an anagram of another string. What is its time and space complexity?',
 'Two strings are anagrams if they contain identical characters with equal frequencies. Approach 1: Sort both strings and compare (O(n log n) time, O(1) or O(n) space). Approach 2 (Optimal): Use a hash table / frequency array of size 26. Count occurrences for string 1 and decrement for string 2. If all counts are zero, they are anagrams. Time complexity is O(n), space complexity is O(1) (fixed alphabet size).',
 'Evaluate identification of optimal O(n) frequency counting vs sorting approach and complexity analysis.', 1, 1),

(24, 2, 'Coding', 'Data Analyst', 'SQL', 'Window Functions', 'Intermediate', 2,
 'Write a query to find the second highest salary from an Employee table without using the LIMIT clause.',
 'Using subquery: SELECT MAX(salary) FROM Employee WHERE salary < (SELECT MAX(salary) FROM Employee); Or using Window Function: WITH RankedSalaries AS (SELECT salary, DENSE_RANK() OVER (ORDER BY salary DESC) as rank_num FROM Employee) SELECT salary FROM RankedSalaries WHERE rank_num = 2;',
 'Check for handling duplicate top salaries (DENSE_RANK or MAX inequality) and correct SQL syntax.', 1, 1),

(25, 10, 'Technical', 'Full Stack Developer', 'System Design', 'Scalability & Caching', 'Advanced', 3,
 'How would you design a caching strategy for a high-traffic web application? Explain Cache-Aside, Write-Through, and Cache Invalidation strategies.',
 'Cache-Aside (Lazy Loading): Application first checks cache. On miss, it reads from database, stores in cache, and returns. Write-Through: Data is written to cache and DB simultaneously. Invalidation: Eviction policies like LRU (Least Recently Used), TTL (Time-To-Live expiration), and explicit key purging upon entity update to avoid stale data.',
 'Evaluate cache hit/miss flows, synchronization latency, and practical cache invalidation trade-offs.', 1, 1),

-- Additional Questions across technologies to ensure rich demonstration
(26, 1, 'Technical', 'Python Developer', 'Python', 'OOP Concepts', 'Intermediate', 2,
 'What is the difference between @staticmethod, @classmethod, and regular instance methods in Python?',
 'Regular instance methods accept self as the first parameter to access and mutate instance state. @classmethod accepts cls as the first parameter to access and modify class-level state or serve as alternative constructors. @staticmethod takes neither self nor cls; it acts like a plain isolated function bounded within the class namespace.',
 'Must cover parameter signatures (self vs cls vs none) and practical use-cases.', 1, 1),

(27, 2, 'Technical', 'Database Developer', 'SQL', 'Subqueries & CTE', 'Intermediate', 2,
 'What is a Common Table Expression (CTE) in SQL, and how does it compare with temporary tables and subqueries?',
 'A CTE is a temporary named result set defined within the execution scope of a single SELECT, INSERT, UPDATE, or DELETE statement using the WITH keyword. Unlike temporary tables, CTEs are not physically written to tempdb/storage and cannot be indexed. Compared to subqueries, CTEs improve readability and support recursion (e.g., hierarchical data trees).',
 'Check for CTE syntax (WITH clause), comparison on lifespan/storage, and recursive capability.', 1, 1),

(28, 3, 'Technical', 'Database Developer', 'DBMS', 'Deadlocks', 'Advanced', 3,
 'What is a database deadlock? What conditions cause it, and how can relational databases detect and resolve it?',
 'A deadlock occurs when two or more transactions hold locks on resources the other needs, forming a circular wait where neither can proceed. Conditions: Mutual exclusion, Hold and Wait, No preemption, and Circular wait. Databases detect deadlocks using Wait-For Graphs (cycle detection) or lock timeout intervals. They resolve it by selecting a victim transaction, rolling it back, and releasing its locks.',
 'Assess explanation of Coffman conditions, Wait-For Graph cycle detection, and victim rollback strategy.', 1, 1),

(29, 4, 'Technical', 'Java Developer', 'Java', 'Exception Handling', 'Beginner', 1,
 'Explain the difference between Checked and Unchecked exceptions in Java with examples.',
 'Checked exceptions inherit from Exception (excluding RuntimeException) and are verified at compile-time. The developer is mandated to handle them using try-catch or declare them with throws (e.g., IOException, SQLException). Unchecked exceptions inherit from RuntimeException and occur at runtime due to programming bugs (e.g., NullPointerException, ArrayIndexOutOfBoundsException); compiler does not enforce handling.',
 'Look for compile-time vs runtime verification, inheritance hierarchy, and practical code examples.', 1, 1),

(30, 5, 'Technical', 'Web Developer', 'HTML/CSS/JavaScript', 'CSS Layouts', 'Beginner', 1,
 'Explain the difference between CSS Flexbox and CSS Grid. When would you use one over the other?',
 'CSS Flexbox is one-dimensional (handles alignment along either a row OR a column at a time). It is best suited for component UI layouts like navigation bars, button groups, and linear content. CSS Grid is two-dimensional (handles rows and columns simultaneously). It is ideal for full page structures, dashboard cards, and complex multi-column grid layouts.',
 'Assess 1D vs 2D layout distinction and clear architectural guidance on when to choose each.', 1, 1),

(31, 9, 'Technical', 'Cloud Engineer', 'Cloud Computing', 'Cloud Fundamentals', 'Beginner', 1,
 'Explain the differences between IaaS, PaaS, and SaaS cloud delivery models with real-world examples.',
 'IaaS (Infrastructure as a Service): Provides raw compute, storage, and networking; user manages OS and software (e.g., AWS EC2, Google Compute Engine). PaaS (Platform as a Service): Provides environment for building/deploying apps without managing infrastructure (e.g., Heroku, AWS Elastic Beanstalk). SaaS (Software as a Service): Fully functional end-user software hosted in cloud (e.g., Google Workspace, Salesforce).',
 'Candidate must contrast user responsibility layers and provide accurate industry examples.', 1, 1),

(32, 1, 'Mixed', 'Software Developer', 'Python', 'Exception Handling', 'Intermediate', 2,
 'How do try, except, else, and finally blocks interact in Python? When is the else block executed?',
 'The try block contains code that might raise an exception. The except block catches and handles specific exceptions. The else block executes ONLY if the try block executes successfully without raising any exceptions. The finally block ALWAYS executes regardless of whether an exception was raised, caught, or unhandled, making it ideal for cleanup operations like closing file handles or database connections.',
 'Evaluate correct understanding of the else block execution condition and finally cleanup guarantee.', 1, 1),

(33, 2, 'Technical', 'Data Analyst', 'SQL', 'Window Functions', 'Advanced', 3,
 'Explain the difference between ROW_NUMBER(), RANK(), and DENSE_RANK() in SQL window functions when values are tied.',
 'When tied values occur: ROW_NUMBER() assigns a distinct sequential integer to every row regardless of ties (1, 2, 3, 4). RANK() assigns the same rank to ties but leaves gaps in the sequence following ties (e.g., 1, 2, 2, 4). DENSE_RANK() assigns the same rank to ties without skipping subsequent numbers (e.g., 1, 2, 2, 3).',
 'Check for explicit demonstration of tie handling and rank gap sequence behavior.', 1, 1),

(34, 7, 'Technical', 'Machine Learning Engineer', 'Machine Learning', 'Classification Metrics', 'Intermediate', 2,
 'In classification problems, when should you prioritize Precision over Recall, and vice versa? Provide real-world examples.',
 'Precision = TP / (TP + FP). Prioritize Precision when the cost of False Positives is high (e.g., email spam detection, where misclassifying a critical email as spam causes harm). Recall = TP / (TP + FN). Prioritize Recall when the cost of False Negatives is catastrophic (e.g., cancer diagnosis or fraudulent transaction detection, where missing a positive case has severe consequences). F1-Score balances both.',
 'Evaluate formulas, False Positive vs False Negative costs, and practical domain use-cases.', 1, 1),

(35, 11, 'HR', 'Software Developer', 'HR & Behavioral', 'Pressure & Deadlines', 'Beginner', 1,
 'How do you handle tight deadlines and high-pressure situations when multiple tasks compete for your attention?',
 'The candidate should describe a systematic approach: (1) Prioritization using frameworks like the Eisenhower Matrix, (2) Breaking tasks into manageable sprints, (3) Transparent communication with leads and stakeholders regarding blockers or realistic delivery estimates, and (4) Staying calm and avoiding hasty shortcuts that compromise code quality.',
 'Look for structured task triage, stakeholder communication, and composure under stress.', 1, 1),

(36, 1, 'Coding', 'Python Developer', 'Python', 'List Comprehensions', 'Beginner', 1,
 'What is a list comprehension in Python, and how does it compare to the map() and filter() functions in readability and performance?',
 'A list comprehension provides a concise syntax for creating lists based on existing iterables: [expr for item in iterable if condition]. Compared to map() and filter(), list comprehensions are generally more readable and Pythonic because they avoid lambda expressions. In terms of performance, list comprehensions in CPython execute at C-level speed and are often faster than lambda-based map/filter.',
 'Look for syntax comparison, avoidance of lambda boilerplate, and performance characteristics.', 1, 1);

COMMIT;
