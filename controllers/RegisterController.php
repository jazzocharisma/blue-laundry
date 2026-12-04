<?php

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama     = trim($_POST['nama']);
    $no_hp    = trim($_POST['no_hp']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = 'customer';

    if (!$nama || !$no_hp || !$email || !$password) {
        $error = "Semua field wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR no_hp = ?");
        $stmt_check->execute([$email, $no_hp]);

        if ($stmt_check->rowCount() > 0) {
            $error = "Pendaftaran gagal: Email atau Nomor HP sudah terdaftar!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt_insert = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?)");
            $berhasil = $stmt_insert->execute([$nama, $email, $no_hp, $password_hash, $role]);

            if ($berhasil) {
                $success = "Akun berhasil dibuat! Silakan masuk.";
            } else {
                $error = "Terjadi kesalahan pada sistem. Coba lagi nanti.";
            }
        }
    }
}

require 'views/register.php';
?>