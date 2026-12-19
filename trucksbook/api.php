<?php
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/html.php';
require_once __DIR__ . '/profile.php';
require_once __DIR__ . '/company.php';

$id = requestId();
$type = $_GET['type'] ?? 'profile';
if (!in_array($type, ['profile', 'company'], true)) {
    failRequest(400, 'Expected type=profile or type=company');
}
$include = $_GET['include'] ?? '';
if (!is_string($include)) {
    failRequest(400, 'Invalid include parameter');
}
$options = $include === '' ? [] : explode(',', $include);
$profile = $type === 'profile';
if (array_diff($options, $profile ? ['monthly', 'dlcs'] : ['monthly'])) {
    failRequest(400, 'Unsupported include option');
}

$doc = loadPage($type, $id);
$prefix = $profile ? 'user' : 'company';
$urls = [];
$games = ['ets2' => 1, 'ats' => 2];
foreach ($games as $game => $code) {
    $base = TB . "/$prefix-game-overview/$id?game=$code";
    $urls[$game] = $base . '&period=all';
    if (in_array('monthly', $options, true)) {
        $urls["month_$game"] = $base;
    }
    if ($profile) {
        $urls["career_$game"] = TB . "/user-career-stats/$id?game=$code&gameMode=truck";
        if (in_array('dlcs', $options, true)) {
            $path = "/profile-dlcs/$id?game=$code&dlc=";
            $link = value($doc, "//*[starts-with(@data-url,'$path')]/@data-url");
            if (preg_match('/^\d+$/D', substr($link, strlen($path)))) {
                $urls["dlcs_$game"] = TB . $link;
            }
        }
    }
}
$pages = fetchPages($urls, TB . "/$type/$id");
if ($profile) {
    $data = ['user' => driver($doc, $id), 'limits' => driverLimits($doc), 'news_feed' => timeline($doc)];
    $data['user']['created_at'] = null;
    foreach ($data['news_feed'] as $event) {
        if ($event['event'] === 'Account creation') {
            $data['user']['created_at'] = $event['date'];
        }
    }
} else {
    $data = companyData($doc, $id);
}
$data['awards'] = awards($doc);
foreach ($games as $game => $code) {
    $stats = ['lifetime' => overview($pages[$game])];
    if (isset($urls["month_$game"])) {
        $stats['monthly'] = overview($pages["month_$game"]);
    }
    if ($profile) {
        $stats['frequent_deliveries'] = frequentDeliveries($pages["career_$game"]);
        if (in_array('dlcs', $options, true)) {
            $stats['owned_dlcs'] = ownedDlcs($pages["dlcs_$game"] ?? null);
        }
    }
    $data['games'][$game] = $stats;
}

if ($profile) {
    $data['lifetime_stats'] = $data['games']['ets2']['lifetime'];
    $data['frequent_deliveries'] = $data['games']['ets2']['frequent_deliveries'];
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
