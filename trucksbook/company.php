<?php
function companyData(DOMDocument $doc, string $id): array
{
    $name = nodes($doc, '//div[@class="profile-info"]/div/h4')->item(0);
    $management = [];
    foreach (nodes($doc, '//div[contains(@class,"profile-info-item")][div/a[starts-with(@href,"/profile/")]]') as $row) {
        $management[] = [
            'id' => linkedId(value($row, './div/a/@href'), 'profile'),
            'username' => value($row, './div/a'),
            'role' => value($row, './span'),
            'country' => value($row, './/img/@title'),
            'flag_url' => value($row, './/img/@src'),
            'avatar_url' => background(value($row, './/div[contains(@class,"avatar-small")]/@style')),
            'is_premium' => nodes($row, './/*[contains(@class,"icon_premium")]')->length > 0,
        ];
    }

    $rules = ['active_modes' => [], 'limits' => [], 'notes' => []];
    $section = '';
    foreach (nodes($doc, '//header[normalize-space(.)="Company Rules"]/../div[@class="profile-info"]/div') as $row) {
        if (strpos($row->getAttribute('class'), 'text-uppercase') !== false) {
            $section = value($row);
            continue;
        }
        $game = value($row, './img/@alt');
        if ($section === 'Active statistics' && $game) {
            foreach (nodes($row, './/span[contains(@class,"text-bg-success")]') as $mode) {
                $rules['active_modes'][$game][] = value($mode);
            }
        } elseif ($section === 'Limits' && ($game || nodes($row, './span[contains(@class,"fa-globe")]')->length)) {
            $rules['limits'][$game ?: 'all'] = value($row);
        } elseif (value($row) !== '') {
            $rules['notes'][] = value($row);
        }
    }

    $date = value($doc, '//i[contains(@class,"fa-birthday-cake")]/..');
    return [
        'company' => [
            'id' => $id,
            'url' => TB . "/company/$id",
            'name' => value($name),
            'tag' => value($doc, '//i[contains(@class,"fa-tag")]/parent::div'),
            'country' => value($name, './img/@title'),
            'flag_url' => value($name, './img/@src'),
            'logo_url' => background(value($doc, '//*[contains(@class,"avatar-big")]/@style')),
            'created_on' => $date ? preg_replace('/^(\d\d)\.(\d\d)\.(\d{4})$/', '$3-$2-$1', $date) : null,
            'followers' => numberFrom(value($doc, '//*[@id="followers-count"]')),
            'has_application_form' => nodes($doc, '//button[normalize-space(.)="Application Form"]')->length > 0,
            'description' => description($doc, 'Company Description'),
        ],
        'management' => $management,
        'rules' => $rules,
    ];
}
