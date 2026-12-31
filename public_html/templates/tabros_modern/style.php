<?php
$tabrosThemeData = isset($DP_Template->data_value) && is_object($DP_Template->data_value) ? $DP_Template->data_value : (object) [];
$tabrosCssVars = ['--tb-blue' => 'nav_color', '--tb-red' => 'accent_color'];
$tabrosStyles = [];
foreach ($tabrosCssVars as $variable => $setting) {
    $value = $tabrosThemeData->{$setting} ?? '';
    if (is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value)) $tabrosStyles[] = $variable . ':' . $value;
}
if ($tabrosStyles) echo '<style>:root{' . implode(';', $tabrosStyles) . '}</style>';
