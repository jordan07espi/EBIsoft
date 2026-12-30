<?php
if(!defined('EBISOFT_APP')){http_response_code(404);exit;}

function ebiConnection():PDO {
    $host = 'localhost';
    $dbname = 'ejecuttr_sistema_ebisoft';
    $username = 'ejecuttr_superejecuttrans';
    $password = 'tics.ejecuttrans07xd*';
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    return new PDO($dsn,$username,$password,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
}
function ebiSetting(string $key):string {
    static $settings=[
        'SETUP_CODE'=>'249a24230f54d16ee1bc',
        'VAPID_PUBLIC'=>'BKduvMR4Ch9zLG4lZYfSIQRIoU-g6o5klXVYbbcZTP9IYf_EMTAm8dMbCLnzvlfa3bYqZeEuQ-JCN047qZc-eEE',
        'VAPID_PRIVATE'=>'r2dAjBREOJcBV6xxVx1a2SiO4v_-P43jsjYFeepTp5Y',
        'VAPID_SUBJECT'=>''
    ];
    if($key==='VAPID_SUBJECT' && !$settings[$key]){
        return (string)ebiConnection()->query('SELECT origin FROM ebi_install WHERE id=1')->fetchColumn();
    }
    return $settings[$key]??'';
}
