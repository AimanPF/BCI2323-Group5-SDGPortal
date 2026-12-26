<?php
$configPath = __DIR__ . '/../config/api_config.php';
if (file_exists($configPath)) {
    require_once $configPath;
}

function fetchPickupForecast(string $city = 'Pekan,MY'): array {
    $apiKey = defined('OPENWEATHER_API_KEY') ? trim(OPENWEATHER_API_KEY) : '';
    if ($apiKey === '' || $apiKey === 'YOUR_OPENWEATHERMAP_API_KEY_HERE') {
        return [
            'success' => false,
            'message' => 'Weather API key not configured in config/api_config.php (Fallback mode active).'
        ];
    }

    $url = "https://api.openweathermap.org/data/2.5/forecast?q=" . urlencode($city) . "&units=metric&appid=" . urlencode($apiKey);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return [
            'success' => false,
            'message' => 'External Weather API unreachable (HTTP ' . $httpCode . ($curlErr ? ": $curlErr" : '') . ').'
        ];
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !isset($data['list'])) {
        return [
            'success' => false,
            'message' => 'Invalid JSON format received from Weather API.'
        ];
    }

    $daily = [];
    foreach ($data['list'] as $entry) {
        if (strpos($entry['dt_txt'], '12:00:00') !== false) {
            $daily[] = [
                'date' => date('D, d M', strtotime($entry['dt_txt'])),
                'temp' => round($entry['main']['temp']) . '°C',
                'desc' => ucfirst($entry['weather'][0]['description'])
            ];
        }
    }

    return ['success' => true, 'city' => $city, 'forecast' => array_slice($daily, 0, 4)];
}
