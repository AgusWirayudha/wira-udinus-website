<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function send_json(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, [
        'success' => false,
        'message' => 'Metode permintaan tidak didukung.',
        'articles' => [],
    ]);
}

$keyword = trim((string) ($_GET['keyword'] ?? ''));
if (function_exists('mb_strlen')) {
    $keywordLength = mb_strlen($keyword, 'UTF-8');
} else {
    $keywordLength = strlen($keyword);
}

if ($keywordLength > 100) {
    send_json(422, [
        'success' => false,
        'message' => 'Kata kunci maksimal 100 karakter.',
        'articles' => [],
    ]);
}

try {
    $pdo = db();

    if ($keyword === '') {
        // Saat kolom pencarian kosong, tampilkan enam artikel terbaru seperti homepage awal.
        $statement = $pdo->query(
            'SELECT id, judul, isi, gambar, tanggal, username
             FROM article
             ORDER BY tanggal DESC, id DESC
             LIMIT 6'
        );
    } else {
        // Karakter wildcard LIKE dibuat literal agar pencarian sesuai kata kunci pengguna.
        $escapedKeyword = str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $keyword
        );
        $likeKeyword = '%' . $escapedKeyword . '%';

        $statement = $pdo->prepare(
            "SELECT id, judul, isi, gambar, tanggal, username
             FROM article
             WHERE judul LIKE :judul ESCAPE '!' OR isi LIKE :isi ESCAPE '!'
             ORDER BY tanggal DESC, id DESC
             LIMIT 50"
        );
        $statement->execute([
            'judul' => $likeKeyword,
            'isi' => $likeKeyword,
        ]);
    }

    $rows = $statement->fetchAll();
    $articles = [];

    foreach ($rows as $row) {
        $articles[] = [
            'id' => (int) $row['id'],
            'judul' => (string) $row['judul'],
            'isi' => (string) $row['isi'],
            'gambar_src' => image_or_placeholder($row['gambar'] ?? null),
            'placeholder_src' => image_or_placeholder(null),
            'tanggal_tampil' => date('d M Y', strtotime((string) $row['tanggal'])),
            'username' => (string) $row['username'],
        ];
    }

    send_json(200, [
        'success' => true,
        'message' => 'Pencarian artikel berhasil.',
        'count' => count($articles),
        'articles' => $articles,
    ]);
} catch (Throwable $exception) {
    error_log('WIRA UDINUS AJAX article search error: ' . $exception->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan saat mencari artikel. Periksa koneksi database.',
        'articles' => [],
    ]);
}
