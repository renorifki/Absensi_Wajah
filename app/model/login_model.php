<?php
class LoginModel
{
    private const PROFIL = [
        'mahasiswa' => 'SELECT m.nim_mahasiswa AS id, p.nama_personal AS nama, m.status
                          FROM mahasiswa m JOIN personal p ON p.id_personal = m.id_personal
                         WHERE m.id_personal = ?',
        'dosen'     => 'SELECT d.id_dosen AS id, p.nama_personal AS nama, d.status
                          FROM dosen d JOIN personal p ON p.id_personal = d.id_personal
                         WHERE d.id_personal = ?',
        'akademik'  => 'SELECT a.id_akademik AS id, p.nama_personal AS nama, a.status
                          FROM akademik a JOIN personal p ON p.id_personal = a.id_personal
                         WHERE a.id_personal = ?',
    ];

    private const CARI_AKUN_NIM = 'SELECT a.id_akun, a.id_personal, a.password
                                     FROM mahasiswa m
                                     JOIN akun_pengguna a ON a.id_personal = m.id_personal
                                     JOIN peran_pengguna pp ON pp.id_personal = a.id_personal
                                     JOIN peran r ON r.id_peran = pp.id_peran
                                    WHERE CAST(m.nim_mahasiswa AS TEXT) = ? AND LOWER(r.peran) = ?';

    private const CARI_AKUN_EMAIL = 'SELECT a.id_akun, a.id_personal, a.password
                                       FROM akun_pengguna a
                                       JOIN peran_pengguna pp ON pp.id_personal = a.id_personal
                                       JOIN peran r ON r.id_peran = pp.id_peran
                                      WHERE LOWER(a.email) = LOWER(?) AND LOWER(r.peran) = ?';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function roleValid($role): bool
    {
        return is_string($role) && isset(self::PROFIL[$role]);
    }

    public function cariAkun(string $role, string $identifier)
    {
        $stmt = $this->pdo->prepare($role === 'mahasiswa' ? self::CARI_AKUN_NIM : self::CARI_AKUN_EMAIL);
        $stmt->execute([$identifier, $role]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function ambilProfil(string $role, $idPersonal)
    {
        $stmt = $this->pdo->prepare(self::PROFIL[$role]);
        $stmt->execute([$idPersonal]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function sandiCocok($akun, string $password): bool
    {
        if (!$akun) {
            password_hash($password, PASSWORD_DEFAULT);
            return false;
        }
        return password_verify($password, (string)$akun['password']);
    }

    public static function statusAktif($nilai): bool
    {
        return $nilai === true || $nilai === 't' || $nilai === 1 || $nilai === '1';
    }

    public function rehashJikaPerlu(array $akun, string $password): void
    {
        if (!password_needs_rehash($akun['password'], PASSWORD_DEFAULT)) {
            return;
        }
        try {
            $upd = $this->pdo->prepare('UPDATE akun_pengguna SET password = ? WHERE id_akun = ?');
            $upd->execute([password_hash($password, PASSWORD_DEFAULT), $akun['id_akun']]);
        } catch (Throwable $e) {
            error_log('login.php rehash: ' . $e->getMessage());
        }
    }
}
