<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
const ROOT = __DIR__.'/..';
const LOCAL = ROOT.'/.runtime/';
const URGENSI = ['rendah','sedang','darurat'];
const STATUS = ['menunggu','diperiksa','selesai','batal'];
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3316';
        $name = getenv('DB_NAME') ?: 'klinik_25781025';
        $pw = getenv('DB_PASS');
        if ($pw === false) $pw = is_file(LOCAL.'db.key') ? trim(file_get_contents(LOCAL.'db.key')) : '';
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",getenv('DB_USER') ?: 'klinik',$pw,[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}
function query(string $sql,array $args=[]): PDOStatement {
    $q=db()->prepare($sql);
    $q->execute($args);
    return $q;
}
class Masalah extends RuntimeException {}
function gagal(int $status,string $pesan): never {throw new Masalah($pesan,$status);}
function jawab(mixed $data,int $status=200): never {
    http_response_code($status);
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    exit;
}
function isi(array $allowed): array {
    if (strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0])) !== 'application/json') gagal(415,'Kirim data sebagai application/json.');
    $raw=file_get_contents('php://input',false,null,0,16385);
    if (strlen($raw)>16384) gagal(413,'Isi permintaan terlalu panjang.');
    $obj=json_decode($raw);
    if (!is_object($obj)) gagal(400,'Body harus berupa objek JSON yang valid.');
    $a=(array)$obj;
    if (array_diff(array_keys($a),$allowed)) gagal(422,'Ada kolom yang tidak dikenali.');
    return $a;
}
function teks(mixed $v,string $nama,int $max): string {
    if (!is_string($v) || !mb_check_encoding($v,'UTF-8') || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/',$v)) gagal(422,"$nama tidak valid.");
    $v=trim(preg_replace('/\s+/u',' ',$v));
    if ($v==='' || mb_strlen($v)>$max) gagal(422,"$nama wajib diisi, maksimal $max karakter.");
    return $v;
}
function pilihan(mixed $v,array $allowed,string $label): string|bool {
    if(!in_array($v,$allowed,true)) gagal(422,"$label tidak valid.");
    return $v;
}
function angka(mixed $v,int $min,int $max,string $label): int {
    if (!is_int($v)||$v<$min||$v>$max) gagal(422,"$label harus bilangan bulat antara $min dan $max.");
    return $v;
}
function hp(string $v): string {
    $value=preg_replace('/[\s().-]/','',$v);
    return preg_replace('/^\+?62/','0',$value);
}
function petugas(): array {
    if (empty($_SESSION['user']) || time()-($_SESSION['aktif']??0)>7200) {
        unset($_SESSION['user']);
        gagal(401,'Silakan masuk kembali sebagai petugas.');
    }
    $_SESSION['aktif']=time();
    return $_SESSION['user'];
}
function sesiBaru(): array {
    session_regenerate_id(true);
    $_SESSION['csrf']=bin2hex(random_bytes(24));
    return ['petugas'=>petugas(),'csrf'=>$_SESSION['csrf']];
}
function login(): never {
    $a=isi(['username','password']);
    $name=teks($a['username']??null,'Nama pengguna',40);
    $pass=$a['password']??null;
    if(!is_string($pass)||$pass===''||strlen($pass)>200) gagal(422,'Isi kata sandi.');
    $user=query('SELECT * FROM petugas WHERE username=?',[$name])->fetch();
    $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if(!password_verify($pass,$user['password_hash']??$dummy)||!$user) gagal(401,'Nama pengguna atau kata sandi salah.');
    unset($user['password_hash']);
    $_SESSION=['user'=>$user,'aktif'=>time()];
    jawab(sesiBaru());
}
