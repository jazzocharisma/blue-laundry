<?php

// ✅ FIX: Redirect jika user sudah login
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $roleRedirect = [
        'owner'    => 'dashboard_owner',
        'staff'    => 'dashboard_staff',
        'customer' => 'dashboard_customer',
    ];
    $target = $roleRedirect[$_SESSION['role']] ?? 'login';
    header("Location: index.php?page=" . $target);
    exit;
}

$role = isset($_GET['role']) ? $_GET['role'] : 'customer';

// ✅ FIX: Validasi nilai role agar tidak bisa dimanipulasi
$allowedRoles = ['owner', 'staff', 'customer'];
if (!in_array($role, $allowedRoles)) {
    $role = 'customer';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_input = trim($_POST['username_input']);
    $password_input = $_POST['password_input'];

    // ✅ FIX: Validasi input tidak kosong sebelum query
    if (empty($username_input) || empty($password_input)) {
        $error = "Email/No HP dan Password tidak boleh kosong.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR no_hp = ?) AND role = ? AND status_aktif = 1");
        $stmt->execute([$username_input, $username_input, $role]);
        $user = $stmt->fetch();

        if ($user && password_verify($password_input, $user['password'])) {
            // ✅ FIX: Regenerate session ID untuk keamanan (cegah session fixation)
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['nama']    = $user['nama'];

            $roleRedirect = [
                'owner'    => 'dashboard_owner',
                'staff'    => 'dashboard_staff',
                'customer' => 'dashboard_customer',
            ];

            $target = $roleRedirect[$user['role']] ?? 'dashboard_customer';
            header("Location: index.php?page=" . $target);
            exit;
        } else {
            $error = "Email/No HP atau Password salah, atau akun tidak aktif.";
        }
    }
}

// Tampilkan view sesuai role
if ($role === 'owner') {
    require 'views/login_owner.php';
} elseif ($role === 'staff') {
    require 'views/login_staff.php';
} else {
    require 'views/login_customer.php';
}
?>