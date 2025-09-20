<?php

/**
 * Function for get pure html or log message if error
 *
 * @param string $url
 * @return string|null
 */
function fetchHtml(string $url): ?string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 6.2; WOW64; rv:17.0) Gecko/20100101 Firefox/17.0',
    ]);

    $html = curl_exec($ch);

    if (curl_errno($ch)) {
        error_log("cURL error for $url: " . curl_error($ch) . PHP_EOL,
            3, "parser_error.log");
        curl_close($ch);
        return null;
    }

    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status >= 400) {
        error_log("HTTP $status for $url" . PHP_EOL, 3, "parser_error.log");
        return null;
    }

    return $html;
}

/**
 * Saves user avatars
 *
 * @param string $url
 * @param string $userId
 * @param string $saveDir
 * @return string|null
 */
function saveAvatar(string $url, string $userId,  string $saveDir = 'images'): ?string
{
    if (!is_dir($saveDir)) {
        mkdir($saveDir, 0777, true);
    }

    $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    if (!$ext) {
        $ext = 'jpg';
    }

    $fileName = $userId . '.' . $ext;
    $filePath = rtrim($saveDir, '/') . '/' . $fileName;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $data = curl_exec($ch);
    curl_close($ch);

    if ($data === false) {
        return null;
    }

    file_put_contents($filePath, $data);

    return $filePath;
}

/**
 * @param string $rawUrl
 * @return array
 * @throws Exception
 */
function getDataFromGoogle(string $rawUrl): array
{
    $url = str_replace("edit", "export?format=txt", explode('?', $rawUrl, 2)[0]);

    $ch = curl_init($url);

    if ($ch === false) {
        throw new Exception("Can`t curl_init");
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $result = curl_exec($ch);

    curl_close($ch);

    if ($result === false) {
        throw new Exception("Something went bad maybe not correct format for google docs url");
    }

    $lines = preg_split('/\r\n|\r|\n/', $result);

    return $lines ?: [];
}