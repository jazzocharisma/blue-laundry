<?php

class Analytics {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // ─── Dashboard Stats ──────────────────────────────────────────────────────

    /**
     * Statistik ringkas untuk widget cards di dashboard utama.
     * Return: revenue_hari_ini, total_orders_hari_ini, pesanan_terlambat,
     *         avg_order_value, staff_aktif
     */
    public function getDashboardStats() {
        $today = date('Y-m-d');

        // Revenue hari ini (hanya order yang sudah paid)
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(o.total_tagihan), 0) AS revenue
            FROM orders o
            JOIN payments p ON p.order_id = o.id
            WHERE DATE(o.created_at) = ?
              AND p.status_pembayaran = 'paid'
        ");
        $stmt->execute([$today]);
        $revenueHariIni = (float) $stmt->fetchColumn();

        // Revenue kemarin (untuk hitung % perubahan)
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(o.total_tagihan), 0) AS revenue
            FROM orders o
            JOIN payments p ON p.order_id = o.id
            WHERE DATE(o.created_at) = ?
              AND p.status_pembayaran = 'paid'
        ");
        $stmt->execute([$yesterday]);
        $revenueKemarin = (float) $stmt->fetchColumn();

        // Hitung persentase perubahan revenue
        $revenueChangePercent = 0;
        if ($revenueKemarin > 0) {
            $revenueChangePercent = round((($revenueHariIni - $revenueKemarin) / $revenueKemarin) * 100, 1);
        }

        // Total orders hari ini (semua status kecuali dibatalkan)
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM orders
            WHERE DATE(created_at) = ?
              AND status_pesanan != 'dibatalkan'
        ");
        $stmt->execute([$today]);
        $totalOrdersHariIni = (int) $stmt->fetchColumn();

        // Pesanan terlambat: estimasi_selesai sudah lewat tapi belum selesai/dibatalkan
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM orders
            WHERE estimasi_selesai < NOW()
              AND status_pesanan NOT IN ('selesai', 'dibatalkan')
        ");
        $stmt->execute();
        $pesananTerlambat = (int) $stmt->fetchColumn();

        // Avg order value hari ini
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(AVG(total_tagihan), 0) FROM orders
            WHERE DATE(created_at) = ?
              AND status_pesanan != 'dibatalkan'
        ");
        $stmt->execute([$today]);
        $avgOrderValue = (float) $stmt->fetchColumn();

        // Staff aktif (status_aktif = 1 dan role = 'staff')
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM users
            WHERE role = 'staff' AND status_aktif = 1
        ");
        $stmt->execute();
        $staffAktif = (int) $stmt->fetchColumn();

        return [
            'revenue_hari_ini'       => $revenueHariIni,
            'revenue_kemarin'        => $revenueKemarin,
            'revenue_change_percent' => $revenueChangePercent,
            'total_orders_hari_ini'  => $totalOrdersHariIni,
            'pesanan_terlambat'      => $pesananTerlambat,
            'avg_order_value'        => $avgOrderValue,
            'staff_aktif'            => $staffAktif,
        ];
    }

    // ─── Revenue Chart ────────────────────────────────────────────────────────

    /**
     * Data revenue harian untuk line chart di dashboard.
     * Default: bulan berjalan saat ini.
     * Return: array ['labels' => [...], 'data' => [...], 'total_bulan' => float]
     */
    public function getRevenueByDate($startDate = null, $endDate = null) {
        if (!$startDate) $startDate = date('Y-m-01');           // awal bulan ini
        if (!$endDate)   $endDate   = date('Y-m-d');            // hari ini

        $stmt = $this->pdo->prepare("
            SELECT
                DATE(o.created_at)           AS tanggal,
                COALESCE(SUM(o.total_tagihan), 0) AS revenue
            FROM orders o
            JOIN payments p ON p.order_id = o.id
            WHERE DATE(o.created_at) BETWEEN ? AND ?
              AND p.status_pembayaran = 'paid'
            GROUP BY DATE(o.created_at)
            ORDER BY tanggal ASC
        ");
        $stmt->execute([$startDate, $endDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Isi hari yang tidak ada transaksi dengan 0 (supaya chart tidak lompat)
        $map = [];
        foreach ($rows as $r) {
            $map[$r['tanggal']] = (float) $r['revenue'];
        }

        $labels = [];
        $data   = [];
        $period = new DatePeriod(
            new DateTime($startDate),
            new DateInterval('P1D'),
            (new DateTime($endDate))->modify('+1 day')
        );
        foreach ($period as $dt) {
            $key      = $dt->format('Y-m-d');
            $labels[] = $dt->format('j M');   // contoh: "1 Mei"
            $data[]   = $map[$key] ?? 0;
        }

        $totalBulan = array_sum($data);

        // Periode pembanding: durasi sama, digeser mundur sesuai range yang dipilih
        $start    = new DateTime($startDate);
        $end      = new DateTime($endDate);
        $duration = $start->diff($end)->days;

        $prevEnd   = (clone $start)->modify('-1 day');
        $prevStart = (clone $prevEnd)->modify("-{$duration} days");

        $firstDayLastMonth = $prevStart->format('Y-m-d');
        $lastDayLastMonth  = $prevEnd->format('Y-m-d');
        $stmt2 = $this->pdo->prepare("
            SELECT COALESCE(SUM(o.total_tagihan), 0)
            FROM orders o
            JOIN payments p ON p.order_id = o.id
            WHERE DATE(o.created_at) BETWEEN ? AND ?
              AND p.status_pembayaran = 'paid'
        ");
        $stmt2->execute([$firstDayLastMonth, $lastDayLastMonth]);
        $totalBulanLalu = (float) $stmt2->fetchColumn();

        $changePercent = 0;
        if ($totalBulanLalu > 0) {
            $changePercent = round((($totalBulan - $totalBulanLalu) / $totalBulanLalu) * 100, 1);
        }

        return [
            'labels'           => $labels,
            'data'             => $data,
            'total_bulan'      => $totalBulan,
            'total_bulan_lalu' => $totalBulanLalu,
            'change_percent'   => $changePercent,
        ];
    }

    // ─── Order Statistics ─────────────────────────────────────────────────────

    /**
     * Jumlah order per status (untuk laporan / widget).
     */
    public function getOrdersByStatus() {
        $stmt = $this->pdo->prepare("
            SELECT status_pesanan, COUNT(*) AS jumlah
            FROM orders
            GROUP BY status_pesanan
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ─── Top Customers ────────────────────────────────────────────────────────

    /**
     * Customer dengan total transaksi terbesar.
     */
    public function getTopCustomers($limit = 5) {
        $stmt = $this->pdo->prepare("
            SELECT
                u.id,
                u.nama,
                COUNT(o.id)              AS total_order,
                SUM(o.total_tagihan)     AS total_belanja
            FROM users u
            JOIN orders o ON o.customer_id = u.id
            WHERE u.role = 'customer'
              AND o.status_pesanan != 'dibatalkan'
            GROUP BY u.id, u.nama
            ORDER BY total_belanja DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─── Top Services ─────────────────────────────────────────────────────────

    /**
     * Layanan yang paling banyak dipesan.
     */
    public function getTopServices($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT
                s.id,
                s.nama_layanan,
                s.kategori,
                s.harga,
                s.satuan,
                COUNT(oi.id)             AS total_dipesan,
                SUM(oi.jumlah_berat)     AS total_berat,
                SUM(oi.subtotal)         AS total_revenue
            FROM services s
            JOIN order_items oi ON oi.service_id = s.id
            JOIN orders o ON o.id = oi.order_id
            WHERE o.status_pesanan != 'dibatalkan'
            GROUP BY s.id, s.nama_layanan, s.kategori, s.harga, s.satuan
            ORDER BY total_dipesan DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─── Staff Performance ────────────────────────────────────────────────────

    /**
     * Performa tiap staff: jumlah order diproses + avg rating.
     * Diurutkan dari yang paling banyak handle order.
     */
    public function getStaffPerformance($limit = 5) {
        $stmt = $this->pdo->prepare("
            SELECT
                u.id,
                u.nama,
                u.status_aktif,
                COUNT(o.id)                     AS total_order,
                COALESCE(AVG(r.rating), 0)      AS avg_rating,
                COUNT(DISTINCT r.id)            AS total_review
            FROM users u
            LEFT JOIN orders o  ON o.staff_id   = u.id
                               AND o.status_pesanan = 'selesai'
            LEFT JOIN reviews r ON r.order_id   = o.id
            WHERE u.role = 'staff'
            GROUP BY u.id, u.nama, u.status_aktif
            ORDER BY total_order DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─── Payment Method Stats ─────────────────────────────────────────────────

    /**
     * Distribusi metode pembayaran dalam range tanggal tertentu.
     * Dipakai untuk pie chart di Reports.
     */
    public function getPaymentMethodStats($startDate = null, $endDate = null) {
        if (!$startDate) $startDate = date('Y-m-01');
        if (!$endDate)   $endDate   = date('Y-m-d');

        $stmt = $this->pdo->prepare("
            SELECT
                p.metode_bayar,
                COUNT(*)             AS jumlah,
                SUM(o.total_tagihan) AS total
            FROM payments p
            JOIN orders o ON o.id = p.order_id
            WHERE p.status_pembayaran = 'paid'
              AND DATE(p.waktu_bayar) BETWEEN ? AND ?
            GROUP BY p.metode_bayar
            ORDER BY total DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─── Recent Orders (untuk tabel dashboard) ────────────────────────────────

    /**
     * N order terbaru dari semua status, lengkap dengan info customer & staff.
     */
    public function getRecentOrders($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT
                o.id,
                o.total_tagihan,
                o.status_pesanan,
                o.prioritas,
                o.created_at,
                o.estimasi_selesai,
                o.jadwal_pickup,
                uc.nama  AS nama_customer,
                us.nama  AS nama_staff
            FROM orders o
            LEFT JOIN users uc ON uc.id = o.customer_id
            LEFT JOIN users us ON us.id = o.staff_id
            ORDER BY o.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}