<?php
/**
 * VERİTABANI BAĞLANTI AYARLARI
 */
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "eczane_db";

try {
    // PDO (PHP Data Objects) kullanarak güvenli bağlantı kuruyoruz
    $pdo = new PDO("mysql:host=$host;port=3306;dbname=$dbname;charset=utf8", $user, $pass);
    
    // Hata modunu aktifleştir (Kodda hata olursa yakalamak için)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verileri dizi (Array) olarak getirmesi için ayar
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // Bağlantı başarısız olursa JSON hata mesajı döner
    die(json_encode(["status" => "error", "message" => "Veritabanı bağlantı hatası: " . $e->getMessage()]));
}
?>
