<?php
/**
 * Database Configuration – XAMPP/MariaDB
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'feedback_system');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'DB connection failed: ' . $conn->connect_error]));
}
$conn->set_charset('utf8mb4');

function ensureRequiredTablesExist(mysqli $conn): void {
    $tables = [
        'categories' => "CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `icon` VARCHAR(10) DEFAULT '📂',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
        'profanity_list' => "CREATE TABLE IF NOT EXISTS `profanity_list` (
  `word_id` INT(11) NOT NULL AUTO_INCREMENT,
  `word` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`word_id`),
  UNIQUE KEY `word` (`word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ];

    foreach ($tables as $table => $sql) {
        $tableExists = $conn->query("SHOW TABLES LIKE '$table'");
        if ($tableExists && $tableExists->num_rows === 0) {
            $conn->query($sql);
            if ($conn->error) {
                die(json_encode(['success' => false, 'message' => 'Failed to create missing table ' . $table . ': ' . $conn->error]));
            }
            if ($table === 'categories') {
                $conn->query("INSERT IGNORE INTO categories (name, icon) VALUES
                    ('Academics','📚'),
                    ('Facilities','🏛️'),
                    ('Cafeteria','🍽️'),
                    ('Events','🎉'),
                    ('Library','📖'),
                    ('IT Support','💻'),
                    ('Parking','🚗'),
                    ('Dormitory','🏠'),
                    ('Student Services','🎓'),
                    ('General','💬')");
            }
            if ($table === 'profanity_list') {
                $conn->query("INSERT IGNORE INTO profanity_list (word) VALUES ('badword1'),('badword2')");
            }
        }
    }
}

ensureRequiredTablesExist($conn);
?>