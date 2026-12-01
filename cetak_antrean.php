<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
header("Location: cetak_bukti.php?id=" . $id);
exit(); 