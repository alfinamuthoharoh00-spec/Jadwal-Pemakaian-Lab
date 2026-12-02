<?php
require 'lib.php';

$data = $_SESSION['data'] ?? [];
$kapasitas = filter_var($_GET['kapasitas'] ?? $_COOKIE['kapasitas'] ?? 30,
    FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100, 'default' => 30]]);

$lab = $_GET['lab'] ?? 'SEMUA';
if ($lab !== 'SEMUA' && !in_array($lab, LAB, true)) $lab = 'SEMUA';
$status = $_GET['status'] ?? 'SEMUA';
if (!in_array($status, STATUS, true)) $status = 'SEMUA';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$tampil = array_filter($data, fn($d) =>
    ($lab === 'SEMUA' || $d['lab'] === $lab) &&
    ($status === 'SEMUA' || statusPemakaian($d['peserta'], $kapasitas) === $status));
$jamPakai = array_column($tampil, "durasi");

awal("Jadwal");
?>
<h2>Jadwal Pemakaian Lab (kapasitas <?= $kapasitas ?> orang)</h2>

<?php if ($flash): ?>
<p class="ok"><?= e($flash) ?></p>
<?php endif; ?>

<form method="get">
<select name="lab">
<option value="SEMUA">SEMUA LAB</option>
<?php foreach (LAB as $l): ?>
<option <?= $l === $lab ? 'selected' : '' ?>><?= e($l) ?></option>
<?php endforeach; ?>
</select>
<select name="status">
<?php for ($i = 0; $i < count(STATUS); $i++): ?>
<option <?= STATUS[$i] === $status ? 'selected' : '' ?>><?= e(STATUS[$i]) ?></option>
<?php endfor; ?>
</select>
<button>Filter</button>
</form>

<table border="1">
<tr><th>ID</th><th>Lab</th><th>Kegiatan</th><th>Hari</th><th>Waktu</th><th>Sesi</th><th>Peserta</th><th>Peralatan</th><th>Status</th></tr>
<?php foreach ($tampil as $d): ?>
<tr>
<td><?= e($d['id']) ?></td>
<td><?= e($d['lab']) ?></td>
<td><?= e($d['kegiatan']) ?></td>
<td><?= e($d['hari']) ?></td>
<td><?= formatWaktu($d['jam'], $d['menit'] ?? 0, (float) $d['durasi']) ?></td>
<td><?= sesiHari($d['jam']) ?></td>
<td><?= $d['peserta'] ?></td>
<td><?= e(implode(", ", $d['peralatan'])) ?></td>
<td><?= statusPemakaian($d['peserta'], $kapasitas) ?></td>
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
<?php for ($i = 0; $i < count(LAB); $i++): ?>
<?php $baris = array_filter($data, fn($d) => $d['lab'] === LAB[$i]); ?>
<li><?= e(LAB[$i]) ?>: <?= array_sum(array_column($baris, "durasi")) ?> jam</li>
<?php endfor; ?>
</ul>
<p><?= count($tampil) ?> dari <?= count($data) ?> kegiatan</p>
<?php akhir(); ?>
