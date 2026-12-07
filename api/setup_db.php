<?php
// TEMPORARY - one-time import into the CURRENT database. DELETE after use.
// Open /api/setup_db.php?run=1
header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/_db.php';   // gives $pdo (staging DB)

$exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if ($exists) { echo "Table 'users' already exists. Nothing to do.\n"; exit; }
if (($_GET['run'] ?? '') !== '1') { echo "Add ?run=1 to the URL to import.\n"; exit; }

$sql = <<<'EOSQL'
-- 1. ZONES TABLE
CREATE TABLE `zones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_zones_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2. USERS TABLE
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('resident', 'collection_crew', 'environment_office')
    NOT NULL DEFAULT 'resident',
  `zone_id` INT UNSIGNED NULL
    COMMENT 'Assigned zone for residents and collection crew; NULL for environment office',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_zone_id` (`zone_id`),
  CONSTRAINT `fk_users_zone`
    FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. COLLECTION SCHEDULES TABLE
CREATE TABLE `collection_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `zone_id` INT UNSIGNED NOT NULL,
  `garbage_type` VARCHAR(100) NOT NULL
    COMMENT 'e.g., Biodegradable, Non-Biodegradable, Recyclable, Residual',
  `collection_day` ENUM(
    'Monday', 'Tuesday', 'Wednesday', 'Thursday',
    'Friday', 'Saturday', 'Sunday'
  ) NOT NULL,
  `collection_status` ENUM('Pending', 'In Progress', 'Completed')
    NOT NULL DEFAULT 'Pending'
    COMMENT 'Updated by Collection Crew for assigned zones',
  `status_updated_by` INT UNSIGNED NULL
    COMMENT 'User ID of the Collection Crew member who updated status',
  `status_updated_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_schedules_zone_id` (`zone_id`),
  KEY `idx_schedules_day` (`collection_day`),
  KEY `idx_schedules_updated_by` (`status_updated_by`),
  CONSTRAINT `fk_schedules_zone`
    FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_schedules_updated_by`
    FOREIGN KEY (`status_updated_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 4. MISSED PICKUP REPORTS TABLE
CREATE TABLE `missed_pickup_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `zone_id` INT UNSIGNED NOT NULL,
  `resident_id` INT UNSIGNED NOT NULL,
  `assigned_crew_id` INT UNSIGNED NULL
    COMMENT 'Collection Crew member assigned to handle this report',
  `assigned_by` INT UNSIGNED NULL
    COMMENT 'User ID of the Environment Office staff who assigned the report',
  `assigned_at` TIMESTAMP NULL DEFAULT NULL,
  `status` ENUM('Open', 'Assigned', 'In Progress', 'Resolved')
    NOT NULL DEFAULT 'Open'
    COMMENT 'Report workflow: Open, Assigned, In Progress, Resolved',
  `report_date` DATE NOT NULL,
  `resolved_by` INT UNSIGNED NULL
    COMMENT 'User ID of the Collection Crew member who resolved the report',
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reports_zone_id` (`zone_id`),
  KEY `idx_reports_resident_id` (`resident_id`),
  KEY `idx_reports_assigned_crew_id` (`assigned_crew_id`),
  KEY `idx_reports_assigned_by` (`assigned_by`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_resolved_by` (`resolved_by`),
  CONSTRAINT `fk_reports_zone`
    FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_reports_resident`
    FOREIGN KEY (`resident_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_reports_assigned_crew`
    FOREIGN KEY (`assigned_crew_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT `fk_reports_assigned_by`
    FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT `fk_reports_resolved_by`
    FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 5. SAMPLE ZONES
INSERT INTO `zones` (`id`, `name`, `description`) VALUES
  (1, 'Zone 1 - Carmen Proper',
   'Residential and commercial streets around Carmen market'),
  (2, 'Zone 2 - Nazareth',
   'Subdivisions and inner residential roads in Nazareth'),
  (3, 'Zone 3 - Lapasan',
   'Coastal and highway corridor in Lapasan');


-- 6. SAMPLE USERS
-- All sample accounts use the password: password
INSERT INTO `users`
  (`id`, `full_name`, `email`, `password_hash`, `role`, `zone_id`)
VALUES
  (1, 'Maria Santos', 'resident.z1@example.com',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'resident', 1),

  (2, 'Juan Dela Cruz', 'crew.z1@example.com',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'collection_crew', 1),

  (3, 'Elena Reyes', 'env.office@example.com',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'environment_office', NULL),

  (4, 'Carlos Mendoza', 'resident.z2@example.com',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'resident', 2),

  (5, 'Pedro Ramos', 'crew.z2@example.com',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'collection_crew', 2);


-- 7. SAMPLE COLLECTION SCHEDULES
INSERT INTO `collection_schedules` (
  `id`, `zone_id`, `garbage_type`, `collection_day`,
  `collection_status`, `status_updated_by`, `status_updated_at`
) VALUES
  (1, 1, 'Biodegradable', 'Monday',
   'Completed', 2, '2026-11-23 08:30:00'),

  (2, 1, 'Recyclable', 'Thursday',
   'Pending', NULL, NULL),

  -- Correct: Pedro Ramos (ID 5) is the Zone 2 Collection Crew.
  (3, 2, 'Residual', 'Wednesday',
   'Completed', 5, '2026-11-25 10:15:00');


-- 8. SAMPLE MISSED PICKUP REPORTS
INSERT INTO `missed_pickup_reports` (
  `id`, `zone_id`, `resident_id`, `status`,
  `report_date`, `resolved_by`, `resolved_at`
) VALUES
  (1, 1, 1, 'Open',
   '2026-11-24', NULL, NULL),

  (2, 1, 1, 'Resolved',
   '2026-11-18', 3, '2026-11-19 14:00:00'),

  -- Correct: Carlos Mendoza (ID 4) belongs to Zone 2.
  (3, 2, 4, 'Open',
   '2026-11-25', NULL, NULL),

  -- Correct: Elena Reyes (ID 3) is Environment Office.
  (4, 1, 1, 'Resolved',
   '2026-11-20', 3, '2026-11-21 09:00:00');
EOSQL;

$ran = 0;
foreach (preg_split('/;[ \t]*\r?\n/', $sql) as $st) {
    $st = trim($st);
    if ($st === '') continue;
    try { $pdo->exec($st); $ran++; }
    catch (Throwable $e) {
        echo "FAILED: " . $e->getMessage() . "\n--- statement ---\n" . substr($st, 0, 200) . "\n";
        exit;
    }
}
echo "Done. $ran statements ran.\n";
echo "Tables: " . implode(', ', $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN)) . "\n";
echo "Users: " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . "\n";
