<?php
/**
 * ECZANE YÖNETİM SİSTEMİ - ARKA PLAN (API)
 * Bu dosya Frontend (JavaScript) ile Veritabanı (MySQL) arasındaki köprüdür.
 */
session_start();
require_once 'db.php'; // Veritabanı bağlantısı

$action = $_GET['action'] ?? '';
header('Content-Type: application/json');

/**
 * 1. OTURUM KONTROLÜ
 * Kullanıcı sisteme giriş yapmış mı kontrol eder.
 */
if ($action == 'check_session') {
    if (isset($_SESSION['user_id'])) {
        echo json_encode([
            "status" => "logged_in", 
            "user" => [
                "id" => $_SESSION['user_id'], 
                "isim" => $_SESSION['user_isim'], 
                "rol" => $_SESSION['user_rol']
            ]
        ]);
    } else {
        echo json_encode(["status" => "not_logged_in"]);
    }
    exit;
}

/**
 * 2. GİRİŞ YAPMA (Login)
 * Kullanıcı adı ve şifreyi doğrular, session başlatır.
 */
if ($action == 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $isim = $data['isim'] ?? '';
    $sifre = $data['sifre'] ?? '';
    
    // Güvenlik için SQL Injection önlemi (prepared statements)
    $stmt = $pdo->prepare("SELECT * FROM kullanicilar WHERE isim = ?");
    $stmt->execute([$isim]);
    $user = $stmt->fetch();
    
    if ($user && ($sifre === $user['sifre'] || password_verify($sifre, $user['sifre']))) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_isim'] = $user['isim'];
        $_SESSION['user_rol'] = $user['rol'];
        
        // HATA DÜZELTİLDİ: index.php'nin beklediği user nesnesi ve rol eklendi
        echo json_encode([
            "status" => "success",
            "user" => [
                "id" => $user['id'],
                "isim" => $user['isim'],
                "rol" => $user['rol']
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Kullanıcı adı veya şifre hatalı!"]);
    }
    exit;
}

/**
 * 3. ÇIKIŞ YAPMA (Logout)
 */
if ($action == 'logout') {
    session_destroy();
    echo json_encode(["status" => "success"]);
    exit;
}

/**
 * 4. TÜM İLAÇLARI VE ÖZET METRİKLERİ GETİR
 */
if ($action == 'get_ilaclar') {
    // Tüm ilaçları getir (SKT'ye kalan gün sayısını MySQL ile hesaplıyoruz)
    $stmt = $pdo->query("SELECT *, DATEDIFF(skt, CURDATE()) as kalan_gun FROM ilaclar ORDER BY id DESC");
    $ilaclar = $stmt->fetchAll();
    
    echo json_encode($ilaclar);
    exit;
}

/**
 * 5. YENİ İLAÇ EKLE (Sadece Depo/Admin yetkisi)
 */
if ($action == 'add_ilac') {
    if (($_SESSION['user_rol'] ?? '') !== 'Admin') {
        echo json_encode(["status" => "error", "message" => "Yetkisiz işlem!"]);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $barkod = $data['barkod'] ?? '';
    $isim = $data['isim'] ?? '';
    $stok = intval($data['stok'] ?? 0);
    $fiyat = floatval($data['fiyat'] ?? 0);
    $skt = $data['skt'] ?? '';
    
    if(empty($barkod) || empty($isim) || empty($skt)) {
        echo json_encode(["status" => "error", "message" => "Lütfen zorunlu alanları doldurun!"]);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO ilaclar (barkod, isim, stok, fiyat, skt) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$barkod, $isim, $stok, $fiyat, $skt]);
    
    echo json_encode(["status" => "success"]);
    exit;
}

/**
 * 6. İLAÇ SİL (Sadece Depo/Admin yetkisi)
 */
if ($action == 'delete_ilac') {
    if (($_SESSION['user_rol'] ?? '') !== 'Admin') {
        echo json_encode(["status" => "error", "message" => "Yetkisiz işlem!"]);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    $stmt = $pdo->prepare("DELETE FROM ilaclar WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(["status" => "success"]);
    exit;
}

/**
 * 7. SATIŞ YAPMA (Stok Düşürme ve Fiyat Hesaplama)
 */
if ($action == 'satis_yap') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $ilac_id = $data['ilac_id'];
    $miktar = intval($data['miktar']);
    $musteri_tipi = $data['musteri_tipi'] ?? 'Normal'; // Normal veya Insured (Sigortalı)
    
    // İlacı sorgula
    $stmt = $pdo->prepare("SELECT * FROM ilaclar WHERE id = ?");
    $stmt->execute([$ilac_id]);
    $ilac = $stmt->fetch();
    
    if (!$ilac) {
        echo json_encode(["status" => "error", "message" => "İlaç bulunamadı!"]);
        exit;
    }
    
    if ($ilac['stok'] < $miktar) {
        echo json_encode(["status" => "error", "message" => "Yetersiz stok! Mevcut: " . $ilac['stok']]);
        exit;
    }
    
    // Fiyat Hesaplama (Sigortalı ise %80 indirim yapılır)
    $birim_fiyat = $ilac['fiyat'];
    if ($musteri_tipi === 'Insured') {
        $birim_fiyat = $birim_fiyat * 0.20; // %80 İndirim
    }
    $toplam_fiyat = $birim_fiyat * $miktar;
    
    // Stoku Güncelle
    $yeni_stok = $ilac['stok'] - $miktar;
    $pdo->prepare("UPDATE ilaclar SET stok = ? WHERE id = ?")->execute([$yeni_stok, $ilac_id]);
    
    // İşlemi Log Tablosuna Kaydet
    $stmt = $pdo->prepare("INSERT INTO islemler (ilac_id, kullanici_id, islem_tipi, miktar, musteri_tipi, toplam_fiyat) VALUES (?, ?, 'ÇIKIŞ', ?, ?, ?)");
    $stmt->execute([$ilac_id, $_SESSION['user_id'], $musteri_tipi, $miktar, $toplam_fiyat]);
    
    echo json_encode(["status" => "success", "toplam_fiyat" => $toplam_fiyat]);
    exit;
}

/**
 * 8. TEDARİK TALEBİ OLUŞTUR (Eczacı Depodan İlaç İster)
 */
if ($action == 'create_order') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $ilac_id = $data['ilac_id'];
    $miktar = intval($data['miktar']);
    
    $stmt = $pdo->prepare("INSERT INTO islemler (ilac_id, kullanici_id, islem_tipi, miktar, durum) VALUES (?, ?, 'GİRİŞ', ?, 'Onay Bekliyor')");
    $stmt->execute([$ilac_id, $_SESSION['user_id'], $miktar]);
    
    echo json_encode(["status" => "success"]);
    exit;
}

/**
 * 9. TÜM TALEPLERİ LİSTELE (Depo ve Eczacı için Ortak)
 */
if ($action == 'get_orders') {
    // SQL birleştirme (JOIN) ile ilaç adını ve kullanıcı adını da alıyoruz
    $sql = "SELECT i.*, il.isim as ilac_isim, k.isim as kullanici_isim 
            FROM islemler i
            JOIN ilaclar il ON i.ilac_id = il.id
            JOIN kullanicilar k ON i.kullanici_id = k.id
            WHERE i.islem_tipi = 'GİRİŞ'
            ORDER BY i.id DESC";
            
    $orders = $pdo->query($sql)->fetchAll();
    echo json_encode($orders);
    exit;
}

/**
 * 10. SİPARİŞİ ONAYLA (Depo Siparişi Onaylar, Stok Artar)
 */
if ($action == 'approve_order') {
    $data = json_decode(file_get_contents('php://input'), true);
    $islem_id = $data['islem_id'];
    
    if (($_SESSION['user_rol'] ?? '') !== 'Admin') {
        echo json_encode(["status" => "error", "message" => "Yetkisiz işlem!"]);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM islemler WHERE id = ?");
    $stmt->execute([$islem_id]);
    $order = $stmt->fetch();
    
    if($order && $order['durum'] === 'Onay Bekliyor') {
        $pdo->prepare("UPDATE ilaclar SET stok = stok + ? WHERE id = ?")->execute([$order['miktar'], $order['ilac_id']]);
        $pdo->prepare("UPDATE islemler SET durum = 'Onaylandı' WHERE id = ?")->execute([$islem_id]);
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Sipariş bulunamadı veya zaten işleme alınmış."]);
    }
    exit;
}

/**
 * 11. SİPARİŞİ REDDET (Depo Siparişi İptal Eder)
 */
if ($action == 'reject_order') {
    $data = json_decode(file_get_contents('php://input'), true);
    $islem_id = $data['islem_id'];

    if (($_SESSION['user_rol'] ?? '') !== 'Admin') {
        echo json_encode(["status" => "error", "message" => "Yetkisiz işlem!"]);
        exit;
    }

    $pdo->prepare("UPDATE islemler SET durum = 'Reddedildi' WHERE id = ?")->execute([$islem_id]);
    echo json_encode(["status" => "success"]);
    exit;
}

/**
 * 12. SİPARİŞİ SİL (Eczacı Yanlış Girdiği Talebi Siler)
 */
if ($action == 'delete_order') {
    $data = json_decode(file_get_contents('php://input'), true);
    $islem_id = $data['islem_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM islemler WHERE id = ?");
    $stmt->execute([$islem_id]);
    $order = $stmt->fetch();
    
    if($order && $order['durum'] === 'Onay Bekliyor') {
        $pdo->prepare("DELETE FROM islemler WHERE id = ?")->execute([$islem_id]);
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Sadece onay bekleyen siparişleri silebilirsiniz."]);
    }
    exit;
}
?>