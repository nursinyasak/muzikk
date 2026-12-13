<?php
// Oturumu başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "dbcon.php";

// Yetki Kontrolü
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: kullanicigiris.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';
$status = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $album_adi = trim($_POST['album_adi']);
    $cikis_yili = trim($_POST['cikis_yili']);
    $sanatci_id = isset($_POST['sanatci_id']) ? (int)$_POST['sanatci_id'] : 0;

    if (!empty($album_adi) && !empty($cikis_yili) && $sanatci_id > 0) {
        
        $kapak_adi = "default.png"; // Eğer fotoğraf yüklenmezse varsayılan kapak atanır

        if (isset($_FILES['kapak_fotografi']) && $_FILES['kapak_fotografi']['error'] == 0) {
            
            $dosya_adi = $_FILES['kapak_fotografi']['name'];
            $dosya_gecici_yol = $_FILES['kapak_fotografi']['tmp_name'];
            
            // Benzersiz isim 
            $kapak_adi = time() . "_" . basename($dosya_adi);
            $hedef_yol = "uploads/" . $kapak_adi;

            // Klasör yoksa oluştur 
            if (!is_dir("uploads/")) {
                mkdir("uploads/", 0777, true);
            }

            // Dosyayı taşı
            if (!move_uploaded_file($dosya_gecici_yol, $hedef_yol)) {
                $status = "error";
                $message = "Fotoğraf yüklenemedi. Lütfen klasör izinlerini kontrol edin.";
            }
        }

        // Hata yoksa veritabanına kaydet
        if ($status !== "error") {
            $sql = "INSERT INTO albumler (album_adi, cikis_yili, sanatci_id, kapak_fotografi) VALUES (?, ?, ?, ?)";
            
            if ($stmt = mysqli_prepare($conn, $sql)) {
                mysqli_stmt_bind_param($stmt, "ssis", $album_adi, $cikis_yili, $sanatci_id, $hedef_yol);
                
                if (mysqli_stmt_execute($stmt)) {
                    $status = "success";
                    $message = "Albüm sisteme başarıyla eklendi!";
                } else {
                    $status = "error";
                    $message = "Veritabanı hatası: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            }
        }
    } else {
        $status = "error";
        $message = "Lütfen Albüm Adı, Çıkış Yılı ve Sanatçı alanlarını eksiksiz doldurun.";
    }
}

// Select kutusu için Sanatçıları veritabanından çek
$sanatci_sql = "SELECT sanatci_id, sanatci_adi FROM sanatcilar ORDER BY sanatci_adi ASC";
$sanatci_result = mysqli_query($conn, $sanatci_sql);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Albüm Ekle | Yönetici Paneli</title>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="albumeklestil.css">
    <link rel="stylesheet" href="adminortakstil.css">
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success', title: 'Harika!', text: '<?php echo $message; ?>',
                    confirmButtonColor: '#E5A93B', confirmButtonText: 'Albümlere Dön'
                }).then((result) => {
                    if (result.isConfirmed) { window.location.href = 'albumler.php'; }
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
            <a href="albumler.php" class="btn-geri">← Geri Dön</a>
            
        </div>
    </nav>

    <div class="sayfa-icerik">
        <div class="form-karti">
            <h1 class="sayfa-baslik">Yeni Albüm Ekle</h1>

            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="form-grup">
                    <label for="album_adi">Albüm Adı</label>
                    <input type="text" id="album_adi" name="album_adi" placeholder="Örn: Kind of Blue" required>
                </div>

                <div class="form-grup">
                    <label for="cikis_yili">Çıkış Yılı</label>
                    <input type="number" id="cikis_yili" name="cikis_yili" placeholder="Örn: 1959" min="1800" max="2099" required>
                </div>

                <div class="form-grup">
                    <label for="sanatci_id">Sanatçı Seçin</label>
                    <select name="sanatci_id" id="sanatci_id" class="sanatci-secim" required>
                        <option value="">-- Sanatçı Ara veya Seç --</option>
                        <?php while($snt = mysqli_fetch_assoc($sanatci_result)): ?>
                            <option value="<?php echo $snt['sanatci_id']; ?>">
                                <?php echo htmlspecialchars($snt['sanatci_adi']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="kapak_fotografi">Kapak Fotoğrafı (Opsiyonel)</label>
                    <input type="file" id="kapak_fotografi" name="kapak_fotografi" accept=".jpg, .jpeg, .png, .webp, .gif">
                </div>

                <button type="submit" class="btn-kaydet">Albümü Sisteme Kaydet</button>

            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#sanatci_id').select2({
                placeholder: "-- Sanatçı Ara veya Seç --",
                width: '100%',
                language: {
                    noResults: function() {
                        return "Sanatçı bulunamadı. Lütfen önce sanatçı ekleyin.";
                    }
                }
            });
        });
    </script>

</body>
</html>