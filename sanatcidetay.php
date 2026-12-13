<?php
// Oturumu başlatıyoruz
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hata gösterimini açalım (Canlı ortamda kapatabilirsin)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require "dbcon.php";

// Güvenlik: Giriş yapmamışsa at
if (!isset($_SESSION['user_id']) && !isset($_SESSION['aktif_kullanici_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}
$kullanici_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : $_SESSION['aktif_kullanici_id'];

// 1. KULLANICI BİLGİLERİNİ ÇEK (Navbar İçin)
$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $kullanici_id";
$kullanici_result = mysqli_query($conn, $kullanici_sql);
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

$aktif_kullanici_adi = $kullanici_bilgi ? htmlspecialchars($kullanici_bilgi['kullanici_adi']) : 'Kullanıcı';
$profil_foto = $kullanici_bilgi && !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 
$profil_foto_yolu = "uploads/profil/" . $profil_foto;


// 2. SANATÇI BİLGİLERİNİ ÇEK
$sanatci_id = isset($_GET['sanatci_id']) ? (int)$_GET['sanatci_id'] : 0;

if ($sanatci_id === 0) {
    die("<h2 style='text-align:center; color:#740101; margin-top: 50px;'>Geçersiz bağlantı! Lütfen geri dönün.</h2>");
}

$sql_sanatci = "SELECT sanatci_adi, biyografi, sanatci_yolu FROM sanatcilar WHERE sanatci_id = ?";
$stmt = $conn->prepare($sql_sanatci);

if (!$stmt) { die("Sorgu hatası: " . $conn->error); }

$stmt->bind_param("i", $sanatci_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $sanatci = $result->fetch_assoc();
    
    $sanatci_adi = htmlspecialchars($sanatci['sanatci_adi']);
    $biyografi = nl2br(htmlspecialchars($sanatci['biyografi'])); 
    
    // YENİ: Veritabanında sanatçı yolunu kontrol et ve düzelt
    $veritabanindaki_yol = htmlspecialchars($sanatci['sanatci_yolu']);
    if (empty($veritabanindaki_yol)) {
        $sanatci_yolu = "uploads/default_artist.png";
    } elseif (strpos($veritabanindaki_yol, 'uploads/') === false) {
        // Eğer veritabanında "uploads/" kelimesi yoksa (eski kayıtlar vs.) başına ekle
        $sanatci_yolu = "uploads/" . $veritabanindaki_yol;
    } else {
        $sanatci_yolu = $veritabanindaki_yol; // Zaten düzgün girilmişse (Örn: uploads/sanatci_xx.jpg)
    }

} else {
    die("<h2 style='text-align:center; color:#740101; margin-top: 50px;'>Sanatçı bulunamadı!</h2>");
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $sanatci_adi; ?> | Müzik Kulübü</title>
    <link rel="stylesheet" href="kullaniciortakstil.css">

    <style>
        /* --- MÜZİK KULÜBÜ KULLANICI PANELİ TEMASI --- */
        :root {
            --vintage-krem: #cec0a4;
            --is-karasi: #1c1a17;
            --caz-yesili: #025b02;
            --mat-kirmizi: #740101;
            --hardal-sarisi: #e5a93b;
            --koyu-siyah: #151311;
        }

        body { 
            background-color: var(--is-karasi); 
            color: var(--vintage-krem); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 0; 
        }
        .sag-menu { display: flex; align-items: center; gap: 20px; }
        .btn-geri { color: var(--vintage-krem); border: 1px solid rgba(206,192,164,0.4); padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 14px; transition: 0.3s; }
        .btn-geri:hover { background-color: rgba(206,192,164,0.1); border-color: var(--vintage-krem); }
       
        /* --- PROFİL ALANI --- */
        .sayfa-icerik { padding: 50px 40px; max-width: 1000px; margin: 0 auto; }

        .profil-karti {
            background: linear-gradient(135deg, rgba(206, 192, 164, 0.05) 0%, rgba(28, 26, 23, 1) 100%);
            border: 1px solid rgba(229, 169, 59, 0.2);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
            display: flex;
            gap: 40px;
            align-items: flex-start;
        }

        .sanatci-foto {
            width: 300px;
            height: 300px;
            object-fit: cover;
            border-radius: 50%; /* Sanatçılar genellikle yuvarlak fotoğrafla gösterilir */
            border: 4px solid var(--hardal-sarisi);
            box-shadow: 0 10px 25px rgba(0,0,0,0.8);
            flex-shrink: 0;
            background-color: var(--koyu-siyah); /* Resim yüklenene kadar arkaplan */
        }

        .bilgi-alani { flex-grow: 1; }

        .etiket { 
            display: inline-block; 
            color: var(--caz-yesili); 
            font-size: 13px; 
            font-weight: bold; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            margin-bottom: 10px; 
        }

        .sanatci-adi { 
            margin: 0 0 20px 0; 
            font-size: 50px; 
            color: var(--vintage-krem); 
            font-family: 'Georgia', serif;
            border-bottom: 1px solid rgba(206,192,164,0.1); 
            padding-bottom: 20px; 
            line-height: 1.1;
        }

        .biyografi-baslik { 
            font-size: 20px; 
            font-weight: bold; 
            color: var(--hardal-sarisi); 
            margin-bottom: 15px; 
        }

        .biyografi-metni { 
            line-height: 1.8; 
            color: rgba(206,192,164,0.8); 
            font-size: 16px; 
            text-align: justify; 
        }

        /* --- MOBİL UYUM --- */
        @media (max-width: 768px) {
            .profil-karti { flex-direction: column; align-items: center; text-align: center; padding: 30px 20px; }
            .sanatci-foto { width: 220px; height: 220px; }
            .sanatci-adi { font-size: 35px; }
            .biyografi-metni { text-align: center; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Müzik<span>Kulübü</span></a>
        
        <div class="sag-menu">
            <a href="javascript:history.back()" class="btn-geri">← Geri Dön</a>
            
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil" class="profil-foto">
            </a>
        </div>
    </nav>

    <div class="sayfa-icerik">
        <div class="profil-karti">
            
            <img src="<?php echo $sanatci_yolu; ?>" alt="<?php echo $sanatci_adi; ?>" class="sanatci-foto" onerror="this.src='uploads/default_artist.png'">

            <div class="bilgi-alani">
                <span class="etiket">Doğrulanmış Sanatçı</span>
                <h1 class="sanatci-adi"><?php echo $sanatci_adi; ?></h1>
                
                <div class="biyografi-baslik">Hakkında</div>
                <div class="biyografi-metni">
                    <?php 
                        if (!empty(trim($sanatci['biyografi']))) {
                            echo $biyografi; 
                        } else {
                            echo "<em>Bu sanatçı için henüz bir biyografi eklenmemiş.</em>";
                        }
                    ?>
                </div>
            </div>
            
        </div>
    </div>

</body>
</html>
<?php mysqli_close($conn); ?>