<?php
require __DIR__ . '/../config/koneksi.php';
metode('POST');
$_SESSION = [];
session_destroy();
respon(['ok' => true]);
