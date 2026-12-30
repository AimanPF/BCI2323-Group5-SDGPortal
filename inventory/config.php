<?php
declare(strict_types=1);

// Database settings (update according to your hosting credentials)
define('DB_HOST', 'localhost');
define('DB_NAME', 'bci2323_group5_sdg');
define('DB_USER', 'root');
define('DB_PASS', '');

// OpenWeatherMap API settings (prefer environment variables in production)
require_once __DIR__ . '/../config/api_config.php';
define('WEATHER_API_KEY', defined('OPENWEATHER_API_KEY') ? OPENWEATHER_API_KEY : '');
define('WEATHER_CITY', 'Pekan,MY');
define('WEATHER_UNITS', 'metric');

function getDbConnection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    return $conn;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}