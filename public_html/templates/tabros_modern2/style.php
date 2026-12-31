<?php
$tabrosThemeData = (object) ($DP_Template->data_value ?? []);
$palette = [
    'nav_color' => ['blue', '#153b52'],
    'accent_color' => ['red', '#087f79'],
    'button_color' => ['button', '#087f79'],
    'secondary_button_color' => ['secondary', '#e3f0f0'],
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

