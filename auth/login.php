
<?php
// IT Helpdesk - Login Page
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | HelpDesk+</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>

<div class="auth-wrapper">

    <!-- Left Branding Panel -->
    <section class="auth-brand">

        <div class="brand-logo">
            <span class="logo-icon">H</span>
            <span>HelpDesk+</span>
        </div>

        <div class="brand-content">
            <span class="brand-tag">IT SUPPORT PLATFORM</span>

            <h1>Dukungan yang tepat.<br>
                Kerja lebih lancar.</h1>

            <p>
                Dapatkan bantuan IT dengan mudah melalui
                satu platform yang cepat dan terorganisir.
            </p>

            <div class="brand-features">
                <div class="feature-item">
                    <span>✓</span>
                    <div>
                        <strong>Laporan Terorganisir</strong>
                        <small>Pantau semua permintaan IT kamu.</small>
                    </div>
                </div>

                <div class="feature-item">
                    <span>✓</span>
                    <div>
                        <strong>Penanganan Lebih Cepat</strong>
                        <small>Tim IT siap membantu permasalahanmu.</small>
                    </div>
                </div>

                <div class="feature-item">
                    <span>✓</span>
                    <div>
                        <strong>Pantau Status Tiket</strong>
                        <small>Ketahui perkembangan laporanmu.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="brand-footer">
            © 2026 HelpDesk+. All rights reserved.
        </div>

    </section>

    <!-- Right Login Panel -->
    <section class="auth-form-section">

        <div class="auth-form-container">

            <div class="form-heading">
                <span class="welcome-icon">✦</span>

                <h2>Selamat datang kembali!</h2>

                <p>
                    Masuk ke akun kamu untuk melanjutkan.
                </p>
            </div>

            <form method="POST" action="login.php">

                <div class="form-group">
                    <label for="email">Alamat Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-group">
                    <div class="password-label">
                        <label for="password">Password</label>

                        <a href="forgot-password.php">
                            Lupa password?
                        </a>
                    </div>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="login-button">
                    Masuk ke Akun
                </button>

            </form>

            <div class="register-text">
                Belum punya akun?
                <a href="register.php">Daftar sekarang</a>
            </div>

            <div class="form-security">
                <span>🔒</span>
                Koneksi dan informasi akun kamu dilindungi.
            </div>

        </div>

    </section>

</div>

</body>
</html>
