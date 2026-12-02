<?php
declare(strict_types=1);
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

const LAB       = ["Lab Dasar", "Lab Tenaga", "Lab Mikrokontroler", "Lab Jaringan", "Lab Robotika"];
const HARI      = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat"];
const PERALATAN = ["Proyektor", "Osiloskop", "Catu daya", "Komputer"];
const STATUS    = ["SEMUA", "TERSEDIA", "HAMPIR PENUH", "PENUH"];

// data awal: array multidimensi asosiatif
$dataAwal = [
    ["id" => "J01", "lab" => "Lab Dasar",          "kegiatan" => "Praktikum Rangkaian Listrik", "hari" => "Senin",  "jam" => 8,  "durasi" => 3, "peserta" => 28, "peralatan" => ["Osiloskop", "Catu daya"]],
    ["id" => "J02", "lab" => "Lab Dasar",          "kegiatan" => "Praktikum Elektronika Dasar", "hari" => "Selasa", "jam" => 13, "durasi" => 3, "peserta" => 20, "peralatan" => ["Osiloskop"]],
    ["id" => "J03", "lab" => "Lab Tenaga",         "kegiatan" => "Praktikum Mesin Listrik",     "hari" => "Senin",  "jam" => 10, "durasi" => 3, "peserta" => 30, "peralatan" => ["Catu daya"]],
    ["id" => "J04", "lab" => "Lab Tenaga",         "kegiatan" => "Praktikum Sistem Tenaga",     "hari" => "Rabu",   "jam" => 8,  "durasi" => 4, "peserta" => 24, "peralatan" => ["Catu daya", "Komputer"]],
    ["id" => "J05", "lab" => "Lab Mikrokontroler", "kegiatan" => "Praktikum Mikrokontroler",    "hari" => "Rabu",   "jam" => 13, "durasi" => 3, "peserta" => 27, "peralatan" => ["Komputer"]],
    ["id" => "J06", "lab" => "Lab Mikrokontroler", "kegiatan" => "Pelatihan Arduino",           "hari" => "Kamis",  "jam" => 15, "durasi" => 2, "peserta" => 15, "peralatan" => ["Komputer", "Proyektor"]],
    ["id" => "J07", "lab" => "Lab Jaringan",       "kegiatan" => "Praktikum Jaringan Komputer", "hari" => "Selasa", "jam" => 9,  "durasi" => 3, "peserta" => 30, "peralatan" => ["Komputer", "Proyektor"]],
    ["id" => "J08", "lab" => "Lab Jaringan",       "kegiatan" => "Ujian Sertifikasi",           "hari" => "Jumat",  "jam" => 8,  "durasi" => 2, "peserta" => 12, "peralatan" => ["Komputer"]],
    ["id" => "J09", "lab" => "Lab Dasar",          "kegiatan" => "Asistensi Praktikum",         "hari" => "Kamis",  "jam" => 16, "durasi" => 2, "peserta" => 10, "peralatan" => []],
    ["id" => "J10", "lab" => "Lab Tenaga",         "kegiatan" => "Penelitian Skripsi",          "hari" => "Jumat",  "jam" => 13, "durasi" => 3, "peserta" => 6,  "peralatan" => ["Osiloskop"]],
    ["id" => "J11", "lab" => "Lab Robotika",       "kegiatan" => "Praktikum IoT",               "hari" => "Rabu",   "jam" => 15, "durasi" => 3, "peserta" => 30, "peralatan" => ["Catu Daya"]],
];
$_SESSION['data'] ??= $dataAwal;

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function statusPemakaian(int $peserta, int $kapasitas = 30): string {
    if ($peserta >= $kapasitas) return "PENUH";
    elseif ($peserta >= $kapasitas * 0.8) return "HAMPIR PENUH";
    return "TERSEDIA";
}

function sesiHari(int $jam): string {
    return match (true) {
        $jam >= 15 => "SORE",
        $jam >= 12 => "SIANG",
        default    => "PAGI",
    };
}

function formatWaktu(int $jam, int $menit, float $durasi): string {
    $mulai = $jam * 60 + $menit;
    $selesai = $mulai + (int) round($durasi * 60);
    return sprintf("%02d.%02d-%02d.%02d", intdiv($mulai, 60), $mulai % 60,
                   intdiv($selesai, 60), $selesai % 60);
}

function rataRata(array $nilai): float {
    return round(array_sum($nilai) / count($nilai), 2);
}

