<?php
// PHP 8.2+ | Uji server sementara dan DB terpisah. Tidak menghubungi OmniRoute.
declare(strict_types=1);
require_once __DIR__.'/../src/base.php';
require __DIR__.'/../src/ai.php';
if (PHP_SAPI!=='cli') exit;
putenv('DB_NAME=klinik_25781025_test');
putenv('OMNIROUTE_DISABLED=1');
putenv('OMNIROUTE_API_KEY=');
putenv('OMNIROUTE_MODEL=');
putenv('KLINIK_PASSWORD='.bin2hex(random_bytes(12)));
require ROOT.'/bin/setup.php';
query("UPDATE petugas SET password_hash=? WHERE username='petugas'",[password_hash(getenv('KLINIK_PASSWORD'),PASSWORD_DEFAULT)]);
$n=0;
function cek(bool $ok,string $nama):void {
    global $n;
    if(!$ok) throw new Exception('Gagal: '.$nama);
    echo (++$n)." OK $nama\n";
}
function callAPI(string $m,string $path,?array $a=null,int $expected=200,bool $csrf=true,bool $async=false):array{
    global $curl,$token,$url;
    $headers=['Content-Type: application/json'];
    if($async) $headers[]='Prefer: respond-async';
    if($csrf && $token) $headers[]='X-CSRF-Token: '.$token;
    curl_setopt_array($curl,[CURLOPT_URL=>$url.'/api/'.$path,CURLOPT_CUSTOMREQUEST=>$m,CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_POSTFIELDS=>$a===null?'':json_encode($a),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>4]);
    $text=curl_exec($curl);
    $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
    $json=json_decode((string)$text,true);
    cek($status===$expected && is_array($json),"$m $path ($status, diharapkan $expected)");
    return $json;
}
$curl=curl_init();
curl_setopt($curl,CURLOPT_COOKIEFILE,'');
$token='';
$port=random_int(20000,46000);
$url="http://127.0.0.1:$port";
$log=LOCAL.'tests.log';
$proc=proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",'-t','public','public/index.php'],[
    0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']
],$pipes,realpath(ROOT));
if(!is_resource($proc))throw new Exception('Server gagal dimulai.');
try{
    for($t=0;$t<50;$t++){
        usleep(100000);
        $conn=@fsockopen('127.0.0.1',$port,$errno,$str,0.2);
        if($conn){fclose($conn);break;}
    }
    callAPI('GET','antrean',null,401);
    callAPI('POST','login',['username'=>'petugas','password'=>'salah'],401);
    $s=callAPI('POST','login',['username'=>'petugas','password'=>getenv('KLINIK_PASSWORD')]);
    $token=$s['csrf'];
    cek(strlen($token)===48 && !isset($s['petugas']['password_hash']),'Sesi tanpa hash sandi');
    callAPI('GET','sesi');
    callAPI('POST','hewan',[],403,false);
    $name='Milo '.bin2hex(random_bytes(4));
    $hp='081'.random_int(100000000,999999999);
    $pet=['nama'=>$name,'jenis'=>'Kucing','umur_bulan'=>8,'pemilik'=>'Ayu','hp'=>$hp];
    callAPI('POST','hewan',['hp'=>'rusak']+$pet,422);
    callAPI('POST','hewan',['umur_bulan'=>-1]+$pet,422);
    $a=callAPI('POST','hewan',$pet,201)['id'];
    $b=callAPI('POST','hewan',['pemilik'=>'Tara','hp'=>'082111111111']+$pet,201)['id'];
    cek(count(callAPI('GET','hewan?q='.rawurlencode($name))['data'])===2,'Dua hewan dengan nama sama');
    cek(callAPI('GET','hewan?q=%2B62'.substr($hp,1))['data'][0]['id']===$a,'Pencarian 08 dan +62');
    callAPI('GET','hewan/'.$a);
    $data=['hewan_id'=>$a,'keluhan'=>'Muntah pagi ini','urgensi'=>'rendah'];
    callAPI('POST','kunjungan',['hewan_id'=>4294967295]+$data,404);
    callAPI('POST','kunjungan',['urgensi'=>'penting']+$data,422);
    callAPI('POST','kunjungan',['keluhan'=>'   ']+$data,422);
    callAPI('POST','kunjungan',['keluhan'=>str_repeat('a',2001)]+$data,422);
    callAPI('POST','kunjungan',['pakai_ringkasan'=>null]+$data,422);
    callAPI('POST','kunjungan',['pakai_ringkasan'=>'true']+$data,422);
    callAPI('POST','kunjungan',['ringkasan'=>'teks bebas']+$data,422);
    callAPI('POST','kunjungan',['pakai_ringkasan'=>true]+$data,409);
    callAPI('POST','ai/ringkas',['hewan_id'=>$a,'keluhan'=>''],422);
    callAPI('POST','ai/ringkas',['hewan_id'=>$a,'keluhan'=>'Lemas'],503);
    $job=callAPI('POST','ai/ringkas',['hewan_id'=>$a,'keluhan'=>'Lemas'],202,true,true);
    cek(preg_match('/^[a-f0-9]{32}$/D',$job['proses'])===1,'ID proses AI');
    callAPI('GET','ai/ringkas/'.str_repeat('0',32),null,409);
    $jobUrl='ai/ringkas/'.$job['proses'];
    for ($i=0;$i<40;$i++) {
        usleep(100000);
        curl_setopt_array($curl,[CURLOPT_URL=>$url.'/api/'.$jobUrl,CURLOPT_CUSTOMREQUEST=>'GET']);
        $result=json_decode((string)curl_exec($curl),true);
        $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        if ($status!==202) break;
    }
    cek($status===503 && str_contains($result['error']??'','dinonaktifkan'),'Kegagalan AI latar belakang diterima dan pendaftaran tetap bisa dilanjutkan');
    callAPI('GET',$jobUrl,null,409);
    $ids=[];
    foreach(['rendah','sedang','darurat','darurat'] as $u){
        $r=callAPI('POST','kunjungan',['urgensi'=>$u]+$data,201);
        $ids[]=$r['id'];
        cek($r['status']==='menunggu' && $r['ringkasan']===null,'Pendaftaran manual');
    }
    [$l,$m,$d,$d2]=$ids;
    $urutan=fn()=>array_values(array_intersect(array_column(callAPI('GET','antrean')['data'],'id'),$ids));
    cek($urutan()===[$d,$d2,$l,$m],'Darurat FIFO, kemudian rendah dan sedang sesuai kedatangan');
    callAPI('PATCH',"kunjungan/$l",['urgensi'=>'darurat','versi'=>1]);
    cek($urutan()===[$l,$d,$d2,$m],'Koreksi urgensi memindahkan pasien sesuai jam asli');
    callAPI('PATCH',"kunjungan/$l",['status'=>'batal','versi'=>1],409);
    callAPI('PATCH',"kunjungan/$l",['status'=>'batal','versi'=>null],422);
    callAPI('PATCH',"kunjungan/$l",['status'=>'batal','versi'=>3],409);
    callAPI('PATCH',"kunjungan/$l",['urgensi'=>null],422);
    callAPI('PATCH',"kunjungan/$l",['keluhan'=>'ubah'],422);
    callAPI('PATCH',"kunjungan/$l",['status'=>'hapus'],422);
    callAPI('DELETE',"kunjungan/$l",null,405);
    callAPI('PATCH',"kunjungan/$l",['status'=>'diperiksa']);
    cek(in_array($l,$urutan(),true),'Sedang diperiksa tetap terlihat');
    callAPI('PATCH',"kunjungan/$l",['status'=>'selesai']);
    callAPI('PATCH',"kunjungan/$m",['status'=>'batal']);
    callAPI('PATCH',"kunjungan/$m",['status'=>'menunggu'],409);
    cek($urutan()===[$d,$d2],'Selesai dan batal keluar dari antrean');
    foreach([$d,$d2] as $id)callAPI('PATCH',"kunjungan/$id",['status'=>'selesai']);
    $riw=callAPI('GET',"hewan/$a/riwayat")['data'];
    cek(count($riw)===4 && in_array('batal',array_column($riw,'status'),true) && !empty($riw[0]['datang']) && $riw[0]['keluhan']===$data['keluhan'],'Riwayat utuh termasuk batal');
    cek(count(callAPI('GET',"hewan/$b/riwayat")['data'])===0,'Riwayat dua Milo tidak tercampur');
    callAPI('GET',"kunjungan/$m");
    callAPI('GET','kunjungan');
    callAPI('POST','logout');
    callAPI('GET',"hewan/$a/riwayat",null,401);
    $good=['pengamatan'=>[['kode'=>'lemas','waktu'=>'kemarin'],['kode'=>'muntah','waktu'=>'pagi']],'urgensi'=>'sedang'];
    $valid=periksaAI(json_encode($good));
    cek($valid['ringkasan']==='Menurut pemilik, hewan tampak lemas sejak kemarin dan muntah pagi ini.' && $valid['urgensi']==='sedang','Ringkasan terkontrol dari respons simulasi');
    foreach(['invalid',null,'{}',json_encode(['urgensi'=>'tinggi']+$good),json_encode(['diagnosis'=>'contoh']+$good),json_encode(['pengamatan'=>[['kode'=>'obat','waktu'=>'baru']]]+$good)] as $bad){
        try{periksaAI($bad);cek(false,'respons AI harus ditolak');}catch(Masalah $e){cek($e->getCode()===502,'Keluaran AI tidak sah ditolak');}
    }
    // Reproduksi dua format nyata model tanpa memanggil layanan eksternal.
    $panjang=['urgensi'=>'sedang','pengamatan'=>[
        'tidak_makan:dua_hari','muntah:pagi','lemas:hari_ini','sering_tidur:hari_ini','jarang_minum:hari_ini'
    ]];
    $hasil=periksaAI("```json\n".json_encode($panjang)."\n```");
    cek($hasil['ringkasan']==='Menurut pemilik, hewan tidak mau makan selama dua hari dan muntah pagi ini. Hari ini, hewan juga tampak lemas, lebih sering tidur dan lebih jarang minum.', 'Lima pengamatan dan variasi kode minum');
    $panjang['pengamatan'][]='tidak_aktif';
    $enam=periksaAI(json_encode($panjang));
    cek(str_contains($enam['ringkasan'],'kurang aktif') && mb_strlen($enam['ringkasan'])<=360 && substr_count($enam['ringkasan'],'.')<=2,'Enam pengamatan tetap muat di kolom ringkasan');
    $sebagian=periksaAI('{"urgensi":"sedang","pengamatan":["lemas:kemarin","kode_asing"]}');
    cek(($sebagian['sebagian']??false) && $sebagian['ringkasan']==='Menurut pemilik, hewan tampak lemas sejak kemarin.','Kode asing tidak masuk ringkasan dan memicu peringatan');
    $panjang['pengamatan'][]='batuk';
    foreach ([$panjang,['pengamatan'=>['lemas','diagnosis bebas']]+$good,
              ['pengamatan'=>[['kode'=>'muntah','waktu'=>'pagi','obat'=>'x']]]+$good,
              ['pengamatan'=>[]]+$good,['pengamatan'=>['kode_asing']]+$good] as $invalid) {
        try {periksaAI(json_encode($invalid)); cek(false,'hasil harus ditolak');}
        catch(Masalah $e){cek($e->getCode()===502,'Respons tidak aman atau tidak dapat dipakai ditolak');}
    }
    echo "LULUS: $n pemeriksaan\n";
}finally{
    fclose($pipes[0]);proc_terminate($proc);proc_close($proc);
}
