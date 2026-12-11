<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Koneksi (pengaturan bawaan XAMPP), database dan tabel dibuat otomatis
$db = new mysqli('localhost', 'root', '');
$db->query('CREATE DATABASE IF NOT EXISTS perpustakaan');
$db->select_db('perpustakaan');
$db->set_charset('utf8mb4');
$db->query('CREATE TABLE IF NOT EXISTS buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    edisi VARCHAR(40) NOT NULL,
    stok INT UNSIGNED NOT NULL DEFAULT 0
)');

$_SESSION['token'] ??= bin2hex(random_bytes(16));

function e($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) die('Permintaan tidak valid.');

    $id = (int) ($_POST['id'] ?? 0);

    if (($_POST['aksi'] ?? '') === 'hapus') {
        // DELETE
        $q = $db->prepare('DELETE FROM buku WHERE id=?');
        $q->bind_param('i', $id);
    } else {
        $judul   = trim($_POST['judul'] ?? '');
        $penulis = trim($_POST['penulis'] ?? '');
        $edisi   = trim($_POST['edisi'] ?? '');
        $stok    = max(0, (int) ($_POST['stok'] ?? 0));
        if ($judul === '' || $penulis === '' || $edisi === '') die('Semua kolom wajib diisi.');

        if ($id) {
            // UPDATE
            $q = $db->prepare('UPDATE buku SET judul=?, penulis=?, edisi=?, stok=? WHERE id=?');
            $q->bind_param('sssii', $judul, $penulis, $edisi, $stok, $id);
        } else {
            // CREATE
            $q = $db->prepare('INSERT INTO buku (judul, penulis, edisi, stok) VALUES (?,?,?,?)');
            $q->bind_param('sssi', $judul, $penulis, $edisi, $stok);
        }
    }
    $q->execute();
    header('Location: index.php');
    exit;
}

// Ambil data buku yang akan diubah
$ubah = null;
if (isset($_GET['ubah'])) {
    $id = (int) $_GET['ubah'];
    $q = $db->prepare('SELECT * FROM buku WHERE id=?');
    $q->bind_param('i', $id);
    $q->execute();
    $ubah = $q->get_result()->fetch_assoc();
}

// READ
$daftar = $db->query('SELECT * FROM buku ORDER BY judul');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Perpustakaan</title>
<style>
  body{font-family:Georgia,serif;max-width:700px;margin:auto;padding:16px;background:#eef1ec;color:#17302b}
  input,button{padding:8px;margin:4px 0;font:inherit}
  input:not([type=hidden]){width:100%;box-sizing:border-box}
  .buku{background:#fff;padding:12px;margin:10px 0;border-left:8px solid #1f5c4d}
  .buku form{display:inline}
</style>
</head>
<body>
<h1>Perpustakaan</h1>

<h2><?= $ubah ? 'Ubah Buku' : 'Tambah Buku' ?></h2>
<form method="post" action="index.php">
  <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
  <input type="hidden" name="id" value="<?= e($ubah['id'] ?? 0) ?>">
  <input name="judul" placeholder="Judul buku" maxlength="150" required value="<?= e($ubah['judul'] ?? '') ?>">
  <input name="penulis" placeholder="Penulis" maxlength="100" required value="<?= e($ubah['penulis'] ?? '') ?>">
  <input name="edisi" placeholder="Edisi" maxlength="40" required value="<?= e($ubah['edisi'] ?? '') ?>">
  <input name="stok" type="number" min="0" placeholder="Stok" required value="<?= e($ubah['stok'] ?? '') ?>">
  <button><?= $ubah ? 'Simpan Perubahan' : 'Tambah Buku' ?></button>
  <?php if ($ubah): ?><a href="index.php">Batal</a><?php endif; ?>
</form>

<h2>Daftar Buku</h2>
<?php if ($daftar->num_rows === 0): ?>
  <p>Belum ada buku.</p>
<?php endif; ?>

<?php foreach ($daftar as $b): ?>
  <div class="buku">
    <p><strong><?= e($b['judul']) ?></strong> - <?= e($b['penulis']) ?><br>
    <?= e($b['edisi']) ?> | Stok: <?= e($b['stok']) ?></p>
    <a href="index.php?ubah=<?= e($b['id']) ?>">Ubah</a>
    <form method="post" action="index.php" onsubmit="return confirm('Hapus buku ini?')">
      <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
      <input type="hidden" name="id" value="<?= e($b['id']) ?>">
      <button name="aksi" value="hapus">Hapus</button>
    </form>
  </div>
<?php endforeach; ?>
</body>
</html>