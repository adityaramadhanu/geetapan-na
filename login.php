<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
startGeetapanSession();

if (!empty($_SESSION['authenticated'])) {
    header('Location: index.php');
    exit;
}

$authConfig = getGeetapanAuthConfig();
$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;

$error = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identityInput = $_POST['identity'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $tokenInput = $_POST['csrf_token'] ?? '';

    if (!is_string($identityInput) || !is_string($passwordInput) || !is_string($tokenInput)) {
        $error = 'Data formulir tidak valid. Periksa kembali lalu coba lagi.';
    } else {
        $identity = trim($identityInput);
        $password = $passwordInput;
        $submittedToken = $tokenInput;

        if (!hash_equals($csrfToken, $submittedToken)) {
            $error = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
        } elseif ($identity === '' || $password === '') {
            $error = 'Username/email dan kata sandi wajib diisi.';
        } elseif ($authConfig === null) {
            error_log('Geetapan Na login is not configured.');
            $error = 'Login belum dikonfigurasi. Hubungi administrator aplikasi.';
        } elseif (
            hash_equals(strtolower($authConfig['username']), strtolower($identity))
            && password_verify($password, $authConfig['password_hash'])
        ) {
            session_regenerate_id(true);
            $_SESSION['authenticated'] = true;
            $_SESSION['username'] = $authConfig['username'];
            $_SESSION['profile_name'] = $authConfig['name'];
            $_SESSION['authenticated_at'] = time();
            unset($_SESSION['csrf_token']);

            header('Location: index.php');
            exit;
        } else {
            $error = 'Username/email atau kata sandi tidak sesuai.';
        }
    }
}

function escapeHtml(string $value): string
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
    <title>Masuk — Geetapan Na</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="login.css" />
  </head>
  <body>
    <main class="login-layout">
      <section class="brand-panel" aria-label="Tentang Geetapan Na">
        <div class="brand-content">
          <a class="brand" href="index.html" aria-label="Geetapan Na">
            <span class="brand-mark" aria-hidden="true">G</span>
            <span class="brand-copy">
              <strong>geetapan na</strong>
              <small>RASA RUMAH, HANGAT</small>
            </span>
          </a>

          <div class="brand-message">
            <h1>Sistem POS Kasir</h1>
            <p>
              Selamat datang kembali. Kelola transaksi, menu, dan laporan harian
              dengan mudah dan hangat.
            </p>
          </div>

          <div class="brand-help" id="contact">
            <span>Butuh bantuan?</span>
            <a href="https://wa.me/6287786443002" target="_blank" rel="noreferrer">
              Hubungi pemilik ↗
            </a>
          </div>
        </div>
      </section>

      <section class="form-panel" aria-label="Form masuk">
        <div class="login-card">
          <div class="lock-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <rect x="5" y="10" width="14" height="11" rx="2" />
              <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3" />
            </svg>
          </div>

          <h2>Masuk ke Kasir</h2>
          <p class="card-description">Silakan masukkan akun Anda untuk memulai shift.</p>

          <?php if ($error !== ''): ?>
          <div class="form-error" role="alert"><?= escapeHtml($error) ?></div>
          <?php endif; ?>
          <?php if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1'): ?>
          <div class="form-success" role="status">Anda berhasil keluar dari aplikasi.</div>
          <?php endif; ?>

          <form id="loginForm" method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>" />

            <div class="field">
              <label for="identity">Username atau Email</label>
              <div class="input-wrap has-leading-icon">
                <svg class="field-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <circle cx="12" cy="8" r="3.5" />
                  <path d="M5 20a7 7 0 0 1 14 0" />
                </svg>
                <input
                  id="identity"
                  name="identity"
                  type="text"
                  value="<?= escapeHtml($identity) ?>"
                  placeholder="Masukkan username atau email"
                  autocomplete="username"
                  maxlength="254"
                  required
                />
              </div>
            </div>

            <div class="field">
              <label for="password">Kata Sandi</label>
              <div class="input-wrap">
                <input
                  id="password"
                  name="password"
                  type="password"
                  placeholder="Masukkan kata sandi"
                  autocomplete="current-password"
                  required
                />
                <button
                  class="password-toggle"
                  id="passwordToggle"
                  type="button"
                  aria-label="Tampilkan kata sandi"
                  aria-pressed="false"
                >
                  <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z" />
                    <circle cx="12" cy="12" r="2.5" />
                  </svg>
                </button>
              </div>
            </div>

            <div class="form-options">
              <label class="remember-option">
                <input type="checkbox" name="remember" value="1" />
                <span>Ingat saya</span>
              </label>
              <a href="https://wa.me/6287786443002" target="_blank" rel="noreferrer">
                Lupa kata sandi?
              </a>
            </div>

            <button class="submit-button" type="submit">Masuk</button>
          </form>

          <p class="manager-note">
            Masuk sebagai Admin?
            <a href="https://wa.me/6287786443002" target="_blank" rel="noreferrer">Hubungi Manajer</a>
          </p>
        </div>

        <footer class="form-footer">
          GEETAPAN NA <span aria-hidden="true">•</span> Data tersimpan otomatis di perangkat ini
        </footer>
      </section>
    </main>
    <script>
      const passwordInput = document.getElementById("password");
      const passwordToggle = document.getElementById("passwordToggle");

      passwordToggle.addEventListener("click", () => {
        const isVisible = passwordInput.type === "text";
        passwordInput.type = isVisible ? "password" : "text";
        passwordToggle.setAttribute("aria-pressed", String(!isVisible));
        passwordToggle.setAttribute(
          "aria-label",
          isVisible ? "Tampilkan kata sandi" : "Sembunyikan kata sandi"
        );
      });
    </script>
  </body>
</html>
