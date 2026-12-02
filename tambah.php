<?php
require 'lib.php';

if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }

// buat token sekali per session
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

$nilai = ['kegiatan' => '', 'lab' => '', 'hari' => '', 'jam' => '',
          'durasi' => '', 'peserta' => '', 'peralatan' => []];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Token tidak valid');
    }
    // sticky form: isian pengguna ditampilkan kembali
    foreach (['kegiatan', 'lab', 'hari', 'jam', 'durasi', 'peserta'] as $k)
        $nilai[$k] = teks($_POST, $k);
    $nilai['peralatan'] = array_filter((array) ($_POST['peralatan'] ?? []), 'is_string');

    [$baru, $err] = validasi($_POST);
    if (!$err) {
        $baru = ['id' => idBaru($_SESSION['data'])] + $baru;
        $_SESSION['data'][] = $baru;
        $_SESSION['flash'] = "Jadwal {$baru['id']} tersimpan";
        header('Location: index.php');
        exit;
    }
}
awal("Tambah jadwal");
?>
<h2>Tambah Jadwal Pemakaian Lab</h2>

<form method="post" action="tambah.php">
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

<p><label for="kegiatan">Kegiatan</label><br>
<input id="kegiatan" name="kegiatan" size="40" value="<?= e($nilai['kegiatan']) ?>">
<small><?= $err['kegiatan'] ?? '' ?></small></p>

<p><label for="lab">Lab</label><br>
<select id="lab" name="lab">
<option value="">-- pilih --</option>
<?php foreach (LAB as $l): ?>
<option <?= $l === $nilai['lab'] ? 'selected' : '' ?>><?= e($l) ?></option>
<?php endforeach; ?>
</select>
<small><?= $err['lab'] ?? '' ?></small></p>

<p>Hari<br>
<?php foreach (HARI as $h): ?>
<label><input type="radio" name="hari" value="<?= e($h) ?>"
<?= $h === $nilai['hari'] ? 'checked' : '' ?>> <?= e($h) ?></label>
<?php endforeach; ?>
<small><?= $err['hari'] ?? '' ?></small></p>

<p><label for="jam">Jam mulai (07.00 - 17.00 WIB, contoh 08.30)</label><br>
<input id="jam" name="jam" type="text" size="8" value="<?= e($nilai['jam']) ?>">
<small><?= $err['jam'] ?? '' ?></small></p>

<p><label for="durasi">Durasi (jam, contoh 1.5)</label><br>
<input id="durasi" name="durasi" type="text" size="8" value="<?= e($nilai['durasi']) ?>">
<small><?= $err['durasi'] ?? '' ?></small></p>

<p><label for="peserta">Jumlah peserta</label><br>
<input id="peserta" name="peserta" type="text" size="4" value="<?= e($nilai['peserta']) ?>">
<small><?= $err['peserta'] ?? '' ?></small></p>

<p>Peralatan yang dipakai<br>
<?php foreach (PERALATAN as $p): ?>
<label><input type="checkbox" name="peralatan[]" value="<?= e($p) ?>"
<?= in_array($p, $nilai['peralatan'], true) ? 'checked' : '' ?>> <?= e($p) ?></label>
<?php endforeach; ?></p>

<button type="submit">Simpan</button>
</form>
<?php akhir(); ?>
