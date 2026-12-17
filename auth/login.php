<?php
require_once __DIR__ . "/../config/database.php";

if (!empty($_SESSION["user_id"])) {
    header("Location: ../index.php");
    exit;
}

$error = "";
$email = "";
$status = isset($_GET["status"]) && is_string($_GET["status"]) ? $_GET["status"] : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = post_str("email");
    $password = isset($_POST["password"]) && is_string($_POST["password"]) ? $_POST["password"] : "";

    if (!verify_csrf()) {
        $error = "Sesi formulir tidak valid. Silakan muat ulang halaman.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        $error = "Masukkan email yang valid dan password Anda.";
    } else {
        $stmt = mysqli_prepare(
            $db,
            "SELECT id_user, nama, email, password, role FROM users WHERE email = ? LIMIT 1"
        );

        if (!$stmt) {
            $error = "Terjadi kesalahan pada server. Silakan coba lagi.";
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user["password"])) {
                session_regenerate_id(true);
                $_SESSION["user_id"] = (int) $user["id_user"];
                $_SESSION["nama"] = $user["nama"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                header("Location: ../index.php?status=login-ok");
                exit;
            }

            $error = "Email atau password tidak sesuai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa | SMK Nusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../auth.css">
</head>
<body>
    <main class="auth-layout">
        <aside class="auth-side">
            <a href="../index.php" class="auth-brand">
                <span class="brand-emblem" aria-hidden="true">SN</span>
                <span>SMK Nusantara</span>
            </a>

            <div class="auth-side-body">
                <span class="side-pill">PPDB Online 2026/2027</span>
                <h1>Selamat Datang Calon Siswa.</h1>
                <p>Masuk ke akun PPDB Online SMK Nusantara untuk melanjutkan proses pendaftaran dan memantau status seleksi.</p>

                <ul class="side-points">
                    <li><span>&check;</span> Pantau status pendaftaran</li>
                    <li><span>&check;</span> Mendukung akun siswa dan admin</li>
                    <li><span>&check;</span> Terhubung ke <code>db_ppdb_smk</code></li>
                </ul>
            </div>

            <div class="auth-side-foot">
                <a href="../index.php">&larr; Kembali ke Beranda</a>
            </div>
        </aside>

        <section class="auth-main">
            <div class="auth-card">
                <a href="../index.php" class="mobile-back">&larr; Kembali ke Beranda</a>

                <span class="form-kicker">Portal Peserta Didik</span>
                <h2>Login Siswa</h2>
                <p class="form-sub">Masuk menggunakan email dan password yang telah didaftarkan.</p>

                <?php if ($status === "registered"): ?>
                    <div class="alert alert-success" role="status">
                        Akun berhasil dibuat! Silakan login dengan email dan password Anda.
                    </div>
                <?php endif; ?>

                <?php if ($error !== ""): ?>
                    <div class="alert alert-error" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="auth-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="control" value="<?= e($email) ?>" placeholder="nama@email.com" autocomplete="email" required>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" class="control" placeholder="Masukkan password" autocomplete="current-password" required>
                            <button type="button" class="toggle-pw" data-target="password" aria-label="Tampilkan password">Lihat</button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Masuk ke Akun &rarr;</button>
                </form>

                <div class="auth-switch">
                    Belum memiliki akun? <a href="register.php">Registrasi Siswa</a>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll(".toggle-pw").forEach((btn) => {
            btn.addEventListener("click", () => {
                const input = document.getElementById(btn.dataset.target);
                if (!input) return;
                const isHidden = input.type === "password";
                input.type = isHidden ? "text" : "password";
                btn.textContent = isHidden ? "Tutup" : "Lihat";
            });
        });
    </script>
</body>
</html>