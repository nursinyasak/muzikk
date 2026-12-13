<?php 
// Oturumu başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require "dbcon.php";

// Geliştirme aşamasında hataları görmek için
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 1. ÇIKIŞ YAPMA MANTIĞI

if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy(); 
    header("Location: index.php"); 
    exit();
}

// 2. YETKİ KONTROLÜ (GÜVENLİK)

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: kullanicigiris.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetici Paneli</title>
    <link rel="stylesheet" href="adminmainstil.css">
    <link rel="stylesheet" href="adminortakstil.css">
</head>
<body>

    <nav class="admin-navbar">
        <div class="nav-sol">
            <a href="adminmain.php" class="logo-isim">YÖNETİCİ<span>PANELİ</span></a>
            <span class="hosgeldin-metni">Hoş geldin, <strong><?php echo $admin_adi; ?></strong></span>
        </div>
        
        <div class="nav-sag">
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        
        <h1 class="sayfa-baslik">Sistem Yönetim Merkezi</h1>

        <div class="kart-izgarasi">
            
            <a href="albumler.php" class="yonetim-karti">
                <div class="kart-resim album-resmi"></div> <div class="kart-icerik">
                    <h3 class="kart-baslik">Albüm Yönetimi</h3>
                    <p class="kart-aciklama">Sistemdeki tüm müzik albümlerini görüntüle, yeni albüm ekle, düzenle veya kaldır.</p>
                </div>
            </a>

            <a href="sanatcilar.php" class="yonetim-karti">
                <div class="kart-resim sanatci-resmi"></div> <div class="kart-icerik">
                    <h3 class="kart-baslik">Sanatçı Yönetimi</h3>
                    <p class="kart-aciklama">Sanatçı profillerini yönet, yeni sanatçılar kaydet ve biyografilerini güncelle.</p>
                </div>
            </a>

            <a href="kullanicilar.php" class="yonetim-karti">
                <div class="kart-resim kullanici-resmi"></div> <div class="kart-icerik">
                    <h3 class="kart-baslik">Kullanıcı Yönetimi</h3>
                    <p class="kart-aciklama">Kayıtlı kullanıcıları listele, yetkilendirmeleri ayarla ve şüpheli hesapları kontrol et.</p>
                </div>
            </a>

        </div>

    </div>

</body>
</html>