function statistik(array $nilai): array
{
    return [
        "min"  => min($nilai),
        "maks" => max($nilai),
        "rata" => round(array_sum($nilai) / count($nilai), 2),
    ];
}

// ---- fungsi baru untuk modul input data ----
function teks(array $in, string $kunci): string {
    $v = $in[$kunci] ?? '';
    return is_string($v) ? trim($v) : '';
}

function idBaru(array $data): string {
    return "J" . sprintf("%02d", count($data) + 1);
}

function validasi(array $in): array {
    $err = [];

    $kegiatan = teks($in, 'kegiatan');
    if (strlen($kegiatan) < 5 || strlen($kegiatan) > 60)
        $err['kegiatan'] = "Kegiatan 5 sampai 60 karakter";

    $lab = teks($in, 'lab');
    if (!in_array($lab, LAB, true))
        $err['lab'] = "Pilih lab dari daftar";

    $hari = teks($in, 'hari');
    if (!in_array($hari, HARI, true))
        $err['hari'] = "Pilih hari dari daftar";

    $jam = $menit = false;
    if (preg_match('/^(\d{1,2})(?:[.:](\d{2}))?$/', teks($in, 'jam'), $m)) {
        $j = (int) $m[1];
        $mn = (int) ($m[2] ?? 0);
        if ($mn <= 59 && $j * 60 + $mn >= 7 * 60 && $j * 60 + $mn <= 17 * 60) {
            $jam = $j;
            $menit = $mn;
        }
    }
    if ($jam === false)
        $err['jam'] = "Jam mulai 07.00 s.d. 17.00 WIB (contoh: 08.30)";

    // durasi dalam jam
    $durasi = filter_var(str_replace(',', '.', teks($in, 'durasi')), FILTER_VALIDATE_FLOAT,
        ['options' => ['min_range' => 0.5, 'max_range' => 4]]);
    if ($durasi === false)
        $err['durasi'] = "Durasi berupa angka 0.5 s.d. 4 jam (contoh: 1.5)";
    elseif ($jam !== false && $jam * 60 + $menit + $durasi * 60 > 18 * 60)
        $err['durasi'] = "Kegiatan harus selesai paling lambat pukul 18.00";

    $peserta = filter_var(teks($in, 'peserta'), FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 40]]);
    if ($peserta === false)
        $err['peserta'] = "Peserta berupa angka 1 s.d. 40";

    $peralatan = array_values(array_intersect(
        array_filter((array) ($in['peralatan'] ?? []), 'is_string'), PERALATAN));

    return [[
        'lab' => $lab, 'kegiatan' => $kegiatan, 'hari' => $hari,
        'jam' => $jam, 'menit' => $menit, 'durasi' => $durasi, 'peserta' => $peserta,
        'peralatan' => $peralatan,
    ], $err];
}

// ---- kerangka halaman ----
function awal(string $judul): void {
    $halaman = basename($_SERVER['SCRIPT_NAME']); // untuk menandai menu aktif
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8">
<title><?= e($judul) ?> - Jadwal Pemakaian Lab</title>
<style>
body{font-family:Arial,sans-serif;margin:20px;color:#222}
nav a{margin-right:6px;padding:6px 12px;border-radius:6px;text-decoration:none;color:#1a56db}
nav a:hover{background:#e8eefc}
nav a.aktif{background:#1a56db;color:#fff;font-weight:bold}
.ok{background:#e6f4ea;border:1px solid #9bd0a7;padding:6px 10px}
.err{background:#fdecea;border:1px solid #e3a09a;padding:6px 10px}
small{color:#b00020}
td,th{padding:4px 8px}
</style></head><body>
<nav>
<a href="index.php" <?= $halaman === 'index.php' ? 'class="aktif" aria-current="page"' : '' ?>>Jadwal</a>
<a href="tambah.php" <?= $halaman === 'tambah.php' ? 'class="aktif" aria-current="page"' : '' ?>>Tambah jadwal</a>
<a href="pengaturan.php" <?= $halaman === 'pengaturan.php' ? 'class="aktif" aria-current="page"' : '' ?>>Pengaturan</a>
<?php if (isset($_SESSION['user'])): ?>
<a href="logout.php">Logout (<?= e($_SESSION['user']) ?>)</a>
<?php else: ?>
<a href="login.php" <?= $halaman === 'login.php' ? 'class="aktif" aria-current="page"' : '' ?>>Login</a>
<?php endif; ?>
</nav><hr>
<?php }

function akhir(): void { echo "</body></html>"; }
