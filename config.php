<?php
// Ключ берётся бесплатно на https://rawg.io/apidocs
if (!defined('RAWG_KEY')) {
    define('RAWG_KEY', '70edaef89899495abf92dd4f5c397e08');
}

// Для локальной разработки на Windows: если в тексте ошибки есть
// "SSL certificate problem", оставьте true. На настоящем хостинге поставьте false.
if (!defined('RAWG_INSECURE_SSL')) {
    define('RAWG_INSECURE_SSL', true);
}

$GLOBALS['rawg_error'] = '';

if (!function_exists('rawg')) {
function rawg(string $path, array $q = []): ?array {
    $q['key'] = RAWG_KEY;
    $url = 'https://api.rawg.io/api/' . $path . '?' . http_build_query($q, '', '&');
    $GLOBALS['rawg_error'] = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'GameLib/1.0',
            CURLOPT_SSL_VERIFYPEER => !RAWG_INSECURE_SSL,
            CURLOPT_SSL_VERIFYHOST => RAWG_INSECURE_SSL ? 0 : 2,
        ]);
        $r = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($r === false) $GLOBALS['rawg_error'] = 'cURL: ' . curl_error($ch);
        elseif ($code >= 400) { $GLOBALS['rawg_error'] = "HTTP $code: " . substr($r, 0, 200); $r = false; }
    } elseif (!extension_loaded('openssl')) {
        $GLOBALS['rawg_error'] = 'в PHP выключены расширения curl и openssl. Откройте php.ini, уберите «;» перед extension=curl и extension=openssl и перезапустите php -S';
        return null;
    } else {
        $ctx = stream_context_create([
            'http' => ['timeout' => 15, 'header' => "User-Agent: GameLib/1.0\r\n", 'ignore_errors' => true],
            'ssl'  => ['verify_peer' => !RAWG_INSECURE_SSL, 'verify_peer_name' => !RAWG_INSECURE_SSL],
        ]);
        $r = @file_get_contents($url, false, $ctx);
        if ($r === false) $GLOBALS['rawg_error'] = 'file_get_contents: ' . (error_get_last()['message'] ?? 'неизвестная ошибка (включите расширение openssl или curl в php.ini)');
    }
    return $r ? json_decode($r, true) : null;
}

}

if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
}
