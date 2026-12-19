<?php
const TB = 'https://trucksbook.eu';

function failRequest(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));
}

function requestId(): string
{
    header('Access-Control-Allow-Origin: *');
    $id = $_GET['id'] ?? '';
    if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,18}$/D', $id)) {
        failRequest(400, 'Expected a positive numeric id');
    }
    return $id;
}

function fetchPages(array $urls, string $referer = ''): array
{
    $multi = curl_multi_init();
    $handles = [];
    foreach ($urls as $key => $url) {
        if (strpos($url, TB . '/') !== 0) {
            continue;
        }
        $headers = ['Accept-Language: en-US,en;q=0.9'];
        if ($referer !== '') {
            $headers[] = 'X-Requested-With: XMLHttpRequest';
            $headers[] = 'Referer: ' . $referer;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; TrucksBookBanner/2.0)',
            CURLOPT_HTTPHEADER => $headers,
        ]);
        curl_multi_add_handle($multi, $ch);
        $handles[$key] = $ch;
    }
    do {
        $status = curl_multi_exec($multi, $running);
        if ($running && curl_multi_select($multi, 0.5) === -1) {
            usleep(10000);
        }
    } while ($running && $status === CURLM_OK);

    $pages = array_fill_keys(array_keys($urls), null);
    foreach ($handles as $key => $ch) {
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code === 200 && !curl_errno($ch)) {
            $pages[$key] = curl_multi_getcontent($ch);
        } elseif ($key === 'main' && $code === 404) {
            failRequest(404, 'TrucksBook page not found');
        }
        curl_multi_remove_handle($multi, $ch);
    }
    curl_multi_close($multi);
    return $pages;
}

function loadPage(string $type, string $id): DOMDocument
{
    $url = TB . "/$type/$id";
    $html = fetchPages(['main' => $url])['main'];
    if (!$html) {
        failRequest(502, 'TrucksBook page unavailable');
    }
    $doc = document($html);
    if (!value($doc, $type === 'profile' ? '//*[contains(@class,"username")]' : '//div[@class="profile-info"]/div/h4')) {
        failRequest(502, 'Unrecognized or unavailable TrucksBook page');
    }
    return $doc;
}
