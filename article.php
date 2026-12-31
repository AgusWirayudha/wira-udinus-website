<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya dapat dikelola oleh admin.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function remove_article_image(?string $imagePath): void
{
    $imagePath = trim((string) $imagePath);
    if ($imagePath === '' || !str_starts_with($imagePath, 'uploads/articles/')) {
        return;
    }

    $filename = basename($imagePath);
    $fullPath = __DIR__ . '/uploads/articles/' . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function article_excerpt(string $content): string
{
    $content = trim(strip_tags($content));
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($content, 0, 85, '…', 'UTF-8');
    }

    return strlen($content) > 85 ? substr($content, 0, 82) . '...' : $content;
}

function save_article_upload(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gambar gagal diunggah. Coba pilih file lain.');
    }

    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 3 MB.');
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('File gambar tidak valid.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedTypes[$mime]) || @getimagesize($temporaryPath) === false) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    $uploadDirectory = __DIR__ . '/uploads/articles';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $filename)) {
        throw new RuntimeException('Gambar tidak dapat disimpan. Periksa izin folder uploads.');
    }

    return 'uploads/articles/' . $filename;
}

$pdo = null;
$errors = [];
$notice = $_SESSION['article_notice'] ?? '';
$noticeType = $_SESSION['article_notice_type'] ?? 'success';
unset($_SESSION['article_notice'], $_SESSION['article_notice_type']);
$editArticle = null;
$articles = [];

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $submittedToken = (string) ($_POST['csrf_token'] ?? '');
        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
        if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            throw new RuntimeException('Permintaan tidak valid. Muat ulang halaman lalu coba kembali.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new RuntimeException('ID artikel tidak valid.');
            }

            $find = $pdo->prepare('SELECT gambar FROM article WHERE id = :id LIMIT 1');
            $find->execute(['id' => $id]);
            $oldArticle = $find->fetch();
            if (!$oldArticle) {
                throw new RuntimeException('Artikel yang akan dihapus tidak ditemukan.');
            }

            $delete = $pdo->prepare('DELETE FROM article WHERE id = :id');
            $delete->execute(['id' => $id]);
            remove_article_image($oldArticle['gambar'] ?? null);

            $_SESSION['article_notice'] = 'Artikel berhasil dihapus.';
            $_SESSION['article_notice_type'] = 'success';
            header('Location: article.php');
            exit;
        }

        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $judul = trim((string) ($_POST['judul'] ?? ''));
            $isi = trim((string) ($_POST['isi'] ?? ''));
            $username = (string) ($_SESSION['username'] ?? 'admin');

            if ($judul === '' || $isi === '') {
                throw new RuntimeException('Judul dan isi artikel wajib diisi.');
            }
            if (strlen($judul) > 2000) {
                throw new RuntimeException('Judul terlalu panjang.');
            }
            if (strlen($username) > 50) {
                $username = substr($username, 0, 50);
            }

            $oldImage = null;
            if ($id > 0) {
                $find = $pdo->prepare('SELECT id, gambar FROM article WHERE id = :id LIMIT 1');
                $find->execute(['id' => $id]);
                $oldArticle = $find->fetch();
                if (!$oldArticle) {
                    throw new RuntimeException('Artikel yang akan diedit tidak ditemukan.');
                }
                $oldImage = $oldArticle['gambar'];
            }

            $newImage = null;
            try {
                $newImage = save_article_upload($_FILES['gambar'] ?? []);
                $removeOldImage = isset($_POST['hapus_gambar']) && $_POST['hapus_gambar'] === '1';
                $imagePath = $newImage ?? ($removeOldImage ? null : $oldImage);
                $tanggal = date('Y-m-d H:i:s');

                if ($id > 0) {
                    $statement = $pdo->prepare(
                        'UPDATE article
                         SET judul = :judul, isi = :isi, gambar = :gambar,
                             tanggal = :tanggal, username = :username
                         WHERE id = :id'
                    );
                    $statement->execute([
                        'judul' => $judul,
                        'isi' => $isi,
                        'gambar' => $imagePath,
                        'tanggal' => $tanggal,
                        'username' => $username,
                        'id' => $id,
                    ]);
                    if (($newImage !== null || $removeOldImage) && $oldImage !== $imagePath) {
                        remove_article_image($oldImage);
                    }
                    $successMessage = 'Artikel berhasil diperbarui.';
                } else {
                    $statement = $pdo->prepare(
                        'INSERT INTO article (judul, isi, gambar, tanggal, username)
                         VALUES (:judul, :isi, :gambar, :tanggal, :username)'
                    );
                    $statement->execute([
                        'judul' => $judul,
                        'isi' => $isi,
                        'gambar' => $imagePath,
                        'tanggal' => $tanggal,
                        'username' => $username,
                    ]);
                    $successMessage = 'Artikel baru berhasil ditambahkan.';
                }
            } catch (Throwable $saveException) {
                if ($newImage !== null) {
                    remove_article_image($newImage);
                }
                throw $saveException;
            }

            $_SESSION['article_notice'] = $successMessage;
            $_SESSION['article_notice_type'] = 'success';
            header('Location: article.php');
            exit;
        }

        throw new RuntimeException('Aksi yang diminta tidak dikenali.');
    }

    if (isset($_GET['edit'])) {
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        if ($editId && $editId > 0) {
            $statement = $pdo->prepare('SELECT * FROM article WHERE id = :id LIMIT 1');
            $statement->execute(['id' => $editId]);
            $editArticle = $statement->fetch() ?: null;
            if (!$editArticle) {
                $notice = 'Artikel yang dipilih tidak ditemukan.';
                $noticeType = 'warning';
            }
        }
    }

    $articles = $pdo->query(
        'SELECT id, judul, isi, gambar, tanggal, username
         FROM article ORDER BY tanggal DESC, id DESC'
    )->fetchAll();
} catch (Throwable $exception) {
    error_log('WIRA UDINUS article management error: ' . $exception->getMessage());
    $errors[] = $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Artikel | WIRA UDINUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f6f8fb; }
        .article-form-card { position: sticky; top: 1rem; }
        .table-article-image { width: 64px; height: 48px; object-fit: cover; }
        .article-preview { max-width: 180px; max-height: 120px; object-fit: cover; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">WIRA UDINUS</a>
        <div class="d-flex align-items-center gap-2">
            <span class="small text-secondary d-none d-sm-inline">Admin: <?= e($_SESSION['full_name'] ?? 'Administrator') ?></span>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">Homepage</a>
            <form action="logout.php" method="post" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>
</nav>

<main class="container py-4 py-lg-5">
    <div class="mb-4">
        <h1 class="h2 fw-bold mb-1">Kelola Artikel</h1>
        <p class="text-secondary mb-0">Tambah, tampilkan, edit, dan hapus artikel WIRA UDINUS.</p>
    </div>

    <?php if ($notice !== ''): ?>
        <div class="alert alert-<?= e($noticeType) ?>" role="alert"><?= e($notice) ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endforeach; ?>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-4">
            <section class="card border-0 shadow-sm article-form-card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3"><?= $editArticle ? 'Edit Artikel' : 'Tambah Artikel' ?></h2>
                    <form action="article.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= e($editArticle['id'] ?? '') ?>">

                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Artikel</label>
                            <input type="text" class="form-control" id="judul" name="judul" maxlength="2000" value="<?= e($editArticle['judul'] ?? '') ?>" placeholder="Masukkan judul artikel" required>
                        </div>
                        <div class="mb-3">
                            <label for="isi" class="form-label">Isi Artikel</label>
                            <textarea class="form-control" id="isi" name="isi" rows="7" placeholder="Tulis isi artikel di sini" required><?= e($editArticle['isi'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="gambar" class="form-label">Gambar Artikel (opsional)</label>
                            <input type="file" class="form-control" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <div class="form-text">Format JPG, PNG, atau WEBP. Maksimal 3 MB.</div>
                        </div>

                        <?php if (!empty($editArticle['gambar'])): ?>
                            <div class="mb-3">
                                <p class="small text-secondary mb-2">Gambar saat ini</p>
                                <img src="<?= e(image_or_placeholder($editArticle['gambar'])) ?>" class="article-preview rounded d-block mb-2" alt="Gambar artikel saat ini" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="hapus_gambar" name="hapus_gambar">
                                    <label class="form-check-label small" for="hapus_gambar">Hapus gambar saat ini</label>
                                </div>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary w-100"><?= $editArticle ? 'Simpan Perubahan' : 'Tambah Artikel' ?></button>
                        <?php if ($editArticle): ?>
                            <a href="article.php" class="btn btn-outline-secondary w-100 mt-2">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-8">
            <section class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                        <h2 class="h5 fw-bold mb-0">Daftar Artikel</h2>
                        <span class="badge text-bg-primary"><?= count($articles) ?> artikel</span>
                    </div>
                    <?php if (count($articles) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Artikel</th>
                                        <th>Penulis</th>
                                        <th>Tanggal</th>
                                        <th class="text-end pe-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($articles as $article): ?>
                                        <tr>
                                            <td class="ps-3" style="min-width: 220px;">
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?= e(image_or_placeholder($article['gambar'])) ?>" class="table-article-image rounded" alt="" loading="lazy" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
                                                    <div>
                                                        <div class="fw-semibold"><?= e($article['judul']) ?></div>
                                                        <div class="small text-secondary"><?= e(article_excerpt((string) $article['isi'])) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= e($article['username']) ?></td>
                                            <td class="small text-secondary" style="min-width: 130px;"><?= e(date('d-m-Y H:i', strtotime($article['tanggal']))) ?></td>
                                            <td class="text-end pe-3" style="min-width: 150px;">
                                                <a href="article.php?edit=<?= (int) $article['id'] ?>" class="btn btn-outline-primary btn-sm">Edit</a>
                                                <form action="article.php" method="post" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus artikel ini?');">
                                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-secondary p-5">
                            Belum ada artikel. Gunakan formulir di samping untuk menambahkan artikel pertama.
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</main>
</body>
</html>
