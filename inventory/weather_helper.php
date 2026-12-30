<?php
declare(strict_types=1);

function fetchWeatherAdvisory(string $city, string $apiKey, string $units = 'metric'): array
{
    $cacheFile = sys_get_temp_dir() . '/weather_' . md5($city . '_' . $units) . '.json';
    $cacheTtl = 600; // 10 minutes

    if ($apiKey === '' || $apiKey === 'YOUR_OPENWEATHERMAP_API_KEY') {
        return [
            'ok' => false,
            'level' => 'warning',
            'message' => 'Weather API key is not configured. Outdoor pickup and delivery activities require manual monitoring.'
        ];
    }

    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && isset($cached['main'], $cached['weather'][0])) {
            return buildAdvisoryFromPayload($cached, true);
        }
    }

    $url = sprintf(
        'https://api.openweathermap.org/data/2.5/weather?q=%s&appid=%s&units=%s&lang=en',
        rawurlencode($city),
        rawurlencode($apiKey),
        rawurlencode($units)
    );

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 6,
            'ignore_errors' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    if ($raw === false) {
        return fallbackWithCache($cacheFile, 'Failed to connect to the OpenWeatherMap API service.');
    }

    $statusCode = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
        $statusCode = (int) $matches[1];
    }

    $data = json_decode($raw, true);
    if ($statusCode !== 200 || !is_array($data) || !isset($data['main'], $data['weather'][0])) {
        $apiMessage = is_array($data) && isset($data['message']) ? (string) $data['message'] : 'Invalid API response.';
        return fallbackWithCache($cacheFile, "Weather API error ({$statusCode}): {$apiMessage}");
    }

    @file_put_contents($cacheFile, $raw);

    return buildAdvisoryFromPayload($data, false);
}

function fallbackWithCache(string $cacheFile, string $reason): array
{
    if (is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && isset($cached['main'], $cached['weather'][0])) {
            $advisory = buildAdvisoryFromPayload($cached, true);
            $advisory['message'] .= " ({$reason} - displaying last cached data.)";
            return $advisory;
        }
    }

    return [
        'ok' => false,
        'level' => 'warning',
        'message' => "Weather advisory is currently unavailable. {$reason} Please check local forecasts before dispatch."
    ];
}

function buildAdvisoryFromPayload(array $data, bool $fromCache): array
{
    $temp = (float) ($data['main']['temp'] ?? 0);
    $humidity = (int) ($data['main']['humidity'] ?? 0);
    $windSpeed = (float) ($data['wind']['speed'] ?? 0); // m/s
    $conditionMain = (string) ($data['weather'][0]['main'] ?? '');
    $description = (string) ($data['weather'][0]['description'] ?? '');
    $cityName = (string) ($data['name'] ?? WEATHER_CITY);

    $isHazardous = in_array($conditionMain, ['Thunderstorm', 'Squall', 'Tornado'], true)
        || $windSpeed >= 10.8;
    $isCaution = in_array($conditionMain, ['Rain', 'Drizzle', 'Mist', 'Fog', 'Haze'], true)
        || $temp >= 35.0
        || ($windSpeed >= 6.0 && $windSpeed < 10.8);

    if ($isHazardous) {
        $level = 'danger';
        $advisory = 'HIGH ALERT: Defer outdoor donation pickups and deliveries (storm or strong winds).';
    } elseif ($isCaution) {
        $level = 'warning';
        $advisory = 'CAUTION: Use waterproof covers/canopies and ensure volunteer hydration.';
    } else {
        $level = 'ok';
        $advisory = 'SAFE: Weather conditions are suitable for outdoor donation handling.';
    }

    $cacheNote = $fromCache ? ' [Cached]' : '';

    return [
        'ok' => true,
        'level' => $level,
        'message' => sprintf(
            '%s%s - %.1f°C, %s, humidity %d%%, wind %.1f m/s. %s',
            $cityName,
            $cacheNote,
            $temp,
            $description,
            $humidity,
            $windSpeed,
            $advisory
        ),
    ];
}