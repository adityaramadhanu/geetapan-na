<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
startGeetapanSession();

if (empty($_SESSION['authenticated'])) {
    header('Location: login.php');
    exit;
}

$authConfig = getGeetapanAuthConfig();
if ($authConfig === null) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;
$name = $authConfig['name'];
$username = $authConfig['username'];
$error = '';
$success = isset($_GET['saved']) && $_GET['saved'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $nameInput = $_POST['name'] ?? '';
    $usernameInput = $_POST['username'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        !is_string($submittedToken)
        || !is_string($nameInput)
        || !is_string($usernameInput)
        || !is_string($currentPassword)
        || !is_string($newPassword)
        || !is_string($confirmPassword)
    ) {
        $error = 'Data formulir tidak valid. Periksa kembali lalu coba lagi.';
    } else {
        $name = trim($nameInput);
        $username = trim($usernameInput);

        if (!hash_equals($csrfToken, $submittedToken)) {
            $error = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
        } elseif ($name === '' || strlen($name) > 80 || $username === '' || strlen($username) > 254) {
            $error = 'Nama wajib diisi (maksimal 80 karakter) dan username/email wajib diisi.';
        } elseif (!password_verify($currentPassword, $authConfig['password_hash'])) {
            $error = 'Kata sandi saat ini tidak sesuai.';
        } elseif (
            ($newPassword !== '' || $confirmPassword !== '')
            && (strlen($newPassword) < 12 || !hash_equals($newPassword, $confirmPassword))
        ) {
            $error = 'Kata sandi baru harus minimal 12 karakter dan kedua isian harus sama.';
        } else {
            $passwordHash = $newPassword === ''
                ? $authConfig['password_hash']
                : password_hash($newPassword, PASSWORD_DEFAULT);

            try {
                saveGeetapanAuthConfig([
                    'name' => $name,
                    'username' => $username,
                    'password_hash' => $passwordHash,
                ]);
                session_regenerate_id(true);
                $_SESSION['username'] = $username;
                $_SESSION['profile_name'] = $name;
                unset($_SESSION['csrf_token']);

                header('Location: profile.php?saved=1');
                exit;
            } catch (RuntimeException $exception) {
                error_log($exception->getMessage());
                $error = 'Pengaturan profil tidak dapat disimpan. Periksa izin tulis folder aplikasi.';
            }
        }
    }
}

function escapeProfileHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#1C382B" />
    <title>Pengaturan Profil — Geetapan Na</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="login.css" />
    <link rel="stylesheet" href="profile.css" />
  </head>
  <body>
    <main class="profile-shell">
      <header class="profile-header">
        <a class="profile-brand" href="index.php">
          <span class="profile-brand-mark">G</span>
          <span>geetapan na</span>
        </a>
        <a class="back-link" href="index.php">← Kembali ke kasir</a>
      </header>

      <section class="login-card profile-card">
        <div class="lock-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="8" r="3.5" />
            <path d="M5 20a7 7 0 0 1 14 0" />
          </svg>
        </div>
        <h1>Pengaturan Profil</h1>
        <p class="card-description">Perbarui nama, username, dan kata sandi akun kasir Anda.</p>

        <?php if ($error !== ''): ?>
        <div class="form-error" role="alert"><?= escapeProfileHtml($error) ?></div>
        <?php elseif ($success): ?>
        <div class="form-success" role="status">Pengaturan profil berhasil disimpan.</div>
        <?php endif; ?>

        <form method="post" action="profile.php">
          <input type="hidden" name="csrf_token" value="<?= escapeProfileHtml($csrfToken) ?>" />

          <div class="field">
            <label for="name">Nama profil</label>
            <div class="input-wrap">
              <input id="name" name="name" type="text" value="<?= escapeProfileHtml($name) ?>" maxlength="80" autocomplete="name" required />
            </div>
          </div>

          <div class="field">
            <label for="username">Username atau Email</label>
            <div class="input-wrap">
              <input id="username" name="username" type="text" value="<?= escapeProfileHtml($username) ?>" maxlength="254" autocomplete="username" required />
            </div>
          </div>

          <div class="field">
            <label for="current_password">Kata sandi saat ini</label>
            <div class="input-wrap">
              <input id="current_password" name="current_password" type="password" autocomplete="current-password" required />
            </div>
          </div>

          <div class="profile-password-heading">
            <strong>Ganti kata sandi</strong>
            <span>Opsional, minimal 12 karakter</span>
          </div>
          <div class="field">
            <label for="new_password">Kata sandi baru</label>
            <div class="input-wrap">
              <input id="new_password" name="new_password" type="password" minlength="12" autocomplete="new-password" />
            </div>
          </div>

          <div class="field">
            <label for="confirm_password">Ulangi kata sandi baru</label>
            <div class="input-wrap">
              <input id="confirm_password" name="confirm_password" type="password" minlength="12" autocomplete="new-password" />
            </div>
          </div>

          <div class="profile-actions">
            <a class="cancel-link" href="index.php">Batal</a>
            <button class="submit-button" type="submit">Simpan perubahan</button>
          </div>
        </form>
      </section>

      <footer class="profile-footer">GEETAPAN NA <span aria-hidden="true">•</span> Pengaturan akun kasir</footer>
    </main>
  </body>
</html>
