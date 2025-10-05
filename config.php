<?php
// config.php - central configuration for database and common helpers

// Start session for captcha and flash messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection settings - change as per your local MySQL setup
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'password'); // set your root password if any
define('DB_NAME', 'animal_db');

// Absolute paths
$projectRoot = __DIR__;
define('UPLOAD_DIR', $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('VISIT_COUNTER_FILE', $projectRoot . DIRECTORY_SEPARATOR . 'visits.txt');

// Create uploads directory if it doesn't exist
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Ensure visit counter file exists
if (!file_exists(VISIT_COUNTER_FILE)) {
    file_put_contents(VISIT_COUNTER_FILE, '0');
}

// Establish MySQLi connection
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_errno) {
    die('Failed to connect to MySQL: ' . $mysqli->connect_error);
}

// Utility: sanitize output for HTML
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Utility: get all categories (for selects/radios)
function getCategories(): array {
    return ['herbivores', 'omnivores', 'carnivores'];
}

// Utility: get all life expectancy options
function getLifeExpectancyOptions(): array {
    return ['0-1 year', '1-5 years', '5-10 years', '10+ years'];
}

// Utility: increment visitor counter with file locking
function incrementVisitorCount(): int {
    $file = VISIT_COUNTER_FILE;
    $fp = fopen($file, 'c+');
    if (!$fp) {
        return 0;
    }
    // Exclusive lock to avoid race conditions
    flock($fp, LOCK_EX);
    $count = (int)trim(stream_get_contents($fp));
    if (!is_int($count)) {
        $count = 0;
    }
    $count++;
    // Rewind and write updated count
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, (string)$count);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $count;
}

// Utility: simple redirect and exit
function redirect(string $location): void {
    header('Location: ' . $location);
    exit;
}

?>


