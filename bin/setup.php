<?php
declare(strict_types=1);
require_once __DIR__.'/../src/base.php';
if (!is_dir(LOCAL)) mkdir(LOCAL,0700,true);
$pdo=db();
$pdo->exec(file_get_contents(ROOT.'/database.sql'));
$passfile=LOCAL.'petugas.txt';
if (!query('SELECT COUNT(*) FROM petugas')->fetchColumn()) {
    $pass=getenv('KLINIK_PASSWORD') ?: bin2hex(random_bytes(6));
    if (strlen($pass)<10 || strlen($pass)>72) {
        fwrite(STDERR,"Kata sandi harus sepanjang 10 hingga 72 byte.\n");
        exit(1);
    }
    query('INSERT INTO petugas(username,nama,password_hash) VALUES (?,?,?)',['petugas','Yandri Utama',password_hash($pass,PASSWORD_DEFAULT)]);
    if (!getenv('KLINIK_PASSWORD')) file_put_contents($passfile,$pass,LOCK_EX);
}
if (in_array('--demo',$argv,true) && !query('SELECT COUNT(*) FROM hewan')->fetchColumn()) {
    $pdo->beginTransaction();
    $demo=[
        ['Milo','Kucing',26,'Ayu Lestari','Vaksinasi rutin tahunan.','rendah'],
        ['Bimo','Anjing',47,'Dimas Putra','Nafsu makan berkurang sejak kemarin.','sedang'],
        ['Mochi','Kelinci',10,'Nadia Putri','Kontrol rutin dan potong kuku.','rendah'],
        ['Luna','Kucing',18,'Sari Dewi','Datang setelah tertabrak, sulit berdiri.','darurat'],
        ['Milo','Anjing',34,'Raka Pratama','Telinga sering digaruk sejak dua hari lalu.','sedang'],
        ['Oyen','Kucing',15,'Fajar Hadi','Pemeriksaan rutin.','rendah']
    ];
    $uid=query('SELECT id FROM petugas ORDER BY id LIMIT 1')->fetchColumn();
    foreach ($demo as $i=>[$nama,$jenis,$umur,$pemilik,$keluhan,$urgensi]) {
        query('INSERT INTO hewan(nama,jenis,umur_bulan,pemilik,hp) VALUES(?,?,?,?,?)',[$nama,$jenis,$umur,$pemilik,'08000000000'.($i+1)]);
        $id=$pdo->lastInsertId();
        $add=fn($k,$u,$s,$m)=>query('INSERT INTO kunjungan(hewan_id,petugas_id,keluhan,urgensi,status,datang) VALUES(?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? MINUTE))',[$id,$uid,$k,$u,$s,$m]);
        if($i===0) $add('Pemeriksaan bulu.','rendah','selesai',14400);
        if($i===1) $add('Kontrol ditunda pemilik.','rendah','batal',7200);
        $add($keluhan,$urgensi,match($i){1=>'diperiksa',5=>'selesai',default=>'menunggu'},48-$i*8);
    }
    $pdo->commit();
}
echo "Basis data siap. Akun awal: petugas. Sandi lokal tersimpan di .runtime/petugas.txt jika dibuat otomatis.\n";
