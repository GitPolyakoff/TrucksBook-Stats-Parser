<?php
function driver(DOMDocument $doc, string $id): array
{
    $name = nodes($doc, '//*[contains(@class,"username")]')->item(0);
    $company = '//*[contains(@class,"fa-building")]/parent::div[contains(@class,"profile-info-item")]';
    $label = value($doc, $company) ?: 'Loner';
    $companyId = linkedId(value($doc, "$company/a/@href"), 'company');
    $parts = $companyId ? preg_split('/\s+-\s+(?=[^-]+$)/u', $label) : [];
    $badges = [];
    foreach (nodes($name, './/i[@title]') as $icon) {
        $badges[] = $icon->getAttribute('title');
    }
    return [
        'id' => $id,
        'profile_url' => TB . "/profile/$id",
        'username' => value($name),
        'country' => value($name, './/img/@title') ?: 'Unknown',
        'avatar_url' => background(value($doc, '//*[contains(@class,"avatar-big")]/@style')),
        'background_url' => background(value($doc, '//*[contains(@class,"profile-background")]/@style')),
        'flag_url' => value($name, './/img/@src'),
        'company' => $label,
        'company_id' => $companyId,
        'company_name' => $parts[0] ?? null,
        'company_role' => $parts[1] ?? null,
        'followers' => numberFrom(value($doc, '//*[@id="followers-count"]')),
        'following' => numberFrom(value($doc, '//a[@data-load="#follows-list"]')),
        'is_premium' => nodes($name, './/*[contains(@class,"icon_premium")]')->length > 0,
        'badges' => $badges,
        'description' => description($doc, 'Description'),
    ];
}

function timeline(DOMDocument $doc): array
{
    $events = [];
    foreach (nodes($doc, '//article[.//h2[@class="card-title"]]') as $article) {
        $link = './/div[@class="card-body"]//a[contains(@href,"/company/")]';
        $footer = './/div[contains(@class,"card-footer")]';
        $events[] = [
            'event' => value($article, './/h2[@class="card-title"]'),
            'date' => value($article, './/time/@data-time'),
            'company_name' => value($article, $link),
            'company_id' => linkedId(value($article, "$link/@href"), 'company'),
            'status_change' => value($article, $footer),
            'status_changed_at' => value($article, "$footer//time/@data-time") ?: null,
            'until' => value($article, './/span[@class="local-date"]/@data-time') ?: null,
        ];
    }
    return $events;
}

function driverLimits(DOMDocument $doc): array
{
    $items = [];
    foreach (nodes($doc, '//div[starts-with(@class,"limit-item ")]') as $row) {
        $target = value($row, './div[2]/div/span[2]');
        $items[] = [
            'game' => value($row, './div[1]/div'),
            'current' => numberFrom(value($row, './div[2]/div/span[1]')),
            'target' => numberFrom($target),
            'unit' => trim(preg_replace('/[\d\s\/]/', '', $target)),
            'progress' => value($row, './div[2]/span'),
            'categories' => value($row, './div[contains(@class,"border-top")]'),
        ];
    }
    return [
        'period' => value($doc, '//section[contains(@class,"limits-card")]/header//small'),
        'items' => $items,
    ];
}

function frequentDeliveries(?string $html): ?array
{
    if (!$html) {
        return null;
    }
    $rows = [];
    foreach (nodes(document($html), '//div[@class="profile-info-item"]') as $row) {
        $key = value($row, './text()[normalize-space()]');
        $rows[$key] = [
            'text' => value($row, './span[@class="float-end"]'),
            'image' => value($row, './/img/@src'),
            'title' => value($row, './/img/@title'),
        ];
    }
    if (!$rows) {
        return null;
    }
    $route = function ($key) use ($rows) {
        return [
            'city' => $rows[$key]['text'] ?? '',
            'flag_url' => $rows[$key]['image'] ?? '',
            'country' => $rows[$key]['title'] ?? '',
        ];
    };
    return [
        'job_type' => $rows['Job Type']['text'] ?? '',
        'from' => $route('From'),
        'to' => $route('To'),
        'sender_company_image' => $rows['Initial company']['image'] ?? '',
        'sender_company' => $rows['Initial company']['title'] ?? '',
        'receiver_company_image' => $rows['Target company']['image'] ?? '',
        'receiver_company' => $rows['Target company']['title'] ?? '',
        'cargo' => $rows['Cargo']['text'] ?? '',
        'parking_problems' => $rows['Parking difficulty']['text'] ?? '',
        'truck' => [
            'model' => $rows['Truck']['text'] ?? '',
            'brand_image' => $rows['Truck']['image'] ?? '',
        ],
    ];
}

function ownedDlcs(?string $html): ?array
{
    if (!$html) {
        return null;
    }
    $doc = document($html);
    if (!nodes($doc, '//div[contains(@class,"modal-subheader")]')->length) {
        return null;
    }
    $items = [];
    foreach (nodes($doc, '//div[contains(@class,"card-footer")][.//i[contains(@class,"fa-badge-check")]]') as $row) {
        $items[] = [
            'name' => value($row, './a'),
            'steam_url' => value($row, './a/@href'),
            'image_url' => value($row, '../img/@src'),
        ];
    }
    return $items;
}
