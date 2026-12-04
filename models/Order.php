<?php

class Order {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // =========================================================================
    // CUSTOMER METHODS — tidak diubah
    // =========================================================================

    public function getActiveOrders($customer_id) {
        $sql = "SELECT o.*, p.metode_bayar, p.status_pembayaran 
                FROM orders o
                LEFT JOIN payments p ON p.order_id = o.id
                WHERE o.customer_id = :customer_id 
                  AND o.status_pesanan NOT IN ('selesai', 'dibatalkan', 'draft')
                ORDER BY o.id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['customer_id' => $customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderItems($order_id) {
        $sql = "SELECT oi.*, s.nama_layanan, s.satuan, s.kategori
                FROM order_items oi
                JOIN services s ON oi.service_id = s.id
                WHERE oi.order_id = :order_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_id' => $order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderHistory($customer_id, $filter_status = 'semua', $sort = 'terbaru') {
        $statusCondition = "o.status_pesanan IN ('selesai', 'dibatalkan')";
        $params = ['customer_id' => $customer_id];

        if ($filter_status === 'selesai') {
            $statusCondition = "o.status_pesanan = 'selesai'";
        } elseif ($filter_status === 'dibatalkan') {
            $statusCondition = "o.status_pesanan = 'dibatalkan'";
        }

        $orderClause = match($sort) {
            'terlama'  => 'o.created_at ASC',
            'termahal' => 'o.total_tagihan DESC',
            'termurah' => 'o.total_tagihan ASC',
            default    => 'o.created_at DESC',
        };

        $sql = "SELECT 
                    o.id,
                    o.status_pesanan,
                    o.total_tagihan,
                    o.prioritas,
                    o.jadwal_pickup,
                    o.estimasi_selesai,
                    o.catatan,
                    o.created_at,
                    p.metode_bayar,
                    p.status_pembayaran,
                    p.waktu_bayar,
                    GROUP_CONCAT(s.nama_layanan ORDER BY s.nama_layanan SEPARATOR ' & ') AS nama_layanan_list
                FROM orders o
                LEFT JOIN payments p ON p.order_id = o.id
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN services s ON s.id = oi.service_id
                WHERE o.customer_id = :customer_id AND $statusCondition
                GROUP BY o.id, p.metode_bayar, p.status_pembayaran, p.waktu_bayar
                ORDER BY $orderClause";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderDetail($order_id, $customer_id) {
        $sql = "SELECT 
                    o.*,
                    p.metode_bayar,
                    p.status_pembayaran,
                    p.waktu_bayar,
                    u.nama AS nama_staff
                FROM orders o
                LEFT JOIN payments p ON p.order_id = o.id
                LEFT JOIN users u ON u.id = o.staff_id
                WHERE o.id = :order_id AND o.customer_id = :customer_id
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_id' => $order_id, 'customer_id' => $customer_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createOrder($customer_id, $alamat_pengiriman, $prioritas, $jadwal_pickup, $catatan, $metode_pembayaran, $total_tagihan, $items) {
        try {
            $this->pdo->beginTransaction();

            $sqlOrder = "INSERT INTO orders 
                            (customer_id, alamat_pengiriman, prioritas, jadwal_pickup, estimasi_selesai, total_tagihan, catatan, status_pesanan, created_at) 
                         VALUES 
                            (:customer_id, :alamat, :prioritas, :jadwal, DATE_ADD(:jadwal, INTERVAL 1 DAY), :total, :catatan, 'dijemput', NOW())";

            $stmtOrder = $this->pdo->prepare($sqlOrder);
            $stmtOrder->execute([
                'customer_id' => $customer_id,
                'alamat'      => $alamat_pengiriman,
                'prioritas'   => $prioritas,
                'jadwal'      => $jadwal_pickup,
                'total'       => $total_tagihan,
                'catatan'     => $catatan
            ]);

            $order_id = $this->pdo->lastInsertId();

            $sqlPayment = "INSERT INTO payments (order_id, metode_bayar, status_pembayaran, waktu_bayar) 
                           VALUES (:order_id, :metode, 'pending', NOW())";
            $stmtPayment = $this->pdo->prepare($sqlPayment);
            $stmtPayment->execute(['order_id' => $order_id, 'metode' => $metode_pembayaran]);

            $sqlItem  = "INSERT INTO order_items (order_id, service_id, jumlah_berat, subtotal) 
                         VALUES (:order_id, :service_id, :qty, :subtotal)";
            $stmtItem = $this->pdo->prepare($sqlItem);

            $sqlPrice  = "SELECT harga FROM services WHERE id = :service_id";
            $stmtPrice = $this->pdo->prepare($sqlPrice);

            foreach ($items as $service_id => $item) {
                if (isset($item['selected']) && $item['selected'] == 1 && $item['qty'] > 0) {
                    $stmtPrice->execute(['service_id' => $service_id]);
                    $serviceData  = $stmtPrice->fetch(PDO::FETCH_ASSOC);
                    $hargaDasar   = $serviceData ? $serviceData['harga'] : 0;
                    $subtotalItem = $item['qty'] * $hargaDasar;

                    $stmtItem->execute([
                        'order_id'   => $order_id,
                        'service_id' => $service_id,
                        'qty'        => $item['qty'],
                        'subtotal'   => $subtotalItem
                    ]);
                }
            }

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    // =========================================================================
    // STAFF METHODS — tidak diubah
    // =========================================================================

    public function getStaffStats() {
        $sql = "SELECT
                    SUM(CASE WHEN status_pesanan NOT IN ('selesai','dibatalkan') THEN 1 ELSE 0 END) AS antrian,
                    SUM(CASE WHEN status_pesanan IN ('dicuci','disetrika') THEN 1 ELSE 0 END) AS proses,
                    SUM(CASE WHEN estimasi_selesai < NOW()
                              AND status_pesanan NOT IN ('selesai','dibatalkan') THEN 1 ELSE 0 END) AS terlambat,
                    SUM(CASE WHEN status_pesanan = 'siap_diambil' THEN 1 ELSE 0 END) AS siap_diambil,
                    SUM(CASE WHEN DATE(estimasi_selesai) = CURDATE()
                              AND status_pesanan NOT IN ('selesai','dibatalkan') THEN 1 ELSE 0 END) AS deadline_hari_ini
                FROM orders";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getOrdersForStaff($search = '', $status = '', $prio = '', $page = 1, $perPage = 10) {
        $conditions = ['1=1'];
        $params     = [];

        if ($search !== '') {
            $conditions[] = "(o.id = :search_id OR u.nama LIKE :search_name)";
            $rawId = preg_replace('/[^0-9]/', '', $search);
            $params['search_id']   = $rawId !== '' ? (int)$rawId : -1;
            $params['search_name'] = '%' . $search . '%';
        }

        if ($status !== '') {
            $conditions[] = "o.status_pesanan = :status";
            $params['status'] = $status;
        }

        if ($prio !== '') {
            $conditions[] = "o.prioritas = :prio";
            $params['prio'] = $prio;
        }

        $where = implode(' AND ', $conditions);

        $sqlCount = "SELECT COUNT(DISTINCT o.id) AS total
                     FROM orders o
                     JOIN users u ON u.id = o.customer_id
                     WHERE $where";

        $stmtCount = $this->pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $offset  = ($page - 1) * $perPage;
        $sqlData = "SELECT
                        o.id,
                        o.status_pesanan,
                        o.prioritas,
                        o.total_tagihan,
                        o.created_at,
                        o.estimasi_selesai,
                        u.nama AS nama_customer,
                        p.status_pembayaran
                    FROM orders o
                    JOIN users u ON u.id = o.customer_id
                    LEFT JOIN payments p ON p.order_id = o.id
                    WHERE $where
                    ORDER BY
                        CASE WHEN o.estimasi_selesai < NOW()
                              AND o.status_pesanan NOT IN ('selesai','dibatalkan') THEN 0 ELSE 1 END ASC,
                        CASE WHEN o.prioritas = 'Express' THEN 0 ELSE 1 END ASC,
                        o.created_at DESC
                    LIMIT :limit OFFSET :offset";

        $stmtData = $this->pdo->prepare($sqlData);
        foreach ($params as $key => $val) {
            $stmtData->bindValue(':' . $key, $val);
        }
        $stmtData->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmtData->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmtData->execute();

        return [
            'orders' => $stmtData->fetchAll(PDO::FETCH_ASSOC),
            'total'  => $total,
        ];
    }

    public function getOrderDetailStaff(int $order_id): array|false {
        $sql = "SELECT
                    o.*,
                    uc.nama  AS nama_customer,
                    uc.no_hp AS no_hp_customer,
                    uc.email AS email_customer,
                    us.nama  AS nama_staff,
                    p.metode_bayar,
                    p.status_pembayaran,
                    p.waktu_bayar
                FROM orders o
                JOIN  users uc ON uc.id = o.customer_id
                LEFT JOIN users us ON us.id = o.staff_id
                LEFT JOIN payments p ON p.order_id = o.id
                WHERE o.id = :order_id
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_id' => $order_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateOrderStatus(int $order_id, string $new_status, int $staff_id): bool {
        $allowed = ['dijemput', 'dicuci', 'disetrika', 'siap_diambil', 'selesai', 'dibatalkan'];
        if (!in_array($new_status, $allowed, true)) return false;

        $sql = "UPDATE orders
                SET status_pesanan = :status,
                    staff_id       = :staff_id
                WHERE id = :order_id
                  AND status_pesanan NOT IN ('selesai', 'dibatalkan')";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'status'   => $new_status,
            'staff_id' => $staff_id,
            'order_id' => $order_id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function confirmPayment(int $order_id, string $metode_bayar = ''): bool {
        $params = ['order_id' => $order_id];
        $setMetode = '';
        if ($metode_bayar !== '') {
            $setMetode = ', metode_bayar = :metode';
            $params['metode'] = $metode_bayar;
        }
        $sql = "UPDATE payments
                SET status_pembayaran = 'paid',
                    waktu_bayar       = NOW()
                    $setMetode
                WHERE order_id           = :order_id
                AND status_pembayaran != 'paid'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function cancelOrder(int $order_id): bool {
        $sql = "UPDATE orders
                SET status_pesanan = 'dibatalkan'
                WHERE id = :order_id
                  AND status_pesanan NOT IN ('selesai', 'dibatalkan')";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_id' => $order_id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Hapus banyak order sekaligus (hard delete) — dipakai staff untuk
     * membersihkan Transactions List supaya tidak terlalu penuh.
     *
     * Demi keamanan data, HANYA order yang berstatus 'selesai' atau
     * 'dibatalkan' yang benar-benar dihapus. Order id yang statusnya masih
     * aktif (dijemput/dicuci/disetrika/siap_diambil) otomatis dilewati,
     * walaupun ikut dikirim dalam $orderIds.
     *
     * Menghapus juga baris terkait di order_items, payments, dan reviews
     * supaya tidak ada data anak (orphan) yang tertinggal.
     *
     * @param array $orderIds daftar ID order yang ingin dihapus
     * @return array ['deleted' => int, 'skipped' => int]
     */
    public function deleteOrdersBulk(array $orderIds): array {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
        $orderIds = array_values(array_filter($orderIds, fn($id) => $id > 0));

        if (empty($orderIds)) {
            return ['deleted' => 0, 'skipped' => 0];
        }

        try {
            $this->pdo->beginTransaction();

            // Saring ulang di level DB: hanya ambil id yang BENAR-BENAR
            // berstatus selesai/dibatalkan saat ini (anti race-condition).
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $stmtCheck = $this->pdo->prepare(
                "SELECT id FROM orders
                 WHERE id IN ($placeholders)
                   AND status_pesanan IN ('selesai', 'dibatalkan')"
            );
            $stmtCheck->execute($orderIds);
            $deletableIds = array_column($stmtCheck->fetchAll(PDO::FETCH_ASSOC), 'id');

            if (empty($deletableIds)) {
                $this->pdo->rollBack();
                return ['deleted' => 0, 'skipped' => count($orderIds)];
            }

            $delPlaceholders = implode(',', array_fill(0, count($deletableIds), '?'));

            // Hapus data anak dulu agar tidak orphan
            $this->pdo->prepare("DELETE FROM reviews WHERE order_id IN ($delPlaceholders)")
                       ->execute($deletableIds);
            $this->pdo->prepare("DELETE FROM order_items WHERE order_id IN ($delPlaceholders)")
                       ->execute($deletableIds);
            $this->pdo->prepare("DELETE FROM payments WHERE order_id IN ($delPlaceholders)")
                       ->execute($deletableIds);

            $stmtDel = $this->pdo->prepare("DELETE FROM orders WHERE id IN ($delPlaceholders)");
            $stmtDel->execute($deletableIds);
            $deletedCount = $stmtDel->rowCount();

            $this->pdo->commit();

            return [
                'deleted' => $deletedCount,
                'skipped' => count($orderIds) - count($deletableIds),
            ];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return ['deleted' => 0, 'skipped' => count($orderIds), 'error' => true];
        }
    }

    // =========================================================================
    // OWNER METHODS — tidak diubah
    // =========================================================================

    public function getOrderById($orderId) {
        $stmt = $this->pdo->prepare("
            SELECT
                o.*,
                uc.nama  AS nama_customer,
                uc.email AS email_customer,
                uc.no_hp AS hp_customer,
                us.nama  AS nama_staff
            FROM orders o
            LEFT JOIN users uc ON uc.id = o.customer_id
            LEFT JOIN users us ON us.id = o.staff_id
            WHERE o.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) return null;

        $stmt = $this->pdo->prepare("
            SELECT oi.*, s.nama_layanan, s.kategori, s.satuan
            FROM order_items oi
            JOIN services s ON s.id = oi.service_id
            WHERE oi.order_id = :id
        ");
        $stmt->execute(['id' => $orderId]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->pdo->prepare("SELECT * FROM payments WHERE order_id = :id LIMIT 1");
        $stmt->execute(['id' => $orderId]);
        $order['payment'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $stmt = $this->pdo->prepare("
            SELECT r.*, u.nama AS nama_reviewer
            FROM reviews r
            JOIN users u ON u.id = r.user_id
            WHERE r.order_id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $orderId]);
        $order['review'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $order;
    }

    public function getRecentOrders($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT
                o.id,
                o.total_tagihan,
                o.status_pesanan,
                o.prioritas,
                o.created_at,
                o.estimasi_selesai,
                uc.nama AS nama_customer,
                us.nama AS nama_staff
            FROM orders o
            LEFT JOIN users uc ON uc.id = o.customer_id
            LEFT JOIN users us ON us.id = o.staff_id
            WHERE o.status_pesanan != 'draft'
            ORDER BY o.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function assignStaff($orderId, $staffId) {
        $stmt = $this->pdo->prepare(
            "UPDATE orders SET staff_id = :staff_id WHERE id = :id"
        );
        $stmt->execute(['staff_id' => $staffId, 'id' => $orderId]);
        return $stmt->rowCount() > 0;
    }

    public function updateEstimasi($orderId, $estimasiBaru) {
        $stmt = $this->pdo->prepare("
            UPDATE orders
            SET estimasi_selesai = :estimasi
            WHERE id = :id
        ");
        $stmt->execute(['estimasi' => $estimasiBaru, 'id' => $orderId]);
        return $stmt->rowCount() > 0;
    }

    public function updateStatus($orderId, $statusBaru) {
        $valid = ['dijemput','dicuci','disetrika','siap_diambil','selesai','dibatalkan'];
        if (!in_array($statusBaru, $valid)) return false;

        $stmt = $this->pdo->prepare(
            "UPDATE orders SET status_pesanan = :status WHERE id = :id"
        );
        $stmt->execute(['status' => $statusBaru, 'id' => $orderId]);
        return $stmt->rowCount() > 0;
    }

    public function confirmPickup($orderId) {
        return $this->updateStatus($orderId, 'selesai');
    }

    public function cancelOrderOwner($orderId, $alasan) {
        $stmt = $this->pdo->prepare("
            UPDATE orders
            SET status_pesanan    = 'dibatalkan',
                alasan_pembatalan = :alasan
            WHERE id = :id
              AND status_pesanan NOT IN ('selesai', 'dibatalkan')
        ");
        $stmt->execute(['alasan' => $alasan, 'id' => $orderId]);
        return $stmt->rowCount() > 0;
    }

    public function confirmPaymentOwner($orderId, $metodeBayar) {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM payments WHERE order_id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $orderId]);

        if ($stmt->fetchColumn()) {
            $stmt = $this->pdo->prepare("
                UPDATE payments
                SET status_pembayaran = 'paid',
                    metode_bayar      = :metode,
                    waktu_bayar       = NOW()
                WHERE order_id = :id
            ");
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO payments (order_id, metode_bayar, status_pembayaran, waktu_bayar)
                VALUES (:id, :metode, 'paid', NOW())
            ");
        }

        $stmt->execute(['id' => $orderId, 'metode' => $metodeBayar]);
        return true;
    }

    public function getActiveStaffList() {
        $stmt = $this->pdo->prepare("
            SELECT id, nama FROM users
            WHERE role = 'staff' AND status_aktif = 1
            ORDER BY nama ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // DRAFT METHODS — ditambahkan untuk fitur Save Draft di new_order
    // =========================================================================

    /**
     * Simpan order sebagai draft (status_pesanan = 'draft').
     * Struktur sama dengan createOrder(), hanya berbeda status awal.
     * Item boleh kosong/parsial karena draft tidak wajib lengkap.
     */
    public function createDraftOrder($customer_id, $alamat_pengiriman, $prioritas, $jadwal_pickup, $catatan, $metode_pembayaran, $total_tagihan, $items) {
        try {
            $this->pdo->beginTransaction();

            $sqlOrder = "INSERT INTO orders 
                            (customer_id, alamat_pengiriman, prioritas, jadwal_pickup, estimasi_selesai, total_tagihan, catatan, status_pesanan, created_at) 
                         VALUES 
                            (:customer_id, :alamat, :prioritas, :jadwal, DATE_ADD(:jadwal, INTERVAL 1 DAY), :total, :catatan, 'draft', NOW())";

            $stmtOrder = $this->pdo->prepare($sqlOrder);
            $stmtOrder->execute([
                'customer_id' => $customer_id,
                'alamat'      => $alamat_pengiriman,
                'prioritas'   => $prioritas,
                'jadwal'      => $jadwal_pickup,
                'total'       => $total_tagihan,
                'catatan'     => $catatan
            ]);

            $order_id = $this->pdo->lastInsertId();

            // Payment tetap dicatat sebagai pending, sama seperti order biasa
            $sqlPayment = "INSERT INTO payments (order_id, metode_bayar, status_pembayaran, waktu_bayar) 
                           VALUES (:order_id, :metode, 'pending', NOW())";
            $stmtPayment = $this->pdo->prepare($sqlPayment);
            $stmtPayment->execute(['order_id' => $order_id, 'metode' => $metode_pembayaran]);

            // Items — boleh kosong untuk draft, makanya tidak ada validasi hasItems di sini
            $sqlItem  = "INSERT INTO order_items (order_id, service_id, jumlah_berat, subtotal) 
                         VALUES (:order_id, :service_id, :qty, :subtotal)";
            $stmtItem = $this->pdo->prepare($sqlItem);

            $sqlPrice  = "SELECT harga FROM services WHERE id = :service_id";
            $stmtPrice = $this->pdo->prepare($sqlPrice);

            foreach ($items as $service_id => $item) {
                if (isset($item['selected']) && $item['selected'] == 1 && $item['qty'] > 0) {
                    $stmtPrice->execute(['service_id' => $service_id]);
                    $serviceData  = $stmtPrice->fetch(PDO::FETCH_ASSOC);
                    $hargaDasar   = $serviceData ? $serviceData['harga'] : 0;
                    $subtotalItem = $item['qty'] * $hargaDasar;

                    $stmtItem->execute([
                        'order_id'   => $order_id,
                        'service_id' => $service_id,
                        'qty'        => $item['qty'],
                        'subtotal'   => $subtotalItem
                    ]);
                }
            }

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    /**
     * Ambil semua draft milik customer tertentu.
     */
    public function getDraftOrders($customer_id) {
        $sql = "SELECT 
                    o.id,
                    o.total_tagihan,
                    o.prioritas,
                    o.jadwal_pickup,
                    o.catatan,
                    o.created_at,
                    p.metode_bayar,
                    GROUP_CONCAT(s.nama_layanan ORDER BY s.nama_layanan SEPARATOR ' & ') AS nama_layanan_list
                FROM orders o
                LEFT JOIN payments p ON p.order_id = o.id
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN services s ON s.id = oi.service_id
                WHERE o.customer_id = :customer_id AND o.status_pesanan = 'draft'
                GROUP BY o.id, p.metode_bayar
                ORDER BY o.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['customer_id' => $customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Aktifkan draft jadi order sungguhan: status 'draft' → 'dijemput'.
     * Hanya bisa dilakukan oleh pemilik draft (customer_id cocok).
     */
    public function activateDraft($order_id, $customer_id) {
        $stmt = $this->pdo->prepare("
            UPDATE orders
            SET status_pesanan = 'dijemput'
            WHERE id = :id
              AND customer_id = :customer_id
              AND status_pesanan = 'draft'
        ");
        $stmt->execute(['id' => $order_id, 'customer_id' => $customer_id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Hapus draft (hard delete, karena draft belum jadi transaksi resmi).
     * Hapus order_items dan payments terkait dulu agar tidak orphan.
     */
    public function deleteDraftOrder($order_id, $customer_id) {
        try {
            $this->pdo->beginTransaction();

            // Pastikan draft ini benar-benar milik customer ini & masih berstatus draft
            $stmt = $this->pdo->prepare("
                SELECT id FROM orders
                WHERE id = :id AND customer_id = :customer_id AND status_pesanan = 'draft'
                LIMIT 1
            ");
            $stmt->execute(['id' => $order_id, 'customer_id' => $customer_id]);
            if (!$stmt->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare("DELETE FROM order_items WHERE order_id = :id")
                       ->execute(['id' => $order_id]);
            $this->pdo->prepare("DELETE FROM payments WHERE order_id = :id")
                       ->execute(['id' => $order_id]);
            $this->pdo->prepare("DELETE FROM orders WHERE id = :id")
                       ->execute(['id' => $order_id]);

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    // =========================================================================
    // ADDRESS & GUEST TRACKING METHODS — ditambahkan untuk fitur Track Order
    // =========================================================================

    /**
     * Update alamat pengiriman untuk satu order milik customer tertentu.
     * Hanya boleh diubah selama order belum 'selesai'/'dibatalkan'.
     */
    public function updateOrderAddress($order_id, $customer_id, $alamat_baru) {
        $sql = "UPDATE orders
                SET alamat_pengiriman = :alamat
                WHERE id = :order_id
                  AND customer_id = :customer_id
                  AND status_pesanan NOT IN ('selesai', 'dibatalkan')";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'alamat'      => $alamat_baru,
            'order_id'    => $order_id,
            'customer_id' => $customer_id,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Cari satu order berdasarkan ID + no HP customer pemilik order,
     * dipakai untuk fitur "Track by ID Without Login". No HP dipakai
     * sebagai verifikasi sederhana agar ID order tidak bisa ditebak
     * sembarangan untuk mengintip order milik orang lain.
     */
    public function getOrderByIdAndPhone($order_id, $no_hp) {
        $sql = "SELECT o.*, u.nama AS nama_customer
                FROM orders o
                JOIN users u ON u.id = o.customer_id
                WHERE o.id = :order_id AND u.no_hp = :no_hp
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_id' => $order_id, 'no_hp' => $no_hp]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}