<?php

require_once 'models/Analytics.php';
require_once 'models/User.php';
require_once 'models/Order.php';

class OwnerController {
    private $pdo;
    private $analytics;
    private $userModel;
    private $orderModel;

    public function __construct($pdo) {
        $this->pdo        = $pdo;
        $this->analytics  = new Analytics($pdo);
        $this->userModel  = new User($pdo);
        $this->orderModel = new Order($pdo);
    }

    // ─── Auth Guard ───────────────────────────────────────────────────────────

    private function requireOwner() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
            header("Location: index.php?page=login");
            exit();
        }
    }

    // ─── JSON Helper ──────────────────────────────────────────────────────────

    private function jsonResponse($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    // ─── Page: Dashboard Utama ────────────────────────────────────────────────

    public function index() {
        $this->requireOwner();

        // Statistik widget cards
        $stats = $this->analytics->getDashboardStats();

        // Data chart revenue (bulan berjalan)
        $chartRevenue = $this->analytics->getRevenueByDate();

        // Tabel recent transactions
        $recentOrders = $this->orderModel->getRecentOrders(10);

        // Top staff performance (sidebar)
        $topStaff = $this->analytics->getStaffPerformance(3);

        // Data owner dari session / database
        $ownerName = $_SESSION['nama'] ?? 'Owner';

        require_once 'views/owner/main_page.php';
    }

    // ─── Page: Manage Staff ───────────────────────────────────────────────────

    public function manageStaff() {
        $this->requireOwner();

        $filterStatus = $_GET['status'] ?? null;
        $search       = $_GET['search'] ?? null;

        $staffList   = $this->userModel->getAllStaff($filterStatus, $search);
        $staffAktif  = count(array_filter($staffList, fn($s) => $s['status_aktif'] == 1));
        $staffNonAktif = count($staffList) - $staffAktif;

        require_once 'views/owner/manage_staff.php';
    }

    // ─── Page: Detail Pesanan Processing ─────────────────────────────────────

    public function detailPesananProcessing() {
        $this->requireOwner();

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if (!$orderId) {
            header("Location: index.php?page=dashboard_owner");
            exit();
        }

        $order      = $this->orderModel->getOrderById($orderId);
        $staffList  = $this->orderModel->getActiveStaffList();

        if (!$order || !in_array($order['status_pesanan'], ['dijemput', 'dicuci', 'disetrika'])) {
            header("Location: index.php?page=dashboard_owner");
            exit();
        }

        require_once 'views/owner/detail_pesanan_processing.php';
    }

    // ─── Page: Detail Pesanan Ready ───────────────────────────────────────────

    public function detailPesananReady() {
        $this->requireOwner();

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if (!$orderId) {
            header("Location: index.php?page=dashboard_owner");
            exit();
        }

        $order = $this->orderModel->getOrderById($orderId);

        if (!$order || $order['status_pesanan'] !== 'siap_diambil') {
            header("Location: index.php?page=dashboard_owner");
            exit();
        }

        require_once 'views/owner/detail_pesanan_ready.php';
    }

    // ─── Page: Detail Pesanan Completed ──────────────────────────────────────

    public function detailPesananCompleted() {
        $this->requireOwner();

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if (!$orderId) {
            header("Location: index.php?page=dashboard_owner");
            exit();
        }

        $order = $this->orderModel->getOrderById($orderId);

        if (!$order || !in_array($order['status_pesanan'], ['selesai', 'dibatalkan'])) {
            header("Location: index.php?page=dashboard_owner");
            exit();
        }

        require_once 'views/owner/detail_pesanan_completed.php';
    }

    // ─── Page: Reports Management ─────────────────────────────────────────────

    public function reportsManagement() {
        $this->requireOwner();

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate   = $_GET['end_date']   ?? date('Y-m-d');

        $revenueData     = $this->analytics->getRevenueByDate($startDate, $endDate);
        $paymentStats    = $this->analytics->getPaymentMethodStats($startDate, $endDate);
        $ordersByStatus  = $this->analytics->getOrdersByStatus();
        $topCustomers    = $this->analytics->getTopCustomers(5);
        $topServices     = $this->analytics->getTopServices(10);
        $staffPerformance = $this->analytics->getStaffPerformance(10);

        $ownerName = $_SESSION['nama'] ?? 'Owner';
        require_once 'views/owner/reports_management.php';
    }

    // ═════════════════════════════════════════════════════════════════════════
    // AJAX API ENDPOINTS
    // Semua return JSON. Dipanggil via POST index.php?page=owner_api&action=...
    // ═════════════════════════════════════════════════════════════════════════

    public function handleApi() {
        $this->requireOwner();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method tidak diizinkan']);
        }
        $action = $_POST['action'] ?? '';

        switch ($action) {

            // ── Staff ──────────────────────────────────────────────────────

            case 'get_staff_list':
                $this->apiGetStaffList();
                break;

            case 'add_staff':
                $this->apiAddStaff();
                break;

            case 'edit_staff':
                $this->apiEditStaff();
                break;

            case 'delete_staff':
                $this->apiDeleteStaff();
                break;

            case 'toggle_staff_status':
                $this->apiToggleStaffStatus();
                break;

            // ── Orders ─────────────────────────────────────────────────────

            case 'get_order_details':
                $this->apiGetOrderDetails();
                break;

            case 'assign_staff_to_order':
                $this->apiAssignStaff();
                break;

            case 'update_order_estimasi':
                $this->apiUpdateEstimasi();
                break;

            case 'confirm_pickup':
                $this->apiConfirmPickup();
                break;

            case 'confirm_payment':
                $this->apiConfirmPayment();
                break;

            case 'cancel_order':
                $this->apiCancelOrder();
                break;

            case 'update_order_status':
                $this->apiUpdateOrderStatus();
                break;

            // ── Dashboard ──────────────────────────────────────────────────

            case 'get_dashboard_stats':
                $this->apiGetDashboardStats();
                break;

            case 'get_chart_revenue':
                $this->apiGetChartRevenue();
                break;

            // ── Reports ────────────────────────────────────────────────────

            case 'get_report_data':
                $this->apiGetReportData();
                break;

            default:
                $this->jsonResponse(['success' => false, 'message' => 'Action tidak dikenal']);
        }
    }

    // ─── API: Staff ───────────────────────────────────────────────────────────

    private function apiGetStaffList() {
        $filterStatus = $_POST['status'] ?? null;
        $search       = $_POST['search'] ?? null;
        $staffList    = $this->userModel->getAllStaff($filterStatus, $search);
        $this->jsonResponse(['success' => true, 'data' => $staffList]);
    }

    private function apiAddStaff() {
        // Validasi input
        $required = ['nama', 'email', 'password'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $this->jsonResponse(['success' => false, 'message' => "Field '$field' wajib diisi"]);
            }
        }

        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['success' => false, 'message' => 'Format email tidak valid']);
        }

        if (strlen($_POST['password']) < 6) {
            $this->jsonResponse(['success' => false, 'message' => 'Password minimal 6 karakter']);
        }

        $result = $this->userModel->createStaff([
            'nama'     => $_POST['nama'],
            'email'    => $_POST['email'],
            'no_hp'    => $_POST['no_hp'] ?? '',
            'password' => $_POST['password'],
        ]);

        if ($result === 'email_taken') {
            $this->jsonResponse(['success' => false, 'message' => 'Email sudah terdaftar']);
        }

        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menambahkan staff']);
        }

        $this->jsonResponse([
            'success'  => true,
            'message'  => 'Staff berhasil ditambahkan',
            'staff_id' => $result,
        ]);
    }

    private function apiEditStaff() {
        $staffId = (int) ($_POST['staff_id'] ?? 0);
        if (!$staffId) {
            $this->jsonResponse(['success' => false, 'message' => 'staff_id tidak valid']);
        }

        if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['success' => false, 'message' => 'Format email tidak valid']);
        }

        $result = $this->userModel->updateStaff($staffId, [
            'nama'        => $_POST['nama']        ?? null,
            'email'       => $_POST['email']       ?? null,
            'no_hp'       => $_POST['no_hp']       ?? null,
            'password'    => $_POST['password']    ?? null,   // kosong = tidak ganti
            'status_aktif'=> $_POST['status_aktif'] ?? null,
        ]);

        if ($result === 'email_taken') {
            $this->jsonResponse(['success' => false, 'message' => 'Email sudah dipakai staff lain']);
        }

        if ($result === false) {
            $this->jsonResponse(['success' => false, 'message' => 'Tidak ada data yang diubah']);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Data staff berhasil diperbarui']);
    }

    private function apiDeleteStaff() {
        $staffId = (int) ($_POST['staff_id'] ?? 0);
        if (!$staffId) {
            $this->jsonResponse(['success' => false, 'message' => 'staff_id tidak valid']);
        }

        $result = $this->userModel->deleteStaff($staffId);

        if ($result === 'has_active_orders') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Staff masih memiliki order aktif dan tidak bisa dinonaktifkan',
            ]);
        }

        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Staff tidak ditemukan']);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Staff berhasil dinonaktifkan']);
    }

    private function apiToggleStaffStatus() {
        $staffId   = (int) ($_POST['staff_id'] ?? 0);
        $newStatus = $this->userModel->toggleStaffStatus($staffId);

        if ($newStatus === false) {
            $this->jsonResponse(['success' => false, 'message' => 'Staff tidak ditemukan']);
        }

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        $this->jsonResponse([
            'success'    => true,
            'message'    => "Staff berhasil $label",
            'new_status' => $newStatus,
        ]);
    }

    // ─── API: Orders ──────────────────────────────────────────────────────────

    private function apiGetOrderDetails() {
        $orderId = (int) ($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
        if (!$orderId) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id tidak valid']);
        }

        $order = $this->orderModel->getOrderById($orderId);
        if (!$order) {
            $this->jsonResponse(['success' => false, 'message' => 'Order tidak ditemukan']);
        }

        $this->jsonResponse(['success' => true, 'data' => $order]);
    }

    private function apiAssignStaff() {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $staffId = (int) ($_POST['staff_id'] ?? 0);

        if (!$orderId || !$staffId) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id dan staff_id wajib diisi']);
        }

        // Verifikasi staff ada dan aktif
        $staff = $this->userModel->getStaffById($staffId);
        if (!$staff || !$staff['status_aktif']) {
            $this->jsonResponse(['success' => false, 'message' => 'Staff tidak ditemukan atau tidak aktif']);
        }

        $result = $this->orderModel->assignStaff($orderId, $staffId);
        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal assign staff']);
        }

        $this->jsonResponse([
            'success' => true,
            'message' => "Order berhasil di-assign ke {$staff['nama']}",
        ]);
    }

    private function apiUpdateEstimasi() {
        $orderId      = (int) ($_POST['order_id'] ?? 0);
        $estimasiBaru = $_POST['estimasi_selesai'] ?? '';

        if (!$orderId || !$estimasiBaru) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id dan estimasi_selesai wajib diisi']);
        }

        // Validasi format datetime
        $dt = DateTime::createFromFormat('Y-m-d H:i', $estimasiBaru)
           ?: DateTime::createFromFormat('Y-m-d\TH:i', $estimasiBaru);
        if (!$dt) {
            $this->jsonResponse(['success' => false, 'message' => 'Format estimasi tidak valid (Y-m-d H:i)']);
        }

        $result = $this->orderModel->updateEstimasi($orderId, $dt->format('Y-m-d H:i:s'));
        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal update estimasi']);
        }

        $this->jsonResponse([
            'success'          => true,
            'message'          => 'Estimasi selesai berhasil diperbarui',
            'estimasi_selesai' => $dt->format('Y-m-d H:i:s'),
        ]);
    }

    private function apiConfirmPickup() {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        if (!$orderId) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id tidak valid']);
        }

        $result = $this->orderModel->confirmPickup($orderId);
        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal konfirmasi pickup']);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Pesanan ditandai sebagai selesai']);
    }

    private function apiConfirmPayment() {
        $orderId    = (int) ($_POST['order_id'] ?? 0);
        $metodeBayar = $_POST['metode_bayar'] ?? 'Cash';

        $validMetode = ['Cash', 'QRIS', 'E-Wallet', 'Transfer'];
        if (!$orderId) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id tidak valid']);
        }
        if (!in_array($metodeBayar, $validMetode)) {
            $this->jsonResponse(['success' => false, 'message' => 'Metode pembayaran tidak valid']);
        }

        $this->orderModel->confirmPaymentOwner($orderId, $metodeBayar);
        $this->jsonResponse(['success' => true, 'message' => 'Pembayaran berhasil dikonfirmasi']);
    }

    private function apiCancelOrder() {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $alasan  = trim($_POST['alasan'] ?? '');

        if (!$orderId) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id tidak valid']);
        }
        $result = $this->orderModel->cancelOrderOwner($orderId, $alasan);
        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal membatalkan order (mungkin sudah selesai/dibatalkan)']);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Order berhasil dibatalkan']);
    }

    private function apiUpdateOrderStatus() {
        $orderId    = (int) ($_POST['order_id'] ?? 0);
        $statusBaru = $_POST['status_pesanan'] ?? '';

        if (!$orderId || !$statusBaru) {
            $this->jsonResponse(['success' => false, 'message' => 'order_id dan status_pesanan wajib diisi']);
        }

        $result = $this->orderModel->updateStatus($orderId, $statusBaru);
        if (!$result) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal update status order']);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Status order berhasil diperbarui']);
    }

    // ─── API: Dashboard ───────────────────────────────────────────────────────

    private function apiGetDashboardStats() {
        $stats        = $this->analytics->getDashboardStats();
        $recentOrders = $this->orderModel->getRecentOrders(10);

        $this->jsonResponse([
            'success' => true,
            'data'    => array_merge($stats, ['recent_orders' => $recentOrders]),
        ]);
    }

    private function apiGetChartRevenue() {
        $startDate = $_POST['start_date'] ?? null;
        $endDate   = $_POST['end_date']   ?? null;
        $data      = $this->analytics->getRevenueByDate($startDate, $endDate);
        $this->jsonResponse(['success' => true, 'data' => $data]);
    }

    // ─── API: Reports ─────────────────────────────────────────────────────────

    private function apiGetReportData() {
        $startDate = $_POST['start_date'] ?? date('Y-m-01');
        $endDate   = $_POST['end_date']   ?? date('Y-m-d');

        $this->jsonResponse([
            'success' => true,
            'data'    => [
                'revenue'          => $this->analytics->getRevenueByDate($startDate, $endDate),
                'payment_methods'  => $this->analytics->getPaymentMethodStats($startDate, $endDate),
                'orders_by_status' => $this->analytics->getOrdersByStatus(),
                'top_customers'    => $this->analytics->getTopCustomers(5),
                'top_services'     => $this->analytics->getTopServices(10),
                'staff_performance'=> $this->analytics->getStaffPerformance(10),
            ],
        ]);
    }
}