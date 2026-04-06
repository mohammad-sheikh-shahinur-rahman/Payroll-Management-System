-- Migration: Add system_notifications table
-- Version: 3
-- Date: 2025-01-XX

CREATE TABLE IF NOT EXISTS `system_notifications` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(100) NOT NULL,
    `message` text NOT NULL,
    `type` enum('announcement','reminder','update','alert') NOT NULL DEFAULT 'announcement',
    `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
    `target_users` enum('all','active','admin') NOT NULL DEFAULT 'all',
    `created_by` int(11) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_created_by` (`created_by`),
    KEY `idx_type` (`type`),
    KEY `idx_priority` (`priority`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_notifications_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add some sample notifications
INSERT INTO `system_notifications` (`title`, `message`, `type`, `priority`, `target_users`, `created_by`) VALUES
('Welcome to Payroll System', 'Welcome to our new payroll management system. Please update your profile information.', 'announcement', 'medium', 'all', 1),
('System Maintenance', 'Scheduled maintenance will occur on Sunday at 2 AM. System will be unavailable for 1 hour.', 'alert', 'high', 'all', 1),
('Salary Slip Available', 'Salary slips for the current month are now available. Please check your dashboard.', 'reminder', 'medium', 'active', 1);

-- Update migration version
INSERT INTO `migrations` (`version`, `migration_name`, `executed_at`) 
VALUES (3, '003_system_notifications', NOW())
ON DUPLICATE KEY UPDATE `executed_at` = NOW();
