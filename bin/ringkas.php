<?php
// PHP -S di Windows hanya menangani satu request pada satu waktu.
// Panggilan OmniRoute berjalan terpisah agar pendaftaran manual tetap tersedia.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../src/base.php';
require __DIR__.'/../src/ai.php';

$job=json_decode(stream_get_contents(STDIN),true,flags:JSON_THROW_ON_ERROR);
try {
    $hasil=['data'=>saranAI($job['keluhan'])];
} catch (Masalah $e) {
    $hasil=['status'=>$e->getCode(),'error'=>$e->getMessage()];
} catch (Throwable) {
    $hasil=['status'=>503,'error'=>'AI gagal memproses keluhan. Pilih urgensi secara manual.'];
}

// Ambil kunci sesi hanya ketika hasil sudah siap. Abaikan pekerjaan yang dibatalkan.
session_name('klinik25781025');
session_id($job['sesi']);
session_start(['use_cookies'=>0,'use_strict_mode'=>1,'gc_maxlifetime'=>7200]);
if (isset($_SESSION['user']) && ($_SESSION['proses_ai']['id']??null)===$job['id']) {
    $_SESSION['proses_ai']['hasil']=$hasil;
}
session_write_close();
