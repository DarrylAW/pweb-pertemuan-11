<?php
require_once __DIR__ . "/../config/database.php";

if (!empty($_SESSION["user_id"])) {
    header("Location: ../index.php");
    exit;
}

$errors = [];
$old = [
    "nama" => "",
    "email" => "",
    "no_hp" => "",
    "nisn" => "",
    "jenis_kelamin" => "",
    "tempat_lahir" => "",
    "tanggal_lahir" => "",
    "sekolah_asal" => "",
    "alamat" => "",
    "setuju" => false
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $old["nama"] = post_str("nama");
    $old["email"] = post_str("email");
    $old["no_hp"] = post_str("no_hp");
    $old["nisn"] = post_str("nisn");
    $old["jenis_kelamin"] = post_str("jenis_kelamin");
    $old["tempat_lahir"] = post_str("tempat_lahir");
    $old["tanggal_lahir"] = post_str("tanggal_lahir");
    $old["sekolah_asal"] = post_str("sekolah_asal");
    $old["alamat"] = post_str("alamat");
    $old["setuju"] = isset($_POST["setuju"]);

    $password = isset($_POST["password"]) && is_string($_POST["password"]) ? $_POST["password"] : "";
    $confirmPassword = isset($_POST["confirm_password"]) && is_string($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";

    if (!verify_csrf()) {
        $errors[] = "Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.";
    }
    if ($old["nama"] === "" || strlen($old["nama"]) > 100) {
        $errors[] = "Nama lengkap wajib diisi (maksimal 100 karakter).";
    }
    if (!filter_var($old["email"], FILTER_VALIDATE_EMAIL) || strlen($old["email"]) > 100) {
        $errors[] = "Masukkan alamat email aktif yang valid.";
    }
    if (!preg_match("/^[0-9+\-\s]{8,20}$/", $old["no_hp"])) {
        $errors[] = "Nomor HP/WhatsApp tidak valid.";
    }
    if (!preg_match("/^\d{8,20}$/", $old["nisn"])) {
        $errors[] = "NISN wajib berupa angka (8 hingga 20 digit).";
    }
    if (!in_array($old["jenis_kelamin"], ["L", "P"], true)) {
        $errors[] = "Pilih jenis kelamin terlebih dahulu.";
    }
    if ($old["tempat_lahir"] === "" || strlen($old["tempat_lahir"]) > 100) {
        $errors[] = "Tempat lahir wajib diisi.";
    }
    $dateObj = DateTime::createFromFormat("Y-m-d", $old["tanggal_lahir"]);
    if (!$dateObj || $dateObj->format("Y-m-d") !== $old["tanggal_lahir"]) {
        $errors[] = "Tanggal lahir wajib diisi dengan format yang benar.";
    }
    if ($old["sekolah_asal"] === "" || strlen($old["sekolah_asal"]) > 100) {
        $errors[] = "Sekolah asal wajib diisi.";
    }
    if ($old["alamat"] === "") {
        $errors[] = "Alamat tempat tinggal wajib diisi.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password minimal terdiri dari 6 karakter.";
    } elseif ($password !== $confirmPassword) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }
    if (!$old["setuju"]) {
        $errors[] = "Centang pernyataan kebenaran data terlebih dahulu.";
    }

    // Cek duplikasi email dan NISN
    if (empty($errors)) {
        $stmtEmail = mysqli_prepare($db, "SELECT id_user FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtEmail, "s", $old["email"]);
        mysqli_stmt_execute($stmtEmail);
        mysqli_stmt_store_result($stmtEmail);
        if (mysqli_stmt_num_rows($stmtEmail) > 0) {
            $errors[] = "Email tersebut sudah terdaftar. Silakan gunakan email lain atau login.";
        }
        mysqli_stmt_close($stmtEmail);

        $stmtNisn = mysqli_prepare($db, "SELECT id_siswa FROM siswa WHERE nisn = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtNisn, "s", $old["nisn"]);
        mysqli_stmt_execute($stmtNisn);
        mysqli_stmt_store_result($stmtNisn);
        if (mysqli_stmt_num_rows($stmtNisn) > 0) {
            $errors[] = "NISN tersebut sudah terdaftar dalam sistem.";
        }
        mysqli_stmt_close($stmtNisn);
    }

    // Simpan ke users & siswa dalam satu transaksi
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_begin_transaction($db);

        try {
            $stmtUser = mysqli_prepare(
                $db,
                "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'siswa')"
            );
            if (!$stmtUser) {
                throw new RuntimeException("Prepare users gagal.");
            }
            mysqli_stmt_bind_param($stmtUser, "sss", $old["nama"], $old["email"], $passwordHash);
            if (!mysqli_stmt_execute($stmtUser)) {
                $errno = mysqli_errno($db);
                mysqli_stmt_close($stmtUser);
                throw new RuntimeException("Insert users gagal.", $errno);
            }
            $idUser = (int) mysqli_insert_id($db);
            mysqli_stmt_close($stmtUser);

            $stmtSiswa = mysqli_prepare(
                $db,
                "INSERT INTO siswa (id_user, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, no_hp, sekolah_asal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmtSiswa) {
                throw new RuntimeException("Prepare siswa gagal.");
            }
            mysqli_stmt_bind_param(
                $stmtSiswa,
                "isssssss",
                $idUser,
                $old["nisn"],
                $old["tempat_lahir"],
                $old["tanggal_lahir"],
                $old["jenis_kelamin"],
                $old["alamat"],
                $old["no_hp"],
                $old["sekolah_asal"]
            );
            if (!mysqli_stmt_execute($stmtSiswa)) {
                $errno = mysqli_errno($db);
                mysqli_stmt_close($stmtSiswa);
                throw new RuntimeException("Insert siswa gagal.", $errno);
            }
            mysqli_stmt_close($stmtSiswa);

            mysqli_commit($db);
            header("Location: login.php?status=registered");
            exit;
        } catch (Throwable $ex) {
            mysqli_rollback($db);
            if ($ex->getCode() === 1062) {
                $errors[] = "Email atau NISN sudah digunakan oleh akun lain.";
            } else {
                $errors[] = "Terjadi kesalahan saat menyimpan pendaftaran. Silakan coba lagi.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Siswa | SMK Nusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../auth.css">
</head>
<body>
    <main class="auth-layout auth-layout-wide">
        <aside class="auth-side">
            <a href="../index.php" class="auth-brand">
                <span class="brand-emblem" aria-hidden="true">SN</span>
                <span>SMK Nusantara</span>
            </a>

            <div class="auth-side-body">
                <span class="side-pill">PPDB Online 2026/2027</span>
                <h1>Mulai Langkah Menuju Masa Depan.</h1>
                <p>Buat akun calon siswa untuk memulai pendaftaran di SMK Nusantara. Pastikan data yang diisi benar dan aktif.</p>

                <ul class="side-points">
                    <li><span>1</span> Gunakan email aktif &amp; NISN valid</li>
                    <li><span>2</span> Lengkapi biodata dasar calon siswa</li>
                    <li><span>3</span> Lanjutkan tahapan pendaftaran setelah login</li>
                </ul>
            </div>

            <div class="auth-side-foot">
                <a href="../index.php">&larr; Kembali ke Beranda</a>
            </div>
        </aside>

        <section class="auth-main">
            <div class="auth-card auth-card-wide">
                <a href="../index.php" class="mobile-back">&larr; Kembali ke Beranda</a>

                <span class="form-kicker">Portal Peserta Didik</span>
                <h2>Registrasi Siswa</h2>
                <p class="form-sub">Isi formulir berikut untuk membuat akun PPDB Online SMK Nusantara.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error" role="alert">
                        <strong>Periksa kembali data berikut:</strong>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php" class="auth-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="field">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" class="control" value="<?= e($old["nama"]) ?>" placeholder="Masukkan nama sesuai ijazah" maxlength="100" required>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="email">Email Aktif</label>
                            <input type="email" id="email" name="email" class="control" value="<?= e($old["email"]) ?>" placeholder="nama@email.com" maxlength="100" autocomplete="email" required>
                        </div>
                        <div class="field">
                            <label for="no_hp">Nomor HP / WhatsApp</label>
                            <input type="tel" id="no_hp" name="no_hp" class="control" value="<?= e($old["no_hp"]) ?>" placeholder="081234567890" maxlength="20" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="nisn">NISN</label>
                            <input type="text" id="nisn" name="nisn" class="control" inputmode="numeric" value="<?= e($old["nisn"]) ?>" placeholder="Masukkan 10 digit NISN" maxlength="20" required>
                        </div>
                        <div class="field">
                            <label for="jenis_kelamin">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="control" required>
                                <option value="">Pilih jenis kelamin</option>
                                <option value="L" <?= $old["jenis_kelamin"] === "L" ? "selected" : "" ?>>Laki-laki</option>
                                <option value="P" <?= $old["jenis_kelamin"] === "P" ? "selected" : "" ?>>Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="tempat_lahir">Tempat Lahir</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir" class="control" value="<?= e($old["tempat_lahir"]) ?>" placeholder="Kota / Kabupaten" maxlength="100" required>
                        </div>
                        <div class="field">
                            <label for="tanggal_lahir">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="control" value="<?= e($old["tanggal_lahir"]) ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="sekolah_asal">Sekolah Asal</label>
                        <input type="text" id="sekolah_asal" name="sekolah_asal" class="control" value="<?= e($old["sekolah_asal"]) ?>" placeholder="Nama SMP / MTs asal" maxlength="100" required>
                    </div>

                    <div class="field">
                        <label for="alamat">Alamat Tempat Tinggal</label>
                        <textarea id="alamat" name="alamat" class="control control-textarea" placeholder="Alamat lengkap sesuai Kartu Keluarga" required><?= e($old["alamat"]) ?></textarea>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="password">Password</label>
                            <div class="password-wrap">
                                <input type="password" id="password" name="password" class="control" placeholder="Minimal 6 karakter" autocomplete="new-password" required>
                                <button type="button" class="toggle-pw" data-target="password" aria-label="Tampilkan password">Lihat</button>
                            </div>
                        </div>
                        <div class="field">
                            <label for="confirm_password">Konfirmasi Password</label>
                            <div class="password-wrap">
                                <input type="password" id="confirm_password" name="confirm_password" class="control" placeholder="Ulangi password" autocomplete="new-password" required>
                                <button type="button" class="toggle-pw" data-target="confirm_password" aria-label="Tampilkan konfirmasi password">Lihat</button>
                            </div>
                        </div>
                    </div>

                    <label class="check-row">
                        <input type="checkbox" name="setuju" <?= $old["setuju"] ? "checked" : "" ?> required>
                        <span>Saya menyatakan data yang diisi benar dan bersedia mengikuti ketentuan PPDB SMK Nusantara.</span>
                    </label>

                    <button type="submit" class="btn-submit">Buat Akun &rarr;</button>
                </form>

                <div class="auth-switch">
                    Sudah memiliki akun? <a href="login.php">Login Siswa</a>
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