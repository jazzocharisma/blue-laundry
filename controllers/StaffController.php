<?php
// controllers/StaffController.php

require_once 'models/Order.php';

class StaffController {
    private $pdo;
    private $orderModel;

    public function __construct($pdo) {
        $this->pdo        = $pdo;
        $this->orderModel = new Order($pdo);
    }

    // ─────────────────────────────────────────────────────────────────
    private function requireStaff() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
            header("Location: index.php?page=login");
            exit();
        }
    }

    private function jsonResponse($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    // ─────────────────────────────────────────────────────────────────
    // DASHBOARD — index.php?page=dashboard_staff
    // ─────────────────────────────────────────────────────────────────
    public function index() {
        $this->requireStaff();

        $search  = trim($_GET['search']    ?? '');
        $status  = trim($_GET['status']    ?? '');
        $prio    = trim($_GET['prioritas'] ?? '');
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 10;

        $stats  = $this->orderModel->getStaffStats();
        $result = $this->orderModel->getOrdersForStaff($search, $status, $prio, $page, $perPage);
        $orders = $result['orders'];
        $total  = $result['total'];
        $pages  = (int)ceil($total / $perPage);

        $staffName = $_SESSION['nama'] ?? 'Staff';

        require_once 'views/staff/main_page.php';
    }

    // ─────────────────────────────────────────────────────────────────
    // DETAIL ORDER — index.php?page=order_detail_staff&id={id}
    // ─────────────────────────────────────────────────────────────────
    public function orderDetail() {
        $this->requireStaff();

        $order_id = (int)($_GET['id'] ?? 0);
        if ($order_id <= 0) {
            header("Location: index.php?page=dashboard_staff");
            exit();
        }

        $order = $this->orderModel->getOrderDetailStaff($order_id);
        if (!$order) {
            $_SESSION['flash_message'] = 'Order tidak ditemukan.';
            $_SESSION['flash_type']    = 'error';
            header("Location: index.php?page=dashboard_staff");
            exit();
        }

        $items     = $this->orderModel->getOrderItems($order_id);
        $staffName = $_SESSION['nama'] ?? 'Staff';

        require_once 'views/staff/order_detail.php';
    }

    // ─────────────────────────────────────────────────────────────────
    // UPDATE STATUS — POST AJAX — index.php?page=update_status_staff
    // ─────────────────────────────────────────────────────────────────
    public function updateStatus() {
        $this->requireStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=dashboard_staff");
            exit();
        }

        $order_id   = (int)($_POST['order_id']  ?? 0);
        $new_status = trim($_POST['new_status'] ?? '');
        $staff_id   = (int)$_SESSION['user_id'];

        if ($order_id <= 0 || $new_status === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Data tidak lengkap.']);
        }

        $ok = $this->orderModel->updateOrderStatus($order_id, $new_status, $staff_id);

        $this->jsonResponse($ok
            ? ['success' => true,  'message' => 'Status order berhasil diperbarui.', 'new_status' => $new_status]
            : ['success' => false, 'message' => 'Gagal memperbarui status. Order mungkin sudah selesai atau dibatalkan.']
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // KONFIRMASI PEMBAYARAN — POST AJAX — index.php?page=confirm_payment_staff
    // ─────────────────────────────────────────────────────────────────
    public function confirmPayment() {
        $this->requireStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=dashboard_staff");
            exit();
        }

        $order_id = (int)($_POST['order_id'] ?? 0);
        if ($order_id <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid.']);
        }

        $metode = trim($_POST['metode_bayar'] ?? '');
        $ok = $this->orderModel->confirmPayment($order_id, $metode);

        $this->jsonResponse($ok
            ? ['success' => true,  'message' => 'Pembayaran berhasil dikonfirmasi.']
            : ['success' => false, 'message' => 'Gagal mengkonfirmasi. Pembayaran mungkin sudah berstatus paid.']
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // BATALKAN ORDER — POST AJAX — index.php?page=cancel_order_staff
    // ─────────────────────────────────────────────────────────────────
    public function cancelOrder() {
        $this->requireStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=dashboard_staff");
            exit();
        }

        $order_id = (int)($_POST['order_id'] ?? 0);
        if ($order_id <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid.']);
        }

        $ok = $this->orderModel->cancelOrder($order_id);

        $this->jsonResponse($ok
            ? ['success' => true,  'message' => 'Order berhasil dibatalkan.']
            : ['success' => false, 'message' => 'Gagal membatalkan. Order mungkin sudah selesai atau dibatalkan.']
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // HAPUS TRANSAKSI (BULK) — POST AJAX — index.php?page=delete_orders_staff
    // Hanya order berstatus 'selesai' atau 'dibatalkan' yang benar-benar
    // terhapus. Dipakai untuk membersihkan Transactions List di dashboard.
    // ─────────────────────────────────────────────────────────────────
    public function deleteOrders() {
        $this->requireStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method tidak valid.']);
        }

        $orderIds = $_POST['order_ids'] ?? [];
        if (!is_array($orderIds) || empty($orderIds)) {
            $this->jsonResponse(['success' => false, 'message' => 'Tidak ada order yang dipilih.']);
        }

        $result = $this->orderModel->deleteOrdersBulk($orderIds);

        if ($result['deleted'] > 0) {
            $message = $result['deleted'] . ' order berhasil dihapus.';
            if ($result['skipped'] > 0) {
                $message .= ' ' . $result['skipped'] . ' order dilewati karena belum berstatus Selesai/Dibatalkan.';
            }
            $this->jsonResponse([
                'success' => true,
                'message' => $message,
                'deleted' => $result['deleted'],
                'skipped' => $result['skipped'],
            ]);
        } else {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Tidak ada order yang dihapus. Pastikan order yang dipilih sudah berstatus Selesai atau Dibatalkan.',
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // NEW ORDER FORM — index.php?page=new_order_staff
    // ─────────────────────────────────────────────────────────────────
    public function newOrder() {
        $this->requireStaff();

        require_once 'models/Service.php';
        $serviceModel = new Service($this->pdo);
        $services     = $serviceModel->getAllServices();
        $customers    = $this->getActiveCustomers();
        $staffName    = $_SESSION['nama'] ?? 'Staff';
        $error        = $_SESSION['form_error'] ?? null;
        unset($_SESSION['form_error']);

        require_once 'views/staff/new_order.php';
    }

    // ─────────────────────────────────────────────────────────────────
    // STORE ORDER — index.php?page=store_order_staff
    // ─────────────────────────────────────────────────────────────────
    public function storeOrder() {
        $this->requireStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=new_order_staff");
            exit();
        }

        // ── Tentukan customer_id ──────────────────────────────────────
        $customerId = (int)($_POST['customer_id'] ?? 0);

        if ($customerId <= 0) {
            // Mode walk-in
            $nama = trim($_POST['walkin_nama'] ?? '');
            $hp   = trim($_POST['walkin_hp']   ?? '');
            if ($nama === '' || $hp === '') {
                $_SESSION['form_error'] = 'Nama dan No. HP customer walk-in wajib diisi.';
                header("Location: index.php?page=new_order_staff");
                exit();
            }
            $customerId = $this->createWalkinCustomer($nama, $hp);
            if (!$customerId) {
                $_SESSION['form_error'] = 'Gagal membuat data customer walk-in.';
                header("Location: index.php?page=new_order_staff");
                exit();
            }
        }

        // ── Ambil & validasi data form ────────────────────────────────
        $alamat    = trim($_POST['alamat_pengiriman'] ?? '');
        $prioritas = in_array($_POST['prioritas'] ?? '', ['Normal','Express','Rush'])
                     ? $_POST['prioritas'] : 'Normal';
        $pickupDate = $_POST['pickup_date'] ?? '';
        $pickupTime = $_POST['pickup_time'] ?? '08:00:00';
        $catatan    = trim($_POST['catatan'] ?? '');
        $metode     = in_array($_POST['metode_pembayaran'] ?? '', ['Cash','QRIS','E-Wallet','Transfer'])
                      ? $_POST['metode_pembayaran'] : 'Cash';
        $total      = (float)($_POST['total_tagihan'] ?? 0);
        $items      = $_POST['items'] ?? [];

        if ($alamat === '' || $pickupDate === '') {
            $_SESSION['form_error'] = 'Alamat dan jadwal pickup wajib diisi.';
            header("Location: index.php?page=new_order_staff");
            exit();
        }
        if ($total <= 0) {
            $_SESSION['form_error'] = 'Pilih minimal satu layanan.';
            header("Location: index.php?page=new_order_staff");
            exit();
        }

        $jadwalPickup = $pickupDate . ' ' . $pickupTime;

        $ok = $this->orderModel->createOrder(
            $customerId, $alamat, $prioritas, $jadwalPickup,
            $catatan, $metode, $total, $items
        );

        if ($ok) {
            $_SESSION['flash_message'] = 'Order baru berhasil dibuat!';
            $_SESSION['flash_type']    = 'success';
            header("Location: index.php?page=dashboard_staff");
        } else {
            $_SESSION['form_error'] = 'Terjadi kesalahan saat menyimpan order. Silakan coba lagi.';
            header("Location: index.php?page=new_order_staff");
        }
        exit();
    }

    // ─────────────────────────────────────────────────────────────────
    // Helper: ambil semua customer aktif
    // ─────────────────────────────────────────────────────────────────
    private function getActiveCustomers(): array {
        $stmt = $this->pdo->prepare(
            "SELECT id, nama, no_hp FROM users
             WHERE role = 'customer' AND status_aktif = 1
             ORDER BY nama ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─────────────────────────────────────────────────────────────────
    // Helper: buat customer walk-in baru
    // ─────────────────────────────────────────────────────────────────
    private function createWalkinCustomer(string $nama, string $hp): int|false {
        try {
            // Kalau no HP sudah ada, pakai ID yang sudah ada
            $check = $this->pdo->prepare(
                "SELECT id FROM users WHERE no_hp = :hp LIMIT 1"
            );
            $check->execute(['hp' => $hp]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);
            if ($existing) return (int)$existing['id'];

            $dummyPass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare(
                "INSERT INTO users (nama, no_hp, email, password, role, status_aktif, created_at)
                 VALUES (:nama, :hp, :email, :pass, 'customer', 1, NOW())"
            );
            $stmt->execute([
                'nama'  => $nama,
                'hp'    => $hp,
                'email' => 'walkin_' . preg_replace('/[^0-9]/', '', $hp) . '@bllaundry.local',
                'pass'  => $dummyPass,
            ]);
            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
}