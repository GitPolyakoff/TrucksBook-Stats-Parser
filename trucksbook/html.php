<?php
function document(string $html): DOMDocument
{
    $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    return $doc;
}

function nodes(DOMNode $root, string $path): DOMNodeList
{
    $xpath = new DOMXPath($root->ownerDocument ?? $root);
    return $xpath->query($path, $root);
}

function value(DOMNode $root, string $path = '.'): string
{
    $node = nodes($root, $path)->item(0);
    return trim(preg_replace('/\s+/u', ' ', $node->textContent ?? ''));
}

function numberFrom(string $text): ?int
{
    $digits = preg_replace('/\D/', '', $text);
    return $digits === '' ? null : (int)$digits;
}

function background(string $style): string
{
    preg_match('~url\([\'"]?([^\'")]+)~i', $style, $match);
    return $match[1] ?? '';
}

function linkedId(string $url, string $type): ?string
{
    preg_match("~/$type/([0-9]+)~", $url, $match);
    return $match[1] ?? null;
}

function description(DOMDocument $doc, string $heading): string
{
    $body = nodes($doc, "//header[normalize-space(.)='$heading']/following-sibling::div[1]")->item(0);
    if (!$body) {
        return '';
    }
    foreach (nodes($body, './/div[a[@href="/cookies-policy"]]') as $notice) {
        $notice->parentNode->removeChild($notice);
    }
    foreach (nodes($body, './/br') as $br) {
        $br->parentNode->replaceChild($doc->createTextNode(' '), $br);
    }
    return value($body);
}

function awards(DOMDocument $doc): array
{
    $result = [];
    foreach (nodes($doc, '//div[contains(@class,"profile-info-item")][div[@class="flex-grow-1"]/span]') as $row) {
        preg_match('/color-([a-z]+)/', value($row, './span/@class'), $color);
        $result[] = [
            'title' => value($row, './div/span'),
            'description' => value($row, './/div[contains(@class,"text-body-secondary")]'),
            'game_icon' => value($row, './/img/@src'),
            'trophy_color' => $color[1] ?? 'none',
        ];
    }
    return $result;
}

function overview(?string $html): ?array
{
    if (!$html) {
        return null;
    }
    $doc = document($html);
    $distance = value($doc, '//*[contains(@class,"fa-arrows-left-right")]/../span[contains(@class,"float-end")]');
    $jobs = numberFrom(value($doc, '//*[contains(@class,"fa-truck-loading")]/../span[contains(@class,"float-end")]'));
    if ($jobs === null || !preg_match('/([\d ,]+)\s*(km|mi)\b/', $distance, $m)) {
        return null;
    }
    return ['distance_' . $m[2] => numberFrom($m[1]), 'deliveries' => $jobs];
}
