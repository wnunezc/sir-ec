<?php
$worksiteOptionLabel = static function (array $worksite) use ($labels): string {
    $site = trim((string) ($worksite['address_text'] ?? ''));
    if ($site === '') {
        $site = trim((string) ($worksite['reference_text'] ?? ''));
    }
    if ($site === '') {
        $lat = trim((string) ($worksite['latitude'] ?? ''));
        $lng = trim((string) ($worksite['longitude'] ?? ''));
        $site = trim($lat . ($lat !== '' && $lng !== '' ? ', ' : '') . $lng);
    }

    $condition = $labels['conditions'][(string) ($worksite['structure_condition'] ?? '')] ?? '';
    $parts = array_filter([
        (string) ($worksite['code'] ?? ''),
        $site,
        $condition,
    ], static fn (string $value): bool => trim($value) !== '');

    return implode(' · ', $parts);
};
