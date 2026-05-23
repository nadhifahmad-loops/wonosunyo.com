<?php
session_start();
include __DIR__ . '/../../config/database.php';

$q = $_GET['q'] ?? '';

$res = mysqli_query($conn,"
  SELECT id, nama_lengkap
  FROM reseller
  WHERE nama_lengkap LIKE '%$q%'
  ORDER BY nama_lengkap ASC
");

while($r = mysqli_fetch_assoc($res)):
?>
<div onclick="pilihReseller(<?= $r['id'] ?>)"
     style="padding:10px;border-bottom:1px solid #eee;cursor:pointer">
  <?= htmlspecialchars($r['nama_lengkap']) ?>
</div>
<?php endwhile; ?>
