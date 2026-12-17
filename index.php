<?php
require_once __DIR__ . "/config/database.php";

$totalSiswa = 0;
$totalJurusan = 0;
$jurusanList = [];

$resSiswa = mysqli_query($db, "SELECT COUNT(*) AS total FROM siswa");
if ($resSiswa) {
    $totalSiswa = (int) (mysqli_fetch_assoc($resSiswa)["total"] ?? 0);
}

$resJurusanCount = mysqli_query($db, "SELECT COUNT(*) AS total FROM jurusan");
if ($resJurusanCount) {
    $totalJurusan = (int) (mysqli_fetch_assoc($resJurusanCount)["total"] ?? 0);
}

$resJurusan = mysqli_query($db,
    "SELECT kode_jurusan, nama_jurusan, kuota FROM jurusan ORDER BY nama_jurusan ASC LIMIT 6"
);
if ($resJurusan) {
    while ($row = mysqli_fetch_assoc($resJurusan)) {
        $jurusanList[] =$row;
    }
}

$isLoggedIn = !empty($_SESSION["user_id"]);
$userName = $isLoggedIn ? (string) ($_SESSION["nama"] ?? "Pengguna") : "";
$userEmail = $isLoggedIn ? (string) ($_SESSION["email"] ?? "") : "";
$userRole = $isLoggedIn ? (string) ($_SESSION["role"] ?? "siswa") : "";

