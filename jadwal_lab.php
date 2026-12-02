<?php
declare(strict_types=1);

$data = [
    ["id" => "J01", "lab" => "Lab Dasar",         "kegiatan" => "Praktikum Rangkaian Listrik", "hari" => "Senin",  "jam" => 8,  "durasi" => 3, "peserta" => 28],
    ["id" => "J02", "lab" => "Lab Dasar",         "kegiatan" => "Praktikum Elektronika Dasar", "hari" => "Selasa", "jam" => 13, "durasi" => 3, "peserta" => 20],
    ["id" => "J03", "lab" => "Lab Tenaga",        "kegiatan" => "Praktikum Mesin Listrik",     "hari" => "Senin",  "jam" => 10, "durasi" => 3, "peserta" => 30],
    ["id" => "J04", "lab" => "Lab Tenaga",        "kegiatan" => "Praktikum Sistem Tenaga",     "hari" => "Rabu",   "jam" => 8,  "durasi" => 4, "peserta" => 24],
    ["id" => "J05", "lab" => "Lab Mikrokontroler","kegiatan" => "Praktikum Mikrokontroler",    "hari" => "Rabu",   "jam" => 13, "durasi" => 3, "peserta" => 27],
    ["id" => "J06", "lab" => "Lab Mikrokontroler","kegiatan" => "Pelatihan Arduino",           "hari" => "Kamis",  "jam" => 15, "durasi" => 2, "peserta" => 15],
    ["id" => "J07", "lab" => "Lab Jaringan",      "kegiatan" => "Praktikum Jaringan Komputer", "hari" => "Selasa", "jam" => 9,  "durasi" => 3, "peserta" => 30],
    ["id" => "J08", "lab" => "Lab Jaringan",      "kegiatan" => "Ujian Sertifikasi",           "hari" => "Jumat",  "jam" => 8,  "durasi" => 2, "peserta" => 12],
    ["id" => "J09", "lab" => "Lab Dasar",         "kegiatan" => "Asistensi Praktikum",         "hari" => "Kamis",  "jam" => 16, "durasi" => 2, "peserta" => 10],
    ["id" => "J10", "lab" => "Lab Tenaga",        "kegiatan" => "Penelitian Skripsi",          "hari" => "Jumat",  "jam" => 13, "durasi" => 3, "peserta" => 6],
    ["id" => "J11", "lab" => "Lab Robotika",      "kegiatan" => "Praktikum IoT",               "hari" => "Rabu",   "jam" => 15, "durasi" => 3, "peserta" => 30],
];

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

$daftarLab = array_unique(array_column($data, "lab"));
$kapasitas = (int) ($_GET['kapasitas'] ?? 30);
if ($kapasitas < 1) $kapasitas = 30;
$lab = $_GET['lab'] ?? 'SEMUA';
if ($lab !== 'SEMUA' && !in_array($lab, $daftarLab, true)) $lab = 'SEMUA';

$tampil = array_filter($data, fn($d) => $lab === 'SEMUA' || $d['lab'] === $lab);
$jamPakai = array_column($tampil, "durasi");
$labList = array_values($daftarLab);
$ringkas = [];
for ($i = 0; $i < count($labList); $i++) {
    $baris = array_filter($data, fn($d) => $d['lab'] === $labList[$i]);
    $ringkas[$labList[$i]] = array_sum(array_column($baris, "durasi"));
}
?>
<h2>Jadwal Pemakaian Lab (kapasitas <?= $kapasitas ?> orang)</h2>

<form method="get">
<select name="lab">
<option value="SEMUA">SEMUA</option>
<?php foreach ($daftarLab as $l): ?>
<option <?= $l === $lab ? 'selected' : '' ?>><?= htmlspecialchars($l) ?></option>
<?php endforeach; ?>
</select>
<input name="kapasitas" value="<?= $kapasitas ?>" size="3">
<button>Filter</button>
</form>

<table border="1">
<tr><th>ID</th><th>Lab</th><th>Kegiatan</th><th>Hari</th><th>Waktu</th><th>Sesi</th><th>Peserta</th><th>Status</th></tr>
<?php foreach ($tampil as $d): ?>
<tr>
<td><?= htmlspecialchars($d["id"]) ?></td>
<td><?= htmlspecialchars($d["lab"]) ?></td>
<td><?= htmlspecialchars($d["kegiatan"]) ?></td>
<td><?= htmlspecialchars($d["hari"]) ?></td>
<td><?= sprintf("%02d.00–%02d.00", $d["jam"], $d["jam"] + $d["durasi"]) ?></td>
<td><?= sesiHari($d["jam"]) ?></td>
<td><?= $d["peserta"] ?></td>
<td><?= statusPemakaian($d["peserta"], $kapasitas) ?></td>
</tr>
<?php endforeach; ?>
</table>

<?php if ($tampil): ?>
<?php $st = statistik($jamPakai); ?>
<p>Total pemakaian: <?= array_sum($jamPakai) ?> jam ·
   Rata-rata: <?= rataRata($jamPakai) ?> jam/kegiatan ·
   Terpendek <?= $st['min'] ?> jam · Terpanjang <?= $st['maks'] ?> jam</p>
<?php endif; ?>
<h3>Jam pakai per lab</h3>
<ul>
<?php foreach ($ringkas as $nama => $jam): ?>
<li><?= htmlspecialchars($nama) ?>: <?= $jam ?> jam</li>
<?php endforeach; ?>
</ul>
<p><?= count($tampil) ?> dari <?= count($data) ?> kegiatan</p>
