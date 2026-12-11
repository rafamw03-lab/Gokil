<?php
require_once __DIR__ . '/auth.php';
require_login();

header('Location: ../folder_buku/buku.php');
exit;
