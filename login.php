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

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$status = 'danger';
$inputUser = '';
$dbReady = true;

try {
    $pdo = db();
} catch (Throwable $exception) {
    $dbReady = false;
    error_log('WIRA UDINUS login database error: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUser = trim((string) ($_POST['user'] ?? ''));
    $inputPass = (string) ($_POST['pass'] ?? '');
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif (!$dbReady) {
        $message = 'Database belum terhubung. Periksa konfigurasi database terlebih dahulu.';
    } elseif ($inputUser === '' || $inputPass === '') {
        $message = 'Username dan password wajib diisi.';
    } else {
        try {
            $statement = $pdo->prepare(
                'SELECT id, username, password_hash, full_name, role
                 FROM users WHERE username = :username LIMIT 1'
            );
            $statement->execute(['username' => $inputUser]);
            $user = $statement->fetch();

            if ($user && password_verify($inputPass, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php?login=success');
                exit;
            }

            $message = 'Username atau password salah. Periksa kembali data login Anda.';
        } catch (Throwable $exception) {
            error_log('WIRA UDINUS authentication error: ' . $exception->getMessage());
            $message = 'Terjadi kesalahan saat memproses login. Silakan coba kembali.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | WIRA UDINUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">WIRA UDINUS</a>
        <a class="btn btn-outline-primary btn-sm" href="index.php">Kembali ke Homepage</a>
    </div>
</nav>
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h3 fw-bold">Login WIRA UDINUS</h1>
                        <p class="text-secondary mb-0">Masuk menggunakan akun yang tersimpan di database.</p>
                    </div>

                    <?php if ($message !== ''): ?>
                        <div class="alert alert-<?= e($status) ?>" role="alert"><?= e($message) ?></div>
                    <?php endif; ?>

                    <?php if (!$dbReady): ?>
                        <div class="alert alert-warning" role="alert">
                            Database belum dapat dihubungkan. Import file <code>database.sql</code> dan periksa <code>config/database.php</code>.
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <div class="mb-3">
                            <label for="user" class="form-label">Username</label>
                            <input type="text" class="form-control" id="user" name="user" value="<?= e($inputUser) ?>" placeholder="Masukkan username" autocomplete="username" required>
                        </div>
                        <div class="mb-4">
                            <label for="pass" class="form-label">Password</label>
                            <input type="password" class="form-control" id="pass" name="pass" placeholder="Masukkan password" autocomplete="current-password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" <?= !$dbReady ? 'disabled' : '' ?>>Login</button>
                    </form>
                    <div class="small text-secondary text-center mt-4">
                        Akun demo setelah database diimpor: <strong>admin</strong> / <strong>123</strong>
                    </div>
                    <div class="text-center mt-3">
                        <a href="index.php" class="text-decoration-none">Kembali ke halaman utama</a>
                    </div>
                </div>
            </div>
            <p class="text-center text-secondary small mt-4">WIRA UDINUS &copy; <?= date('Y') ?></p>
        </div>
    </div>
</main>
</body>
</html>
