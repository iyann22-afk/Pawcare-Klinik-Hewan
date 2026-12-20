<?php
declare(strict_types=1);
require __DIR__.'/../src/base.php';
require __DIR__.'/../src/ai.php';
$secret=trim((string)fgets(STDIN));
$model=trim((string)fgets(STDIN));
if ($secret==='' || preg_match('/\s/',$secret)) exit("Key kosong atau tidak valid.\n");
if ($model==='') {
    try {
        $models=omni('/v1/models',$secret)['data']??[];
        $ids=array_filter(array_column($models,'id'),'is_string');
        if(count($ids)!==1) {
            echo "Pilih model sesuai petunjuk dosen dan ulangi konfigurasi. Model yang tersedia:\n";
            foreach ($ids as $id) if (preg_match('~^[\w./:-]+$~',$id)) echo $id.PHP_EOL;
            exit(1);
        }
        $model=reset($ids);
    } catch(Throwable) {exit("Daftar model gagal dimuat. Minta nama model dari dosen.\n");}
}
if (!preg_match('~^[\w./:-]{1,160}$~',$model)) exit("Nama model tidak valid.\n");
$file=lokasiOmni();
if (!is_dir(dirname($file)) && !mkdir(dirname($file),0700,true)) exit("Folder konfigurasi tidak dapat dibuat.\n");
if(file_put_contents($file,json_encode(['model'=>$model,'key'=>$secret],JSON_THROW_ON_ERROR),LOCK_EX)===false) {
    exit("Konfigurasi tidak dapat disimpan. Periksa izin folder.\n");
}
if(PHP_OS_FAMILY!=='Windows') chmod($file,0600);
echo "Konfigurasi tersimpan untuk model $model. Coba Ringkas dengan AI di formulir.\n";
