<?php
$tabrosThemeData = (object) ($DP_Template->data_value ?? []);
$palette = [
    'nav_color' => ['blue', '#101c33'],
    'page_color' => ['page', '#f4f6fa'],
    'text_color' => ['text', '#142039'],
    'header_color' => ['header', '#ffffff'],
    'footer_color' => ['footer', '#101c33'],
    'card_color' => ['card', '#ffffff'],
    'link_color' => ['link', '#1743ab'],
    'accent_color' => ['red', '#c4f64f'],
    'button_color' => ['button', '#c4f64f'],
    'secondary_button_color' => ['secondary', '#e6ecfa'],
];
$rules = [];
foreach ($palette as $key => [$name, $fallback]) {
    $value = $tabrosThemeData->$key ?? '';
    if (!is_string($value) || !preg_match('/^#[a-f0-9]{6}$/iD', $value)) {
        $value = $fallback;
    }
    $channels = array_map(static function ($hex) {
        $n = hexdec($hex) / 255;
        return $n <= 0.04045 ? $n / 12.92 : (($n + 0.055) / 1.055) ** 2.4;
    }, str_split(substr($value, 1), 2));
    $brightness = $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
    $ink = $brightness > 0.179 ? '#000' : '#fff';
    $rules[] = "--tb-$name:$value;--tb-$name-ink:$ink";
}
echo '<style>:root{' . implode(';', $rules) . '}</style>';


