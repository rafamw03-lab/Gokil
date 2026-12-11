<?php
require_once __DIR__ . '/auth.php';
require_login();

// Pertahankan URL lama sambil memakai halaman CRUD pengguna di dashboard.
require __DIR__ . '/data_user.php';
