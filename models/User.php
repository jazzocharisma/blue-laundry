<?php

class User {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // =========================================================================
    // METHOD EXISTING (customer & auth) — TIDAK DIUBAH
    // =========================================================================

    public function getUserById($user_id) {
        $sql = "SELECT id, nama, email, no_hp, role, status_aktif, created_at 
                FROM users 
                WHERE id = :id 
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getCustomerStats($user_id) {
        $sql = "SELECT 
                    COUNT(*) AS total_order,
                    COALESCE(SUM(total_tagihan), 0) AS total_pengeluaran
                FROM orders
                WHERE customer_id = :user_id
                  AND status_pesanan = 'selesai'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile($user_id, $nama, $email, $no_hp) {
        $stmtCek = $this->pdo->prepare(
            "SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1"
        );
        $stmtCek->execute(['email' => $email, 'id' => $user_id]);
        if ($stmtCek->fetch()) {
            return 'email_taken';
        }

        $sql = "UPDATE users 
                SET nama = :nama, email = :email, no_hp = :no_hp 
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $ok = $stmt->execute([
            'nama'  => $nama,
            'email' => $email,
            'no_hp' => $no_hp,
            'id'    => $user_id
        ]);
        return $ok ? 'ok' : 'error';
    }

    public function updatePassword($user_id, $password_lama, $password_baru) {
        $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password_lama, $user['password'])) {
            return 'wrong_password';
        }

        $hash = password_hash($password_baru, PASSWORD_DEFAULT);
        $stmtUp = $this->pdo->prepare("UPDATE users SET password = :pw WHERE id = :id");
        $ok = $stmtUp->execute(['pw' => $hash, 'id' => $user_id]);
        return $ok ? 'ok' : 'error';
    }

    // =========================================================================
    // METHOD BARU — untuk Owner Dashboard (staff management)
    // =========================================================================

    /**
     * Ambil semua staff, opsional filter by status_aktif dan search nama/email.
     */
    public function getAllStaff($filterStatus = null, $search = null) {
        $sql    = "SELECT id, nama, email, no_hp, status_aktif, created_at
                   FROM users
                   WHERE role = 'staff'";
        $params = [];

        if ($filterStatus !== null && $filterStatus !== '') {
            $sql     .= " AND status_aktif = :status";
            $params['status'] = (int) $filterStatus;
        }

        if ($search && trim($search) !== '') {
            $sql     .= " AND (nama LIKE :search OR email LIKE :search2)";
            $like     = '%' . trim($search) . '%';
            $params['search']  = $like;
            $params['search2'] = $like;
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detail satu staff berdasarkan ID (hanya role = 'staff').
     */
    public function getStaffById($staffId) {
        $stmt = $this->pdo->prepare("
            SELECT id, nama, email, no_hp, status_aktif, created_at
            FROM users
            WHERE id = :id AND role = 'staff'
            LIMIT 1
        ");
        $stmt->execute(['id' => $staffId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Cek apakah email sudah dipakai user lain.
     * Bisa exclude ID tertentu (untuk kasus edit).
     */
    public function isEmailTaken($email, $excludeId = null) {
        if ($excludeId) {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM users WHERE email = :email AND id != :id"
            );
            $stmt->execute(['email' => $email, 'id' => $excludeId]);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM users WHERE email = :email"
            );
            $stmt->execute(['email' => $email]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Tambah staff baru. Password di-hash bcrypt.
     * Return: int ID staff baru | 'email_taken' | false
     */
    public function createStaff($data) {
        if (empty($data['nama']) || empty($data['email']) || empty($data['password'])) {
            return false;
        }

        if ($this->isEmailTaken($data['email'])) {
            return 'email_taken';
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO users (nama, email, no_hp, password, role, status_aktif, created_at)
            VALUES (:nama, :email, :no_hp, :password, 'staff', 1, NOW())
        ");
        $stmt->execute([
            'nama'     => trim($data['nama']),
            'email'    => trim($data['email']),
            'no_hp'    => trim($data['no_hp'] ?? ''),
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Edit data staff. Hanya field yang dikirim yang diupdate.
     * Jika 'password' diisi, sekalian ganti password.
     * Return: true | 'email_taken' | false
     */
    public function updateStaff($staffId, $data) {
        if (!empty($data['email']) && $this->isEmailTaken($data['email'], $staffId)) {
            return 'email_taken';
        }

        $fields = [];
        $params = ['id' => $staffId];

        if (!empty($data['nama'])) {
            $fields[] = "nama = :nama";
            $params['nama'] = trim($data['nama']);
        }
        if (!empty($data['email'])) {
            $fields[] = "email = :email";
            $params['email'] = trim($data['email']);
        }
        if (isset($data['no_hp'])) {
            $fields[] = "no_hp = :no_hp";
            $params['no_hp'] = trim($data['no_hp']);
        }
        if (!empty($data['password'])) {
            $fields[] = "password = :password";
            $params['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['status_aktif'])) {
            $fields[] = "status_aktif = :status_aktif";
            $params['status_aktif'] = (int) $data['status_aktif'];
        }

        if (empty($fields)) return false;

        $sql  = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id AND role = 'staff'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return true;
    }

    /**
     * Soft delete staff: set status_aktif = 0.
     * Tolak jika masih ada order aktif.
     * Return: true | 'has_active_orders' | false
     */
    public function deleteStaff($staffId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM orders
            WHERE staff_id = :id
              AND status_pesanan NOT IN ('selesai', 'dibatalkan')
        ");
        $stmt->execute(['id' => $staffId]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'has_active_orders';
        }

        $stmt = $this->pdo->prepare("
            UPDATE users SET status_aktif = 0
            WHERE id = :id AND role = 'staff'
        ");
        $stmt->execute(['id' => $staffId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Toggle status aktif staff (1 → 0 atau 0 → 1).
     * Return: int status baru | false jika tidak ditemukan
     */
    public function toggleStaffStatus($staffId) {
        $stmt = $this->pdo->prepare(
            "SELECT status_aktif FROM users WHERE id = :id AND role = 'staff' LIMIT 1"
        );
        $stmt->execute(['id' => $staffId]);
        $current = $stmt->fetchColumn();

        if ($current === false) return false;

        $newStatus = $current ? 0 : 1;
        $stmt = $this->pdo->prepare(
            "UPDATE users SET status_aktif = :status WHERE id = :id AND role = 'staff'"
        );
        $stmt->execute(['status' => $newStatus, 'id' => $staffId]);

        return $newStatus;
    }
}