$status = isset($_GET["status"]) && is_string($_GET["status"]) ? $_GET["status"] : "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPDB Online | SMK Nusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Navbar -->
    <header class="site-header">
        <div class="container nav-inner">
            <a href="index.php" class="brand">
                <span class="brand-emblem" aria-hidden="true">SN</span>
                <span class="brand-text">
                    <strong>SMK Nusantara</strong>
                    <small>PPDB Online 2026/2027</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Buka navigasi" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M4 7h16"></path>
                    <path d="M4 12h16"></path>
                    <path d="M4 17h16"></path>
                </svg>
            </button>

            <nav class="nav-menu" id="nav-menu" aria-label="Navigasi utama">
                <ul class="nav-links">
                    <li><a href="#beranda">Beranda</a></li>
                    <li><a href="#informasi">Informasi</a></li>
                    <li><a href="#panduan">Panduan</a></li>
                    <li><a href="#kontak">Kontak</a></li>
                </ul>

                <div class="nav-actions">
                    <?php if ($isLoggedIn): ?>
                        <span class="user-chip">
                            <span class="user-dot" aria-hidden="true"></span>
                            <?= e($userName) ?> (<?= e(ucfirst($userRole)) ?>)
                        </span>
                        <a href="auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn btn-outline btn-sm">Login</a>
                        <a href="auth/register.php" class="btn btn-gold btn-sm">Daftar</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <main id="beranda">
        <!-- Flash Status -->
        <?php if ($status === "login-ok" && $isLoggedIn): ?>
            <div class="container flash-wrap">
                <div class="flash flash-success" role="status">
                    Berhasil masuk sebagai <strong><?= e($userName) ?></strong> (<?= e(ucfirst($userRole)) ?>).
                </div>
            </div>
        <?php elseif ($status === "logout"): ?>
            <div class="container flash-wrap">
                <div class="flash flash-info" role="status">
                    Anda telah keluar dari akun PPDB Online.
                </div>
            </div>
        <?php endif; ?>

        <!-- Hero Editorial Asimetris -->
        <section class="hero">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <span class="eyebrow">Penerimaan Peserta Didik Baru</span>
                    <h1>PPDB Online<br><span>SMK Nusantara</span></h1>
                    <p class="hero-lead">
                        Sistem penerimaan peserta didik baru secara daring Tahun Ajaran <strong>2026/2027</strong>. Buat akun siswa, lengkapi biodata, dan pantau progres pendaftaran secara transparan dari satu portal.
                    </p>

                    <div class="hero-cta">
                        <?php if ($isLoggedIn): ?>
                            <a href="#panduan" class="btn btn-gold">Lihat Panduan PPDB &rarr;</a>
                            <a href="auth/logout.php" class="btn btn-soft">Keluar Akun</a>
                        <?php else: ?>
                            <a href="auth/register.php" class="btn btn-gold">Daftar Sekarang &rarr;</a>
                            <a href="auth/login.php" class="btn btn-soft">Sudah Punya Akun?</a>
                        <?php endif; ?>
                    </div>
                </div>

                <aside class="hero-panel" aria-label="Ringkasan portal PPDB">
                    <div class="panel-header">
                        <span class="panel-badge">TA 2026/2027 &bull; Status Portal</span>
                        <?php if ($isLoggedIn): ?>
                            <h2>Sesi Aktif</h2>
                            <p>Masuk sebagai <strong><?= e($userName) ?></strong> (<?= e($userEmail) ?>). Tahap berikutnya adalah pengisian pilihan jurusan dan unggah berkas.</p>
                        <?php else: ?>
                            <h2>Ringkasan Pendaftaran</h2>
                            <p>Pastikan Anda menyiapkan alamat email aktif dan NISN valid sebelum melakukan registrasi akun siswa.</p>
                        <?php endif; ?>
                    </div>

                    <div class="stat-grid">
                        <div class="stat-item">
                            <strong><?= $totalSiswa ?></strong>
                            <span>Akun siswa terdaftar</span>
                        </div>
                        <div class="stat-item">
                            <strong><?= $totalJurusan > 0 ?$totalJurusan : "—" ?></strong>
                            <span>Program keahlian</span>
                        </div>
                    </div>

                    <div class="panel-footer">
                        <span>Pengumuman: <strong>26 Juni 2026</strong></span>
                        <a href="#jadwal">Jadwal &rarr;</a>
                    </div>
                </aside>
            </div>
        </section>

        <!-- Akses Cepat -->
        <section class="quick-strip" aria-label="Akses cepat">
            <div class="container quick-grid">
                <a href="<?= $isLoggedIn ? '#panduan' : 'auth/register.php' ?>" class="quick-card">
                    <span class="quick-num">01</span>
                    <div>
                        <strong>Daftar Sekarang</strong>
                        <p>Buat akun dan mulai proses pendaftaran PPDB.</p>
                    </div>
                </a>
                <a href="#informasi" class="quick-card">
                    <span class="quick-num">02</span>
                    <div>
                        <strong>Informasi PPDB</strong>
                        <p>Ketahui jadwal, keunggulan, dan alur seleksi.</p>
                    </div>
                </a>
                <a href="#panduan" class="quick-card">
                    <span class="quick-num">03</span>
                    <div>
                        <strong>Panduan Pendaftaran</strong>
                        <p>Ikuti lima langkah mudah mendaftar daring.</p>
                    </div>
                </a>
                <a href="#kontak" class="quick-card">
                    <span class="quick-num">04</span>
                    <div>
                        <strong>Kontak Sekolah</strong>
                        <p>Hubungi panitia untuk informasi lebih lanjut.</p>
                    </div>
                </a>
            </div>
        </section>

        <!-- Tentang PPDB Online -->
        <section id="informasi" class="section">
            <div class="container">
                <div class="about-layout">
                    <div class="about-lead">
                        <span class="section-kicker">Selamat Datang di Sekolah Kami</span>
                        <h2>Tentang PPDB Online SMK Nusantara</h2>
                        <p>
                            PPDB Online SMK Nusantara memudahkan calon siswa mendaftar tanpa antre, mengunggah dokumen persyaratan, dan memantau hasil seleksi secara akurat. Seluruh akun dan biodata tersimpan langsung di database relasional <code>db_ppdb_smk</code>.
                        </p>
                    </div>

                    <div class="pillar-grid">
                        <article class="pillar-card">
                            <span class="pillar-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/></svg>
                            </span>
                            <h3>Mudah Daftar Online</h3>
                            <p>Registrasi dapat dilakukan langsung dari peramban komputer maupun ponsel.</p>
                        </article>
                        <article class="pillar-card">
                            <span class="pillar-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                            </span>
                            <h3>Aman &amp; Terpercaya</h3>
                            <p>Password dienkripsi menggunakan <code>password_hash</code> dan sesi dilindungi validasi.</p>
                        </article>
                        <article class="pillar-card">
                            <span class="pillar-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            </span>
                            <h3>Proses Cepat</h3>
                            <p>Pembuatan akun dan penyimpanan biodata berlangsung dalam satu transaksi database.</p>
                        </article>
                        <article class="pillar-card">
                            <span class="pillar-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19h16"/><path d="M7 15v-5"/><path d="M12 15V7"/><path d="M17 15v-3"/></svg>
                            </span>
                            <h3>Transparan &amp; Terukur</h3>
                            <p>Tahapan jadwal dan status seleksi disajikan terstruktur agar mudah dipantau.</p>
                        </article>
                    </div>
                </div>

                <!-- Program Keahlian (tampil otomatis jika tabel jurusan sudah terisi) -->
                <?php if (count($jurusanList) > 0): ?>
                    <div class="jurusan-block">
                        <div class="sub-head">
                            <span class="section-kicker">Database Jurusan</span>
                            <h3>Program Keahlian Tersedia</h3>
                        </div>
                        <div class="jurusan-grid">
                            <?php foreach ($jurusanList as$j): ?>
                                <article class="jurusan-card">
                                    <span class="code-pill"><?= e($j["kode_jurusan"]) ?></span>
                                    <h4><?= e($j["nama_jurusan"]) ?></h4>
                                    <p>Kuota penerimaan: <strong><?= (int) $j["kuota"] ?></strong> siswa</p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Jadwal PPDB -->
        <section id="jadwal" class="section section-tint">
            <div class="container">
                <div class="schedule-card">
                    <div class="schedule-title">
                        <span class="panel-badge">Jadwal PPDB</span>
                        <h2>Tahun Ajaran 2026/2027</h2>
                    </div>

                    <div class="schedule-track">
                        <div class="schedule-step">
                            <span class="track-dot"></span>
                            <strong>Pendaftaran</strong>
                            <small>1 &ndash; 20 Juni 2026</small>
                        </div>
                        <div class="schedule-step">
                            <span class="track-dot"></span>
                            <strong>Verifikasi</strong>
                            <small>1 &ndash; 22 Juni 2026</small>
                        </div>
                        <div class="schedule-step">
                            <span class="track-dot"></span>
                            <strong>Seleksi</strong>
                            <small>23 &ndash; 25 Juni 2026</small>
                        </div>
                        <div class="schedule-step">
                            <span class="track-dot dot-gold"></span>
                            <strong>Pengumuman</strong>
                            <small>26 Juni 2026</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Panduan & Kontak -->
        <section id="panduan" class="section">
            <div class="container split-info">
                <div class="info-card">
                    <span class="section-kicker">Langkah Mudah</span>
                    <h2>Panduan Pendaftaran</h2>
                    <ol class="stepper">
                        <li>
                            <span class="step-num">1</span>
                            <div>
                                <h3>Buat akun</h3>
                                <p>Daftarkan email aktif dan buat password untuk masuk ke portal.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-num">2</span>
                            <div>
                                <h3>Isi biodata</h3>
                                <p>Lengkapi identitas calon siswa sesuai dokumen resmi.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-num">3</span>
                            <div>
                                <h3>Unggah berkas</h3>
                                <p>Siapkan dan unggah dokumen persyaratan yang diminta panitia.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-num">4</span>
                            <div>
                                <h3>Pilih jurusan</h3>
                                <p>Tentukan program keahlian pilihan sesuai minat Anda.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-num">5</span>
                            <div>
                                <h3>Cek hasil</h3>
                                <p>Pantau status pendaftaran dan pengumuman hasil seleksi.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="info-card contact-card" id="kontak">
                    <span class="section-kicker">Butuh Bantuan?</span>
                    <h2>Kontak Sekolah</h2>
                    <p class="contact-desc">Silakan hubungi panitia PPDB SMK Nusantara untuk memperoleh informasi lebih lanjut.</p>

                    <ul class="contact-list">
                        <li>
                            <span class="contact-label">Alamat</span>
                            <strong>Jl. Pendidikan No. 10, Sidoarjo, Jawa Timur</strong>
                        </li>
                        <li>
                            <span class="contact-label">Telepon</span>
                            <strong>(031) 1234 5678</strong>
                        </li>
                        <li>
                            <span class="contact-label">Email</span>
                            <strong>ppdb@smknusantara.sch.id</strong>
                        </li>
                    </ul>
                    <p class="contact-note">Informasi jadwal dan kontak di atas merupakan data contoh dan dapat disesuaikan dengan data resmi sekolah.</p>
                </div>
            </div>
        </section>

        <!-- Dual Access Card (Login & Registrasi) -->
        <?php if (!$isLoggedIn): ?>
            <section class="section section-compact">
                <div class="container dual-grid">
                    <div class="access-card access-navy">
                        <div>
                            <span class="panel-badge">Sudah Terdaftar</span>
                            <h3>Login Siswa</h3>
                            <p>Sudah memiliki akun PPDB Online? Masuk untuk memeriksa akun Anda.</p>
                        </div>
                        <a href="auth/login.php" class="btn btn-light">Masuk ke Akun &rarr;</a>
                    </div>
                    <div class="access-card access-gold">
                        <div>
                            <span class="badge-dark">Calon Siswa Baru</span>
                            <h3>Registrasi Siswa</h3>
                            <p>Belum memiliki akun? Buat akun baru dan mulai pendaftaran sekarang.</p>
                        </div>
                        <a href="auth/register.php" class="btn btn-navy">Daftar Akun &rarr;</a>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <span class="brand-emblem brand-emblem-sm" aria-hidden="true">SN</span>
                <strong>SMK Nusantara</strong>
            </div>
            <p>PPDB Online SMK Nusantara &mdash; Tahun Ajaran 2026/2027</p>
            <small>Informasi jadwal dan kontak pada contoh ini dapat disesuaikan dengan data resmi sekolah.</small>
        </div>
    </footer>

    <script>
        const navToggle = document.getElementById("nav-toggle");
        const navMenu = document.getElementById("nav-menu");
        if (navToggle && navMenu) {
            navToggle.addEventListener("click", () => {
                const open = navMenu.classList.toggle("is-open");
                navToggle.setAttribute("aria-expanded", String(open));
            });
            navMenu.querySelectorAll("a").forEach((link) => {
                link.addEventListener("click", () => {
                    navMenu.classList.remove("is-open");
                    navToggle.setAttribute("aria-expanded", "false");
                });
            });
        }
    </script>
</body>
</html>