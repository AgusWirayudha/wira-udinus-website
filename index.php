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

$profile = [
    'site_name' => 'WIRA UDINUS',
    'tagline' => 'Digital Tools & Script Store',
    'hero_title' => 'WIRA UDINUS',
    'hero_subtitle' => 'Digital Tools & Script Store',
    'hero_description' => 'Temukan berbagai bot, script, tools developer, dan produk digital untuk kebutuhan teknologi serta pembelajaran keamanan siber.',
    'hero_image' => 'assets/placeholder.svg',
    'owner_title' => 'Halo, saya pemilik WIRA UDINUS',
    'owner_description' => 'Saya memiliki ketertarikan pada teknologi digital, pengembangan tools, dan keamanan siber. Melalui WIRA UDINUS, saya ingin berbagi produk, pengetahuan, serta edukasi keamanan digital yang bermanfaat dan bertanggung jawab.',
    'owner_image' => 'assets/placeholder.svg',
    'whatsapp_number' => '6281226436772',
    'instagram_url' => '#',
    'telegram_url' => '#',
    'footer_description' => 'Edukasi Keamanan Siber & Perlindungan Digital',
];
$products = [];
$galleryItems = [];
$schedules = [];
$articles = [];
$articleError = false;
$dbError = false;

try {
    $pdo = db();
    $profileRow = $pdo->query('SELECT * FROM site_profile WHERE id = 1')->fetch();
    if ($profileRow) {
        $profile = array_merge($profile, $profileRow);
    }

    $products = $pdo->query(
        'SELECT id, category, name, description, price_text, image, badge_color, button_text, whatsapp_message
         FROM products WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    )->fetchAll();

    $galleryItems = $pdo->query(
        'SELECT id, title, image FROM gallery WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    )->fetchAll();

    $schedules = $pdo->query(
        'SELECT id, title, description, schedule_text FROM class_schedules
         WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    )->fetchAll();

    // Artikel ditampilkan di homepage. Query dipisahkan agar bagian homepage lain
    // tetap dapat tampil jika tabel article belum dibuat.
    try {
        $articles = $pdo->query(
            'SELECT id, judul, isi, gambar, tanggal, username
             FROM article ORDER BY tanggal DESC, id DESC LIMIT 6'
        )->fetchAll();
    } catch (Throwable $articleException) {
        $articleError = true;
        error_log('WIRA UDINUS article query error: ' . $articleException->getMessage());
    }
} catch (Throwable $exception) {
    $dbError = true;
    error_log('WIRA UDINUS database error: ' . $exception->getMessage());
}

$siteName = $profile['site_name'] ?? 'WIRA UDINUS';
$whatsappNumber = (string) ($profile['whatsapp_number'] ?? '');
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($profile['hero_description']) ?>">
    <title><?= e($siteName) ?> | Homepage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html { scroll-behavior: smooth; }
        .hero-image { max-height: 330px; width: 100%; object-fit: cover; }
        .product-image { height: 210px; object-fit: cover; }
        .gallery-image { height: 220px; object-fit: cover; }
        .article-image { height: 190px; object-fit: cover; }
        .article-content { display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; }
        .profile-image { width: 180px; height: 180px; object-fit: cover; }
        .section-heading { letter-spacing: .2px; }
        footer a:hover { opacity: .75; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><?= e($siteName) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="#produk">Produk</a>
                <a class="nav-link" href="#artikel">Artikel</a>
                <a class="nav-link" href="#galeri">Galeri</a>
                <a class="nav-link" href="#schedule">Jadwal</a>
                <a class="nav-link" href="#about-me">About Me</a>
                <?php if ($isLoggedIn): ?>
                    <span class="navbar-text small text-secondary">Halo, <?= e($_SESSION['full_name'] ?? 'Admin') ?></span>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a class="btn btn-outline-primary btn-sm" href="article.php">Kelola Artikel</a>
                    <?php endif; ?>
                    <form action="logout.php" method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Logout</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm px-3" href="login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if ($dbError): ?>
    <div class="container mt-3">
        <div class="alert alert-warning mb-0" role="alert">
            Homepage belum dapat mengambil data dari database. Pastikan MySQL aktif, database <strong>wira_udinus</strong> sudah diimpor, dan pengaturan di <code>config/database.php</code> sudah benar.
        </div>
    </div>
<?php elseif (isset($_GET['login']) && $_GET['login'] === 'success'): ?>
    <div class="container mt-3">
        <div class="alert alert-success mb-0" role="alert">Login berhasil. Selamat datang di WIRA UDINUS.</div>
    </div>
<?php endif; ?>

<header class="bg-primary-subtle py-5">
    <div class="container">
        <div class="row align-items-center justify-content-center g-4">
            <div class="col-md-6">
                <h1 class="fw-bold display-5"><?= e($profile['hero_title']) ?></h1>
                <h4><?= e($profile['hero_subtitle']) ?></h4>
                <p class="text-secondary mt-3"><?= e($profile['hero_description']) ?></p>
                <a href="#produk" class="btn btn-danger">Lihat Produk</a>
            </div>
            <div class="col-md-5">
                <img src="<?= e(image_or_placeholder($profile['hero_image'])) ?>" class="img-fluid rounded shadow-sm hero-image" alt="Gambar <?= e($siteName) ?>" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
            </div>
        </div>
    </div>
</header>

<main>
<section id="produk" class="py-5">
    <div class="container">
        <h2 class="text-center fw-bold section-heading mb-2">Katalog Produk</h2>
        <p class="text-center text-secondary mb-4">Produk digital <?= e($siteName) ?> · Data ditampilkan dari database</p>
        <div class="row g-4">
            <?php if (!$dbError && count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                    <?php
                    $message = trim((string) ($product['whatsapp_message'] ?? ''));
                    if ($message === '') {
                        $message = 'Halo, saya tertarik dengan ' . $product['name'];
                    }
                    ?>
                    <div class="col-12 col-sm-6 col-lg-4">
                        <article class="card h-100 shadow-sm">
                            <img src="<?= e(image_or_placeholder($product['image'])) ?>" class="card-img-top product-image" alt="<?= e($product['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
                            <div class="card-body">
                                <span class="badge text-bg-<?= e($product['badge_color'] ?: 'secondary') ?> mb-2"><?= e($product['category']) ?></span>
                                <h3 class="h5 card-title fw-bold"><?= e($product['name']) ?></h3>
                                <p class="card-text text-secondary"><?= e($product['description']) ?></p>
                                <h4 class="h5 fw-bold mb-0"><?= e($product['price_text'] ?: 'Hubungi Admin') ?></h4>
                            </div>
                            <div class="card-footer bg-white border-0 p-3 pt-0">
                                <a href="<?= e(whatsapp_link($whatsappNumber, $message)) ?>" class="btn btn-success w-100" target="_blank" rel="noopener noreferrer"><?= e($product['button_text'] ?: 'Tanya Produk') ?></a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><p class="text-center text-secondary">Belum ada produk yang ditampilkan.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="artikel" class="bg-light py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
            <div>
                <h2 class="fw-bold section-heading mb-2">Artikel Terbaru</h2>
                <p class="text-secondary mb-0">Informasi, catatan, dan pembelajaran seputar teknologi digital.</p>
            </div>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="article.php" class="btn btn-primary">Kelola Artikel</a>
            <?php endif; ?>
        </div>
        <?php if (!$dbError && !$articleError): ?>
            <form id="article-search-form" class="row justify-content-center mb-3" role="search">
                <div class="col-12 col-lg-8">
                    <label for="article-search" class="form-label fw-semibold">Cari Artikel</label>
                    <div class="input-group">
                        <input
                            type="search"
                            class="form-control"
                            id="article-search"
                            name="keyword"
                            placeholder="Masukkan judul atau isi artikel..."
                            maxlength="100"
                            autocomplete="off"
                            aria-describedby="article-search-status"
                        >
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <button type="button" class="btn btn-outline-secondary" id="article-search-reset">Reset</button>
                    </div>
                    <div id="article-search-status" class="form-text mt-2" role="status" aria-live="polite">
                        Menampilkan artikel terbaru. Ketik kata kunci untuk mencari artikel.
                    </div>
                </div>
            </form>
        <?php endif; ?>
        <div class="row g-4" id="article-list">
            <?php if ($articleError): ?>
                <div class="col-12">
                    <div class="alert alert-warning mb-0" role="alert">
                        Tabel <code>article</code> belum tersedia. Jalankan file <code>database_article.sql</code> melalui phpMyAdmin.
                    </div>
                </div>
            <?php elseif (count($articles) > 0): ?>
                <?php foreach ($articles as $article): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <article class="card h-100 border-0 shadow-sm">
                            <img src="<?= e(image_or_placeholder($article['gambar'])) ?>" class="card-img-top article-image" alt="Gambar <?= e($article['judul']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
                            <div class="card-body">
                                <div class="small text-secondary mb-2">
                                    <?= e(date('d M Y', strtotime($article['tanggal']))) ?>
                                    <span class="mx-1">·</span>
                                    <?= e($article['username']) ?>
                                </div>
                                <h3 class="h5 fw-bold"><?= e($article['judul']) ?></h3>
                                <p class="card-text text-secondary article-content mb-0"><?= e($article['isi']) ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><p class="text-center text-secondary mb-0">Belum ada artikel yang diterbitkan.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="galeri" class="bg-primary-subtle py-5">
    <div class="container">
        <h2 class="text-center fw-bold mb-4">Galeri</h2>
        <div class="row g-3">
            <?php if (!$dbError && count($galleryItems) > 0): ?>
                <?php foreach ($galleryItems as $item): ?>
                    <div class="col-6 col-md-4">
                        <img src="<?= e(image_or_placeholder($item['image'])) ?>" class="img-fluid w-100 rounded gallery-image" alt="<?= e($item['title']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><p class="text-center text-secondary mb-0">Belum ada foto galeri yang ditampilkan.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="schedule" class="container py-5">
    <div class="text-center mb-4">
        <h2 class="fw-bold">Jadwal Kelas Terbuka</h2>
        <p class="text-secondary mb-0">Informasi jadwal terbaru program edukasi <?= e($siteName) ?>.</p>
    </div>
    <div class="row g-3">
        <?php if (!$dbError && count($schedules) > 0): ?>
            <?php foreach ($schedules as $schedule): ?>
                <div class="col-md-6">
                    <article class="border rounded p-3 h-100">
                        <h3 class="h5 fw-bold"><?= e($schedule['title']) ?></h3>
                        <p class="mb-1"><?= e($schedule['description']) ?></p>
                        <?php if (!empty($schedule['schedule_text'])): ?>
                            <p class="small text-secondary mb-0"><?= e($schedule['schedule_text']) ?></p>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12"><p class="text-center text-secondary">Belum ada jadwal kelas yang ditampilkan.</p></div>
        <?php endif; ?>
    </div>
</section>

<section id="about-me" class="bg-primary-subtle py-5">
    <div class="container">
        <h2 class="text-center fw-bold mb-4">About Me</h2>
        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center gap-4">
            <img src="<?= e(image_or_placeholder($profile['owner_image'])) ?>" class="profile-image rounded-circle shadow-sm flex-shrink-0" alt="Foto profil pemilik <?= e($siteName) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(image_or_placeholder(null)) ?>';">
            <div>
                <h3 class="h4 fw-bold text-center text-sm-start"><?= e($profile['owner_title']) ?></h3>
                <p class="text-secondary mb-0"><?= e($profile['owner_description']) ?></p>
            </div>
        </div>
    </div>
</section>
</main>

<section id="navigation" class="container py-4 pb-5">
    <div class="row row-cols-2 row-cols-sm-5 text-center g-2">
        <div class="col"><a href="index.php" class="text-decoration-none text-dark fw-semibold">Home</a></div>
        <div class="col"><a href="#produk" class="text-decoration-none text-dark fw-semibold">Produk</a></div>
        <div class="col"><a href="#artikel" class="text-decoration-none text-dark fw-semibold">Artikel</a></div>
        <div class="col"><a href="#galeri" class="text-decoration-none text-dark fw-semibold">Galeri</a></div>
        <div class="col"><a href="#about-me" class="text-decoration-none text-dark fw-semibold">About Me</a></div>
        <div class="col"><a href="login.php" class="text-decoration-none text-primary fw-semibold">Login</a></div>
    </div>
</section>

<footer class="bg-dark text-white text-center py-4">
    <h2 class="h5 fw-bold"><?= e($siteName) ?></h2>
    <p class="text-white-50"><?= e($profile['footer_description']) ?></p>
    <div class="d-flex justify-content-center gap-3">
        <a href="<?= e($profile['instagram_url']) ?>" class="text-white text-decoration-none" target="_blank" rel="noopener noreferrer">Instagram</a>
        <a href="<?= e($profile['telegram_url']) ?>" class="text-white text-decoration-none" target="_blank" rel="noopener noreferrer">Telegram</a>
        <a href="<?= e(whatsapp_link($whatsappNumber)) ?>" class="text-white text-decoration-none" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    </div>
    <p class="text-white-50 small mt-3 mb-0"><?= e($siteName) ?> © <?= date('Y') ?></p>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!$dbError && !$articleError): ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function () {
    const $form = $('#article-search-form');
    const $input = $('#article-search');
    const $list = $('#article-list');
    const $status = $('#article-search-status');
    let searchTimer = null;
    let activeRequest = null;

    function createArticleCard(article) {
        // Gunakan .text() untuk teks dari database agar isi artikel tidak dianggap HTML.
        const $column = $('<div>', { class: 'col-12 col-md-6 col-lg-4' });
        const $card = $('<article>', { class: 'card h-100 border-0 shadow-sm' });
        const $image = $('<img>', {
            class: 'card-img-top article-image',
            alt: 'Gambar ' + article.judul,
            loading: 'lazy'
        }).attr('src', article.gambar_src);

        $image.on('error', function () {
            $(this).attr('src', article.placeholder_src);
        });

        const $body = $('<div>', { class: 'card-body' });
        const $metadata = $('<div>', { class: 'small text-secondary mb-2' })
            .text(article.tanggal_tampil + ' · ' + article.username);
        const $title = $('<h3>', { class: 'h5 fw-bold' }).text(article.judul);
        const $content = $('<p>', { class: 'card-text text-secondary article-content mb-0' })
            .text(article.isi);

        $body.append($metadata, $title, $content);
        $card.append($image, $body);
        $column.append($card);
        return $column;
    }

    function showArticles(articles, keyword) {
        $list.empty();

        if (!articles || articles.length === 0) {
            const message = keyword
                ? 'Artikel dengan kata kunci tersebut tidak ditemukan.'
                : 'Belum ada artikel yang diterbitkan.';
            $list.append(
                $('<div>', { class: 'col-12' }).append(
                    $('<p>', { class: 'text-center text-secondary mb-0' }).text(message)
                )
            );
            $status.text(keyword ? 'Tidak ditemukan artikel untuk "' + keyword + '".' : 'Belum ada artikel.');
            return;
        }

        $.each(articles, function (_, article) {
            $list.append(createArticleCard(article));
        });

        if (keyword) {
            $status.text('Ditemukan ' + articles.length + ' artikel untuk "' + keyword + '".');
        } else {
            $status.text('Menampilkan ' + articles.length + ' artikel terbaru.');
        }
    }

    function searchArticles() {
        const keyword = $.trim($input.val());

        if (activeRequest && activeRequest.readyState !== 4) {
            activeRequest.abort();
        }

        $status.text('Sedang mencari artikel...');

        activeRequest = $.ajax({
            url: 'ajax_search_article.php',
            method: 'GET',
            data: { keyword: keyword },
            dataType: 'json',
            cache: false,
            timeout: 10000,
            success: function (response) {
                if (response.success) {
                    showArticles(response.articles, keyword);
                } else {
                    $status.text(response.message || 'Pencarian artikel gagal.');
                }
            },
            error: function (xhr, textStatus) {
                if (textStatus === 'abort') {
                    return;
                }
                $status.text('Pencarian gagal. Periksa koneksi database lalu coba kembali.');
            }
        });
    }

    $form.on('submit', function (event) {
        event.preventDefault();
        clearTimeout(searchTimer);
        searchArticles();
    });

    $input.on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(searchArticles, 350);
    });

    $('#article-search-reset').on('click', function () {
        clearTimeout(searchTimer);
        $input.val('');
        searchArticles();
        $input.trigger('focus');
    });
});
</script>
<?php endif; ?>
</body>
</html>
