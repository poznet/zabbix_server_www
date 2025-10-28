<?php
// Prosty skrypt PHP do monitorowania podstawowych parametrów serwera bez dostępu roota.
// Dane wyjściowe są w formacie JSON, przeznaczone dla Zabbix HTTP Agent.

// --- Konfiguracja ---
// Ustaw tutaj swój sekretny token. Musi on być zgodny z tokenem w konfiguracji hosta w Zabbix.
$secretToken = 'your password';
// -------------------

header('Content-Type: application/json');

// Prosta autoryzacja tokenem
if (!isset($_GET['token']) || $_GET['token'] !== $secretToken) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden - Invalid or missing token']);
    exit;
}

// Funkcja do odczytu uptime z /proc/uptime
function getUptime() {
    if (@is_readable('/proc/uptime')) {
        $uptime_str = file_get_contents('/proc/uptime');
        $uptime_secs = (float)explode(' ', $uptime_str)[0];
        return round($uptime_secs, 0);
    }
    return null;
}

// Funkcja do odczytu informacji o pamięci z /proc/meminfo
function getMemoryInfo() {
    $meminfo = [];
    if (@is_readable('/proc/meminfo')) {
        $meminfo_lines = file('/proc/meminfo', FILE_IGNORE_NEW_LINES);
        foreach ($meminfo_lines as $line) {
            list($key, $val) = explode(':', $line, 2);
            // Pobieramy tylko wartości liczbowe w kB
            $meminfo[trim($key)] = (int)trim($val);
        }

        // Zwracamy tylko interesujące nas wartości
        return [
            'total_kb' => $meminfo['MemTotal'] ?? null,
            'free_kb' => $meminfo['MemFree'] ?? null,
            'available_kb' => $meminfo['MemAvailable'] ?? null, // Najbardziej użyteczna wartość
            'buffers_kb' => $meminfo['Buffers'] ?? null,
            'cached_kb' => $meminfo['Cached'] ?? null,
        ];
    }
    return null;
}

// Zbieranie danych

// Ustalanie ścieżki do monitorowania dysku. Domyślnie '.' (bieżący katalog),
// aby uniknąć problemów z 'openbasedir' przy użyciu '/'.
// Ścieżkę można nadpisać, podając parametr ?disk_path=/sciezka/do/katalogu
$diskPath = isset($_GET['disk_path']) ? $_GET['disk_path'] : '.';

// Użyj @, aby stłumić błędy, jeśli ścieżka jest nieprawidłowa (np. z powodu openbasedir)
$diskTotal = @disk_total_space($diskPath);
$diskFree = @disk_free_space($diskPath);

$data = [
    'hostname' => gethostname(),
    'os' => php_uname('s') . ' ' . php_uname('r'),
    'php_version' => phpversion(),
    'disk' => [
        'path' => $diskPath,
        'total_bytes' => $diskTotal,
        'free_bytes' => $diskFree,
        'used_bytes' => ($diskTotal !== false && $diskFree !== false) ? $diskTotal - $diskFree : null,
        'usage_percent' => ($diskTotal > 0) ? round((1 - $diskFree / $diskTotal) * 100, 2) : 0
    ],
    'load_avg' => sys_getloadavg(),
    'uptime_seconds' => getUptime(),
    'memory' => getMemoryInfo(),
];

echo json_encode($data, JSON_PRETTY_PRINT);
