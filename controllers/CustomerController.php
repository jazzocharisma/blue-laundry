<?php

require_once 'models/Order.php';
require_once 'models/Service.php';
require_once 'models/User.php';

class CustomerController {

    private function requireCustomer() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            header("Location: index.php?page=login");
            exit();
        }
    }

    private function jsonResponse($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    // =========================================================================
    // METHOD EXISTING — TIDAK DIUBAH
    // =========================================================================

    public function index() {
        $this->requireCustomer();
        global $pdo;
        $orderModel   = new Order($pdo);
        $activeOrders = $orderModel->getActiveOrders($_SESSION['user_id']);

        if (!empty($activeOrders)) {
            $allOrderItems = [];
            foreach ($activeOrders as $order) {
                $allOrderItems[$order['id']] = $orderModel->getOrderItems($order['id']);
            }
            require_once 'views/customer/track_order.php';
        } else {
            require_once 'views/customer/dashboard_empty.php';
        }
    }

    public function newOrder() {
        $this->requireCustomer();
        global $pdo;
        $serviceModel = new Service($pdo);
        $services     = $serviceModel->getAllServices();
        require_once 'views/customer/new_order.php';
    }

    public function storeOrder() {
        $this->requireCustomer();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=new_order");
            exit();
        }
        global $pdo;
        $orderModel        = new Order($pdo);
        $alamat_pengiriman = $_POST['alamat_pengiriman'] ?? '';
        $prioritas         = $_POST['prioritas']         ?? 'Reguler';
        $pickup_date       = $_POST['pickup_date']       ?? '';
        $pickup_time       = $_POST['pickup_time']       ?? '';
        $catatan           = $_POST['catatan']           ?? '';
        $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'Cash';
        $total_tagihan     = $_POST['total_tagihan']     ?? 0;
        $items             = $_POST['items']             ?? [];

        $hasItems = false;
        foreach ($items as $item) {
            if (isset($item['selected']) && $item['selected'] == 1 && $item['qty'] > 0) {
                $hasItems = true;
                break;
            }
        }
        if (!$hasItems) {
            echo "<script>alert('Harap pilih minimal satu layanan.'); window.history.back();</script>";
            exit();
        }

        $jadwal_pickup = $pickup_date . ' ' . $pickup_time;
        $berhasil = $orderModel->createOrder(
            $_SESSION['user_id'], $alamat_pengiriman, $prioritas,
            $jadwal_pickup, $catatan, $metode_pembayaran, $total_tagihan, $items
        );

        if ($berhasil) {
            header("Location: index.php?page=dashboard_customer");
            exit();
        } else {
            echo "<script>alert('Gagal memproses pesanan. Silakan coba lagi.'); window.history.back();</script>";
        }
    }

    public function history() {
        $this->requireCustomer();
        global $pdo;
        $orderModel    = new Order($pdo);
        $filter_status = $_GET['status'] ?? 'semua';
        $sort          = $_GET['sort']   ?? 'terbaru';
        $allowed_status = ['semua', 'selesai', 'dibatalkan'];
        $allowed_sort   = ['terbaru', 'terlama', 'termahal', 'termurah'];
        if (!in_array($filter_status, $allowed_status)) $filter_status = 'semua';
        if (!in_array($sort, $allowed_sort))             $sort          = 'terbaru';
        $orders = $orderModel->getOrderHistory($_SESSION['user_id'], $filter_status, $sort);
        require_once 'views/customer/history.php';
    }

    public function orderDetail() {
        $this->requireCustomer();
        $order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
        if (!$order_id) $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid']);
        global $pdo;
        $orderModel = new Order($pdo);
        $order = $orderModel->getOrderDetail($order_id, $_SESSION['user_id']);
        if (!$order) $this->jsonResponse(['success' => false, 'message' => 'Order tidak ditemukan']);
        $items = $orderModel->getOrderItems($order_id);
        $this->jsonResponse(['success' => true, 'order' => $order, 'items' => $items]);
    }

    public function profile() {
        $this->requireCustomer();
        global $pdo;
        $userModel = new User($pdo);
        $user      = $userModel->getUserById($_SESSION['user_id']);
        $stats     = $userModel->getCustomerStats($_SESSION['user_id']);
        $flash     = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require_once 'views/customer/profile.php';
    }

    public function updateProfile() {
        $this->requireCustomer();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST')
            $this->jsonResponse(['success' => false, 'message' => 'Method tidak valid']);

        $nama  = trim($_POST['nama']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');

        if (!$nama || !$email || !$no_hp)
            $this->jsonResponse(['success' => false, 'message' => 'Semua field wajib diisi']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
            $this->jsonResponse(['success' => false, 'message' => 'Format email tidak valid']);

        global $pdo;
        $userModel = new User($pdo);
        $result    = $userModel->updateProfile($_SESSION['user_id'], $nama, $email, $no_hp);

        if ($result === 'ok') {
            $_SESSION['nama']  = $nama;
            $_SESSION['email'] = $email;
            $this->jsonResponse(['success' => true, 'message' => 'Profil berhasil diperbarui', 'nama' => $nama]);
        } elseif ($result === 'email_taken') {
            $this->jsonResponse(['success' => false, 'message' => 'Email sudah digunakan akun lain']);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan perubahan']);
        }
    }

    public function updatePassword() {
        $this->requireCustomer();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST')
            $this->jsonResponse(['success' => false, 'message' => 'Method tidak valid']);

        $password_lama       = $_POST['password_lama']       ?? '';
        $password_baru       = $_POST['password_baru']       ?? '';
        $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';

        if (!$password_lama || !$password_baru || !$password_konfirmasi)
            $this->jsonResponse(['success' => false, 'message' => 'Semua field wajib diisi']);
        if (strlen($password_baru) < 8)
            $this->jsonResponse(['success' => false, 'message' => 'Password baru minimal 8 karakter']);
        if ($password_baru !== $password_konfirmasi)
            $this->jsonResponse(['success' => false, 'message' => 'Konfirmasi password tidak cocok']);
        if ($password_lama === $password_baru)
            $this->jsonResponse(['success' => false, 'message' => 'Password baru tidak boleh sama dengan password lama']);

        global $pdo;
        $userModel = new User($pdo);
        $result    = $userModel->updatePassword($_SESSION['user_id'], $password_lama, $password_baru);

        if ($result === 'ok') {
            $this->jsonResponse(['success' => true, 'message' => 'Password berhasil diubah']);
        } elseif ($result === 'wrong_password') {
            $this->jsonResponse(['success' => false, 'message' => 'Password lama tidak sesuai']);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal mengubah password']);
        }
    }

    // =========================================================================
    // METHOD BARU — Draft Order
    // =========================================================================

    /**
     * Simpan order sebagai draft (status_pesanan = 'draft').
     * Tidak ada validasi item wajib terisi — draft boleh kosong/parsial.
     * Reuse Order::createOrder() dengan parameter status tambahan.
     */
    public function storeDraft() {
        $this->requireCustomer();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=new_order");
            exit();
        }

        global $pdo;
        $orderModel = new Order($pdo);

        $alamat_pengiriman = $_POST['alamat_pengiriman'] ?? '';
        $prioritas          = $_POST['prioritas']         ?? 'Reguler';
        $pickup_date        = $_POST['pickup_date']       ?? '';
        $pickup_time        = $_POST['pickup_time']       ?? '';
        $catatan            = $_POST['catatan']           ?? '';
        $metode_pembayaran  = $_POST['metode_pembayaran'] ?? 'Cash';
        $total_tagihan      = $_POST['total_tagihan']     ?? 0;
        $items              = $_POST['items']             ?? [];

        $jadwal_pickup = trim($pickup_date . ' ' . $pickup_time);
        if ($jadwal_pickup === '') {
            // Draft boleh tanpa jadwal — pakai waktu sekarang sebagai placeholder
            $jadwal_pickup = date('Y-m-d H:i:s');
        }

        $berhasil = $orderModel->createDraftOrder(
            $_SESSION['user_id'], $alamat_pengiriman, $prioritas,
            $jadwal_pickup, $catatan, $metode_pembayaran, $total_tagihan, $items
        );

        if ($berhasil) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Draft berhasil disimpan'];
            header("Location: index.php?page=list_draft");
            exit();
        } else {
            echo "<script>alert('Gagal menyimpan draft. Silakan coba lagi.'); window.history.back();</script>";
        }
    }

    /**
     * Tampilkan daftar draft milik customer yang sedang login.
     */
    public function listDraft() {
        $this->requireCustomer();
        global $pdo;
        $orderModel = new Order($pdo);
        $drafts     = $orderModel->getDraftOrders($_SESSION['user_id']);
        require_once 'views/customer/list_draft.php';
    }

    /**
     * Lanjutkan draft: ubah status dari 'draft' menjadi 'dijemput'
     * (masuk ke alur order normal). Dipanggil dari halaman list_draft.
     */
    public function continueDraft() {
        $this->requireCustomer();
        $order_id = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
        if (!$order_id) {
            $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid']);
        }

        global $pdo;
        $orderModel = new Order($pdo);
        $result     = $orderModel->activateDraft($order_id, $_SESSION['user_id']);

        if ($result) {
            $this->jsonResponse(['success' => true, 'message' => 'Draft berhasil dikonfirmasi sebagai pesanan']);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal memproses draft']);
        }
    }

    /**
     * Hapus draft milik customer yang sedang login.
     */
    public function deleteDraft() {
        $this->requireCustomer();
        $order_id = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
        if (!$order_id) {
            $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid']);
        }

        global $pdo;
        $orderModel = new Order($pdo);
        $result     = $orderModel->deleteDraftOrder($order_id, $_SESSION['user_id']);

        if ($result) {
            $this->jsonResponse(['success' => true, 'message' => 'Draft berhasil dihapus']);
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus draft']);
        }
    }

    // =========================================================================
    // METHOD BARU — Review
    // =========================================================================

    /**
     * AJAX endpoint: submit review untuk order yang sudah selesai.
     * POST: order_id, rating (1-5), komentar (opsional)
     * Return JSON: success | error
     */
    public function addReview() {
        $this->requireCustomer();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST')
            $this->jsonResponse(['success' => false, 'message' => 'Method tidak valid']);

        $order_id = (int) ($_POST['order_id'] ?? 0);
        $rating   = (int) ($_POST['rating']   ?? 0);
        $komentar = trim($_POST['komentar']    ?? '');

        if (!$order_id)
            $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid']);

        if ($rating < 1 || $rating > 5)
            $this->jsonResponse(['success' => false, 'message' => 'Rating harus antara 1 sampai 5']);

        global $pdo;
        require_once 'models/Review.php';
        $reviewModel = new Review($pdo);
        $result      = $reviewModel->create($order_id, $_SESSION['user_id'], $rating, $komentar);

        match($result) {
            'ok'               => $this->jsonResponse(['success' => true,  'message' => 'Terima kasih! Review Anda berhasil dikirim']),
            'already_reviewed' => $this->jsonResponse(['success' => false, 'message' => 'Anda sudah pernah memberikan review untuk order ini']),
            'not_eligible'     => $this->jsonResponse(['success' => false, 'message' => 'Order tidak ditemukan atau belum selesai']),
            default            => $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan review, coba lagi']),
        };
    }

    /**
     * AJAX endpoint: cek apakah order sudah direview.
     * GET: order_id
     * Return JSON: { reviewed: bool, review: {...} | null }
     */
    public function getReviewStatus() {
        $this->requireCustomer();

        $order_id = (int) ($_GET['order_id'] ?? 0);
        if (!$order_id)
            $this->jsonResponse(['success' => false, 'message' => 'Order ID tidak valid']);

        global $pdo;
        require_once 'models/Review.php';
        $reviewModel = new Review($pdo);
        $review      = $reviewModel->getByOrderId($order_id);

        $this->jsonResponse([
            'success'  => true,
            'reviewed' => (bool) $review,
            'review'   => $review ?: null,
        ]);
    }
}