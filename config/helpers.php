<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function whatsapp_link(string $number, string $message = ''): string
{
    $digits = preg_replace('/\D+/', '', $number) ?? '';
    if ($digits === '') {
        return '#';
    }

    return 'https://wa.me/' . $digits . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function image_or_placeholder(?string $path): string
{
    $path = trim((string) $path);
    $placeholder = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MDAiIGhlaWdodD0iNDUwIiB2aWV3Qm94PSIwIDAgODAwIDQ1MCI+PHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI0NTAiIGZpbGw9IiNlZGYyZjciLz48ZyBmaWxsPSJub25lIiBzdHJva2U9IiM5NGEzYjgiIHN0cm9rZS13aWR0aD0iMTAiPjxyZWN0IHg9IjI4MCIgeT0iMTA1IiB3aWR0aD0iMjQwIiBoZWlnaHQ9IjE3NSIgcng9IjE0Ii8+PGNpcmNsZSBjeD0iMzUwIiBjeT0iMTYwIiByPSIyMiIvPjxwYXRoIGQ9Ik0zMDAgMjU1bDcwLTY1IDQ1IDQwIDQyLTM1IDQzIDYwIi8+PC9nPjx0ZXh0IHg9IjQwMCIgeT0iMzQ1IiBmb250LWZhbWlseT0iQXJpYWwsc2Fucy1zZXJpZiIgZm9udC1zaXplPSIyNCIgZmlsbD0iIzY0NzQ4YiIgdGV4dC1hbmNob3I9Im1pZGRsZSI+V0lSQSBVRElOVVM8L3RleHQ+PC9zdmc+';

    // Placeholder disimpan sebagai data URI agar project tidak perlu membawa file gambar.
    if ($path === '' || $path === 'assets/placeholder.svg') {
        return $placeholder;
    }

    return $path;
}
