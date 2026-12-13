<?php
// Oturumu başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hata raporlamayı açıyoruz
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require "dbcon.php";

// Yetki Kontrolü
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: kullanicigiris.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';
$status = "";
$message = "";

// 1. ÇIKIŞ YAPMA

if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy(); 
    header("Location: admingiris.php"); 
    exit();
}

// 2. FORM GÖNDERİLDİĞİNDE ÇALIŞACAK BLOK
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sanatci_adi'])) {
    
    // Formdan gelen verileri al ve temizle
    $sanatci_adi = trim($_POST['sanatci_adi']);
    $biyografi   = trim($_POST['biyografi']);
    
    // DİKKAT: Veritabanındaki gibi varsayılan değer
    $sanatci_yolu = "default_artist.png"; 

    if (!empty($sanatci_adi) && !empty($biyografi)) {
        
        // --- FOTOĞRAF YÜKLEME İŞLEMİ ---
        if (isset($_FILES['sanatci_fotograf']) && $_FILES['sanatci_fotograf']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = "uploads/";
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

            $dosya_adi = basename($_FILES["sanatci_fotograf"]["name"]);
            $dosya_uzantisi = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
            $yeni_dosya_adi = uniqid("sanatci_") . "." . $dosya_uzantisi;
            $hedef_dosya = $upload_dir . $yeni_dosya_adi;

            $izin_verilenler = array("jpg", "jpeg", "png", "gif", "webp");

            if (in_array($dosya_uzantisi, $izin_verilenler)) {
                if (move_uploaded_file($_FILES["sanatci_fotograf"]["tmp_name"], $hedef_dosya)) {
                    // DİKKAT: Veritabanına klasör yoluyla birlikte kaydediyoruz (uploads/sanatci_xxx.jpg)
                    $sanatci_yolu = $hedef_dosya; 
                } else {
                    $status = "error";
                    $message = "Fotoğraf sunucuya yüklenirken bir hata oluştu.";
                }
            } else {
                $status = "error";
                $message = "Sadece JPG, JPEG, PNG, GIF ve WEBP formatında görsel yükleyebilirsiniz.";
            }
        }

        // Hata yoksa veritabanına kaydet
        if ($status !== "error") {
            // DİKKAT: Sütun adını veritabanındaki gibi 'sanatci_yolu' olarak değiştirdik
            $sql = "INSERT INTO sanatcilar (sanatci_adi, biyografi, sanatci_yolu) VALUES (?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sss", $sanatci_adi, $biyografi, $sanatci_yolu);

                if (mysqli_stmt_execute($stmt)) {
                    $status = "success";
                    $message = "Sanatçı sisteme başarıyla eklendi!";
                } else {
                    $status = "error";
                    $message = "Kayıt Hatası: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            } else {
                $status = "error";
                $message = "Sorgu hatası (Veritabanı sütun adlarını kontrol edin).";
            }
        }

    } else {
        $status = "error";
        $message = "Lütfen Sanatçı Adı ve Biyografi alanlarını boş bırakmayın.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Sanatçı Ekle | Yönetici Paneli</title>
    <link rel="stylesheet" href="adminortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* --- KLASİK VE AÇIK RENK PALETİ --- */
        :root {
            --classic-bg: #F0EDE5; 
            --classic-card-bg: #FFFFFF; 
            --classic-accent: #E5A93B; 
            --classic-text: #2A2A2A; 
            --classic-text-light: #666666; 
            --classic-border: #D1D1D1; 
            --classic-kirmizi: #C62828; 
            --classic-header-bg: #FCF9F3; 
        }

        body {
            background-color: var(--classic-bg); color: var(--classic-text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0;
        }
        .nav-sol { display: flex; align-items: center; gap: 20px; }
        .nav-sag { display: flex; align-items: center; gap: 15px; }

        /* --- FORM KARTI --- */
        .sayfa-icerik { padding: 50px 20px; max-width: 600px; margin: 0 auto; }
        
        .form-karti {
            background-color: var(--classic-card-bg); padding: 40px; border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid var(--classic-border);
            border-top: 4px solid var(--classic-accent);
        }

        .sayfa-baslik { font-size: 28px; color: var(--classic-text); margin-top: 0; margin-bottom: 30px; text-align: center; font-family: 'Georgia, serif'; }

        .form-grup { margin-bottom: 25px; }
        .form-grup label { display: block; font-weight: bold; margin-bottom: 8px; color: var(--classic-text); font-size: 15px; }
        
        .form-grup input[type="text"], 
        .form-grup textarea {
            width: 100%; padding: 12px; border: 1px solid var(--classic-border); border-radius: 6px;
            box-sizing: border-box; font-family: inherit; font-size: 15px; transition: border-color 0.3s;
            outline: none; resize: vertical;
        }
        .form-grup input[type="text"]:focus, 
        .form-grup textarea:focus {
            border-color: var(--classic-accent); box-shadow: 0 0 5px rgba(229, 169, 59, 0.3);
        }

        .form-grup input[type="file"] {
            width: 100%; padding: 10px 0; font-size: 15px; color: var(--classic-text); cursor: pointer;
        }

        .btn-kaydet {
            background-color: var(--classic-accent); color: #fff; border: none; width: 100%;
            padding: 15px; font-size: 16px; font-weight: bold; border-radius: 6px;
            cursor: pointer; transition: 0.3s; text-transform: uppercase; letter-spacing: 1px; margin-top: 10px;
        }
        .btn-kaydet:hover { background-color: #d19a35; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(229, 169, 59, 0.4); }

    </style>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success', title: 'Harika!', text: '<?php echo $message; ?>',
                    confirmButtonColor: '#E5A93B', confirmButtonText: 'Sanatçılara Dön'
                }).then((result) => {
                    if (result.isConfirmed) { window.location.href = 'sanatcilar.php'; }
                });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#C62828' });
            });
        </script>
    <?php endif; ?>

    <nav class="admin-navbar">
        <div class="nav-sol">
            <a href="adminmain.php" class="logo-isim">YÖNETİCİ<span>PANELİ</span></a>
            <span class="hosgeldin-metni">Hoş geldin, <strong><?php echo $admin_adi; ?></strong></span>
        </div>
        <div class="nav-sag">
            <a href="sanatcilar.php" class="btn-geri">← Geri Dön</a>
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        <div class="form-karti">
            <h1 class="sayfa-baslik">Yola Yeni Bir Sanatçı Ekle</h1>

            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="form-grup">
                    <label for="sanatci_adi">Sanatçı Adı</label>
                    <input type="text" name="sanatci_adi" id="sanatci_adi" placeholder="Örn: Miles Davis" required>
                </div>
                
                <div class="form-grup">
                    <label for="biyografi">Biyografi</label>
                    <textarea name="biyografi" id="biyografi" rows="6" placeholder="Sanatçı hakkında detaylı bilgiler..." required></textarea>
                </div>

                <div class="form-grup">
                    <label for="sanatci_fotograf">Sanatçı Fotoğrafı (Opsiyonel)</label>
                    <input type="file" name="sanatci_fotograf" id="sanatci_fotograf" accept=".jpg, .jpeg, .png, .webp, .gif">
                </div>
                
                <button type="submit" class="btn-kaydet">Sanatçıyı Sisteme Kaydet</button>
                
            </form>
        </div>
    </div>

</body>
</html>