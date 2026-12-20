<?php
declare(strict_types=1);
require __DIR__.'/../src/base.php';
require __DIR__.'/../src/ai.php';
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; object-src 'none'; base-uri 'none'; form-action 'self'");
header('Cache-Control: no-store');
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($path==='/' || $path==='/index.php') {readfile(__DIR__.'/app.html');exit;}
if (is_string($path) && preg_match('~^/assets/[a-z0-9_-]+\.(css|js|svg|woff2)$~D',$path) && is_file(__DIR__.$path)) return false;
header('Content-Type: application/json; charset=utf-8');
session_name('klinik25781025');
ini_set('session.use_strict_mode','1');
ini_set('session.gc_maxlifetime','7200');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Strict','path'=>'/']);
session_start();
const SELECT_VISIT = 'SELECT k.*,h.nama,h.pemilik,h.hp,h.umur_bulan,h.jenis,p.nama AS petugas
    FROM kunjungan k JOIN hewan h ON k.hewan_id=h.id JOIN petugas p ON k.petugas_id=p.id ';
function metode(string $list): void {
    if(!in_array($_SERVER['REQUEST_METHOD'],explode(', ',$list),true)){
        header('Allow: '.$list);
        gagal(405,'Metode ini tidak diizinkan.');
    }
}
function cariHewan(int $id): array {
    $pet=query('SELECT * FROM hewan WHERE id=?',[$id])->fetch();
    if(!$pet) gagal(404,'Pasien tidak ditemukan.');
    return $pet;
}
function simpanHewan(): never {
    $a=isi(['nama','jenis','umur_bulan','pemilik','hp']);
    $tel=hp(teks($a['hp']??null,'Nomor HP',30));
    if(!preg_match('/^08[0-9]{8,12}$/D',$tel)) gagal(422,'Masukkan nomor HP Indonesia yang valid, misalnya 081234567890.');
    $params=[teks($a['nama']??null,'Nama hewan',80),teks($a['jenis']??null,'Jenis hewan',40),
        angka($a['umur_bulan']??null,0,2400,'Umur (bulan)'),teks($a['pemilik']??null,'Nama pemilik',100),$tel];
    query('INSERT INTO hewan(nama,jenis,umur_bulan,pemilik,hp) VALUES(?,?,?,?,?)',$params);
    $id=(int)db()->lastInsertId();
    header('Location: /api/hewan/'.$id);
    jawab(cariHewan($id),201);
}
function daftarHewan(): never {
    $q=$_GET['q']??'';
    if ($q!=='') $q=teks($q,'Pencarian',100);
    $num=hp($q);
    if(!preg_match('/^[0-9]+$/',$num)) $num='-';
    $rows=query('SELECT h.*, (SELECT MAX(datang) FROM kunjungan k WHERE k.hewan_id=h.id) terakhir
        FROM hewan h WHERE LOCATE(?,nama)>0 OR LOCATE(?,hp)>0 OR LOCATE(?,pemilik)>0
        ORDER BY id DESC',[$q,$num,$q])->fetchAll();
    jawab(['data'=>$rows]);
}
function kunjungan(int $id): array {
    $k=query(SELECT_VISIT.'WHERE k.id=?',[$id])->fetch();
    if(!$k) gagal(404,'Kunjungan tidak ditemukan.');
    return $k;
}
function daftarKunjungan(int $petugas): never {
    $a=isi(['hewan_id','keluhan','urgensi','pakai_ringkasan']);
    $id=angka($a['hewan_id']??null,1,4294967295,'ID hewan');
    cariHewan($id);
    $keluhan=teks($a['keluhan']??null,'Keluhan',2000);
    $urgensi=pilihan($a['urgensi']??null,URGENSI,'Urgensi');
    $pakai=pilihan(array_key_exists('pakai_ringkasan',$a)?$a['pakai_ringkasan']:false,[true,false],'Persetujuan ringkasan');
    $ringkasan=null;
    if($pakai){
        $ai=$_SESSION['ai']??null;
        if(!$ai || $ai['keluhan']!==$keluhan || $ai['hewan_id']!==$id) gagal(409,'Keluhan atau pasien berubah. Ulangi AI atau simpan manual.');
        $ringkasan=$ai['ringkasan'];
    }
    query('INSERT INTO kunjungan(hewan_id,petugas_id,keluhan,ringkasan,urgensi) VALUES(?,?,?,?,?)',
        [$id,$petugas,$keluhan,$ringkasan,$urgensi]);
    unset($_SESSION['ai'],$_SESSION['proses_ai']);
    $new=(int)db()->lastInsertId();
    header('Location: /api/kunjungan/'.$new);
    jawab(kunjungan($new),201);
}
function ubahKunjungan(int $id): never {
    $a=isi(['status','urgensi','versi']);
    if(!array_key_exists('status',$a)&&!array_key_exists('urgensi',$a)) gagal(422,'Pilih status atau urgensi.');
    $old=kunjungan($id);
    $versi=angka(array_key_exists('versi',$a)?$a['versi']:$old['versi'],1,4294967295,'Versi');
    $status=pilihan(array_key_exists('status',$a)?$a['status']:$old['status'],STATUS,'Status');
    $urgensi=pilihan(array_key_exists('urgensi',$a)?$a['urgensi']:$old['urgensi'],URGENSI,'Urgensi');
    if(in_array($old['status'],['selesai','batal'],true)) gagal(409,'Kunjungan sudah ditutup.');
    if($versi!==$old['versi']) gagal(409,'Data sudah berubah. Muat ulang antrean.');
    $r=query('UPDATE kunjungan SET status=?,urgensi=?,versi=versi+1 WHERE id=? AND versi=?',[$status,$urgensi,$id,$versi]);
    if(!$r->rowCount()) gagal(409,'Data sudah berubah. Muat ulang antrean.');
    jawab(kunjungan($id));
}
// Kirim hanya melalui stdin. Keluhan dan ID sesi tidak masuk argumen proses.
function mulaiRingkasan(int $id,string $keluhan): void {
    $job=bin2hex(random_bytes(16));
    $null=PHP_OS_FAMILY==='Windows'?'NUL':'/dev/null';
    $proc=proc_open([PHP_BINARY,ROOT.'/bin/ringkas.php'],[
        0=>['pipe','r'],1=>['file',$null,'w'],2=>['file',$null,'w']
    ],$pipes,realpath(ROOT),null,['bypass_shell'=>true,'create_process_group'=>true]);
    if (!is_resource($proc)) gagal(503,'Proses AI tidak tersedia. Pilih urgensi secara manual.');
    $payload=json_encode(['id'=>$job,'sesi'=>session_id(),'keluhan'=>$keluhan],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $sent=fwrite($pipes[0],$payload);
    fclose($pipes[0]);
    unset($proc);
    if ($sent!==strlen($payload)) gagal(503,'Permintaan AI gagal. Pilih urgensi secara manual.');
    $_SESSION['proses_ai']=['id'=>$job,'hewan_id'=>$id,'keluhan'=>$keluhan,'mulai'=>time()];
    jawab(['proses'=>$job],202);
}
function bacaRingkasan(string $job): never {
    $p=$_SESSION['proses_ai']??null;
    if (!$p || $p['id']!==$job) gagal(409,'Permintaan AI sudah diganti atau ditutup.');
    if (time()-$p['mulai']>300 || (!isset($p['hasil']) && time()-$p['mulai']>45)) {
        unset($_SESSION['proses_ai']);
        gagal(503,'Waktu tunggu AI habis. Pilih urgensi secara manual.');
    }
    if (!isset($p['hasil'])) jawab(['proses'=>$job],202);
    unset($_SESSION['proses_ai']);
    $hasil=$p['hasil'];
    if (isset($hasil['error'])) gagal($hasil['status'],$hasil['error']);
    $ai=$hasil['data'];
    $_SESSION['ai']=['keluhan'=>$p['keluhan'],'hewan_id'=>$p['hewan_id'],'ringkasan'=>$ai['ringkasan'],'saran'=>$ai,'waktu'=>time()];
    jawab($ai);
}

try {
    $m=$_SERVER['REQUEST_METHOD'];
    if ($path==='/api/login') {metode('POST');login();}
    $user=petugas();
    if($m!=='GET' && !hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??'')) gagal(403,'Token formulir tidak valid. Muat ulang halaman.');
    if($path==='/api/sesi') {metode('GET');jawab(['petugas'=>$user,'csrf'=>$_SESSION['csrf']]);}
    if($path==='/api/logout'){
        metode('POST');
        $_SESSION=[];
        setcookie(session_name(),'', ['expires'=>1,'path'=>'/','httponly'=>true,'samesite'=>'Strict']);
        session_destroy();
        jawab(['pesan'=>'Anda sudah keluar.']);
    }
    if($path==='/api/hewan'){
        metode('GET, POST');
        if ($m==='POST') simpanHewan();
        daftarHewan();
    }
    if(preg_match('~^/api/hewan/([1-9]\d{0,9})(/riwayat)?$~D',$path,$match)){
        metode('GET');
        $id=(int)$match[1];
        $pet=cariHewan($id);
        if(!isset($match[2])) jawab($pet);
        jawab(['hewan'=>$pet,'data'=>query(SELECT_VISIT.'WHERE k.hewan_id=? ORDER BY k.datang DESC,k.id DESC',[$id])->fetchAll()]);
    }
    if($path==='/api/antrean'){
        metode('GET');
        // Hanya darurat yang boleh mendahului. ID memecah seri waktu kedatangan.
        $rows=query(SELECT_VISIT."WHERE k.status IN ('menunggu','diperiksa')
            ORDER BY (k.urgensi='darurat') DESC, k.datang ASC, k.id ASC")->fetchAll();
        jawab(['data'=>$rows]);
    }
    if($path==='/api/kunjungan'){
        metode('GET, POST');
        if($m==='POST') daftarKunjungan($user['id']);
        jawab(['data'=>query(SELECT_VISIT.'ORDER BY k.datang DESC,k.id DESC')->fetchAll()]);
    }
    if(preg_match('~^/api/kunjungan/([1-9]\d{0,9})$~D',$path,$match)){
        metode('GET, PATCH');
        if($m==='GET') jawab(kunjungan((int)$match[1]));
        ubahKunjungan((int)$match[1]);
    }
    if (preg_match('~^/api/ai/ringkas/([a-f0-9]{32})$~D',$path,$match)) {
        metode('GET');
        bacaRingkasan($match[1]);
    }
    if($path==='/api/ai/ringkas'){
        metode('POST');
        $a=isi(['keluhan','hewan_id']);
        $id=angka($a['hewan_id']??null,1,4294967295,'ID hewan');
        cariHewan($id);
        $k=teks($a['keluhan']??null,'Keluhan',2000);
        // Tahan klik ganda dari sesi yang sama. Hanya saran tervalidasi yang boleh dipakai kembali.
        $old=$_SESSION['ai']??null;
        if (isset($old['saran'],$old['waktu']) && $old['hewan_id']===$id &&
            $old['keluhan']===$k && time()-$old['waktu']<300) {
            jawab($old['saran']+['tersimpan_di_sesi'=>true]);
        }
        $p=$_SESSION['proses_ai']??null;
        if ($p && $p['hewan_id']===$id && $p['keluhan']===$k && time()-$p['mulai']<45 &&
            ($_SERVER['HTTP_PREFER']??'')==='respond-async') jawab(['proses'=>$p['id']],202);
        unset($_SESSION['ai'],$_SESSION['proses_ai']);
        if (PHP_SAPI==='cli-server' && function_exists('proc_open') && ($_SERVER['HTTP_PREFER']??'')==='respond-async') {
            mulaiRingkasan($id,$k);
        }
        $ai=saranAI($k);
        $_SESSION['ai']=['keluhan'=>$k,'hewan_id'=>$id,'ringkasan'=>$ai['ringkasan'],'saran'=>$ai,'waktu'=>time()];
        jawab($ai);
    }
    gagal(404,'Endpoint tidak ditemukan.');
} catch (Masalah $e) {
    jawab(['error'=>$e->getMessage()],$e->getCode());
} catch (Throwable $e) {
    error_log('Klinik: '.get_class($e).' di '.basename($e->getFile()).':'.$e->getLine());
    jawab(['error'=>'Layanan tidak tersedia. Periksa server dan koneksi basis data.'],500);
}
