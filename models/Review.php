<?php

class Review {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Ambil review berdasarkan order_id.
     * Return: array review | false jika belum ada
     */
    public function getByOrderId($order_id) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM reviews
            WHERE order_id = :order_id
            LIMIT 1
        ");
        $stmt->execute(['order_id' => $order_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Buat review baru.
     * Validasi:
     *  - Order harus milik customer ini
     *  - Order harus berstatus 'selesai'
     *  - Order belum pernah direview (1 order = 1 review)
     *
     * Return: 'ok' | 'already_reviewed' | 'not_eligible' | 'error'
     */
    public function create($order_id, $user_id, $rating, $komentar) {
        // Cek order: harus milik user ini & statusnya selesai
        $stmt = $this->pdo->prepare("
            SELECT id FROM orders
            WHERE id = :order_id
              AND customer_id = :user_id
              AND status_pesanan = 'selesai'
            LIMIT 1
        ");
        $stmt->execute(['order_id' => $order_id, 'user_id' => $user_id]);
        if (!$stmt->fetchColumn()) {
            return 'not_eligible';
        }

        // Cek apakah sudah pernah direview
        $existing = $this->getByOrderId($order_id);
        if ($existing) {
            return 'already_reviewed';
        }

        // Insert review
        $stmt = $this->pdo->prepare("
            INSERT INTO reviews (user_id, order_id, rating, komentar, created_at)
            VALUES (:user_id, :order_id, :rating, :komentar, NOW())
        ");
        $ok = $stmt->execute([
            'user_id'  => $user_id,
            'order_id' => $order_id,
            'rating'   => (int) $rating,
            'komentar' => trim($komentar),
        ]);

        return $ok ? 'ok' : 'error';
    }
}
?>