<?php
// Oturumu başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hata raporlamayı açıyoruz
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "dbcon.php";

if (!$conn) {
    die("Bağlantı hatası: " . mysqli_connect_error());
}

// Yetki Kontrolü
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';
$status = "";
$message = "";


// 1. ÇIKIŞ YAPMA

if (isset($_POST['cikis1'])) {
    $_SESSION = array();
    session_destroy(); 
    header("Location: index.php"); 
    exit();
}

// 2. KULLANICI SİLME İŞLEMİ (POST)

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['islem']) && $_POST['islem'] == 'kullanici_sil') {
    
    $sil_id = (int)$_POST['sil_id'];

    $delete_sql = "DELETE FROM kullanicilar WHERE kullanici_id = ?";
    $stmt_del = mysqli_prepare($conn, $delete_sql);

    if ($stmt_del) {
        mysqli_stmt_bind_param($stmt_del, "i", $sil_id);
        
        if (mysqli_stmt_execute($stmt_del)) {
            $status = "success";
            $message = "Kullanıcı sistemden başarıyla silindi.";
        } else {
            $status = "error";
            $message = "Silme hatası: Bu kullanıcıya bağlı veriler (playlist vb.) olabilir.";
        }
        mysqli_stmt_close($stmt_del);
    }
}

// 3. LİSTELEME VE ARAMA SORGUSU (Sadece kullanıcılar)

$arama_metni = isset($_GET['arama']) ? trim($_GET['arama']) : '';

if (!empty($arama_metni)) {
    // Arama yapıldıysa LIKE ile filtrele
    $sql = "SELECT kullanici_id, kullanici_adi, sifre, rol FROM kullanicilar WHERE rol = 'kullanici' AND kullanici_adi LIKE ? ORDER BY kullanici_id DESC";
    $stmt = $conn->prepare($sql);
    $like_arama = "%" . $arama_metni . "%";
    $stmt->bind_param("s", $like_arama);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Arama yoksa hepsini getir
    $sql = "SELECT kullanici_id, kullanici_adi, sifre, rol FROM kullanicilar WHERE rol = 'kullanici' ORDER BY kullanici_id DESC";
    $result = mysqli_query($conn, $sql);
}

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Yönetimi | Yönetici Paneli</title>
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
         /* --- İÇERİK ALANI VE ARAMA --- */
        .sayfa-icerik { padding: 40px 50px; max-width: 1200px; margin: 0 auto; }

        .ust-kontrol-alani {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px; background: var(--classic-card-bg); padding: 20px 30px;
            border-radius: 10px; border: 1px solid var(--classic-border); box-shadow: 0 4px 10px rgba(0,0,0,0.02);
            flex-wrap: wrap; gap: 20px;
        }

        .sayfa-baslik { font-size: 24px; color: var(--classic-text); font-weight: bold; margin: 0; font-family: 'Georgia, serif'; }

        .arama-formu { display: flex; gap: 10px; flex: 1; max-width: 400px; }
        .arama-input { 
            flex: 1; padding: 10px 15px; border: 1px solid var(--classic-border); 
            border-radius: 5px; font-size: 15px; outline: none; transition: 0.3s;
        }
        .arama-input:focus { border-color: var(--classic-accent); }
        .btn-ara { background-color: var(--classic-text); color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; transition: 0.3s;}
        .btn-ara:hover { background-color: var(--classic-accent); }

        /* --- TABLO TASARIMI --- */
        .tablo-kapsayici {
            background-color: var(--classic-card-bg); border-radius: 10px; overflow: hidden;
            border: 1px solid var(--classic-border); box-shadow: 0 5px 15px rgba(0,0,0,0.03);
        }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background-color: #F8F6F0; color: var(--classic-text); font-weight: bold; padding: 18px 20px; border-bottom: 2px solid var(--classic-border); text-transform: uppercase; font-size: 13px; letter-spacing: 1px;}
        td { padding: 15px 20px; border-bottom: 1px solid #f0f0f0; color: var(--classic-text); font-size: 15px; vertical-align: middle; }
        tr:hover { background-color: #fafafa; }
        tr:last-child td { border-bottom: none; }

        /* Sil Butonu */
        .btn-sil { background-color: transparent; color: var(--classic-kirmizi); border: 1px solid var(--classic-kirmizi); padding: 6px 15px; border-radius: 20px; cursor: pointer; font-size: 13px; font-weight: bold; transition: 0.3s;}
        .btn-sil:hover { background-color: var(--classic-kirmizi); color: white; }

        .sifre-maske { color: #aaa; letter-spacing: 2px; font-size: 18px; }
        .rol-etiketi { background: #e0f2f1; color: #2e7d32; padding: 4px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; text-transform: uppercase;}
    </style>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#E5A93B' }); }); </script>
    <?php elseif ($status === "error"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#C62828' }); }); </script>
    <?php endif; ?>

    <nav class="admin-navbar">
        <div class="nav-sol">
            <a href="adminmain.php" class="logo-isim">YÖNETİCİ<span>PANELİ</span></a>
            <span class="hosgeldin-metni">Hoş geldin, <strong><?php echo $admin_adi; ?></strong></span>
        </div>
        <div class="nav-sag">
            <a href="adminmain.php" class="btn-geri">← Geri Dön</a>
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="ust-kontrol-alani">
            <h1 class="sayfa-baslik">Sistemdeki Kullanıcılar</h1>
            
            <form action="" method="GET" class="arama-formu">
                <input type="text" name="arama" class="arama-input" placeholder="Kullanıcı adı ara..." value="<?php echo htmlspecialchars($arama_metni); ?>">
                <button type="submit" class="btn-ara">Ara</button>
                <?php if(!empty($arama_metni)): ?>
                    <a href="kullanicilar.php" class="btn-ara" style="background:#888; text-decoration:none; text-align:center;">Sıfırla</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="tablo-kapsayici">
            <table>
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Kullanıcı Adı</th>
                        <th>Şifre</th>
                        <th style="width: 150px;">Rol</th>
                        <th style="width: 120px;">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $k_id = htmlspecialchars($row['kullanici_id']);
                            $k_ad = htmlspecialchars($row['kullanici_adi']);
                            $k_rol = htmlspecialchars($row['rol']);
                            
                            echo "<tr>";
                            echo "<td><strong>#{$k_id}</strong></td>";
                            echo "<td><strong>{$k_ad}</strong></td>";
                            
                            // Şifreyi güvenlik gereği maskeledik
                            echo "<td><span class='sifre-maske'>••••••••</span></td>"; 
                            
                            echo "<td><span class='rol-etiketi'>{$k_rol}</span></td>";
                            
                            // SİL BUTONU (SweetAlert ile tetiklenen form)
                            echo "<td>
                                    <form id='silForm_{$k_id}' method='POST' action='' style='margin:0;'>
                                        <input type='hidden' name='islem' value='kullanici_sil'>
                                        <input type='hidden' name='sil_id' value='{$k_id}'>
                                        <button type='button' class='btn-sil' onclick='kullaniciSil({$k_id})'>🗑 Sil</button>
                                    </form>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; padding:30px; color:#888; font-style:italic;'>Aramanıza uygun kullanıcı bulunamadı veya sistemde hiç kayıtlı kullanıcı yok.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

    </div>

    <script>
        function kullaniciSil(id) {
            Swal.fire({
                title: 'Kullanıcıyı Sil?',
                text: "Bu kullanıcıyı silmek istediğinize emin misiniz? (Bu işlem geri alınamaz ve kullanıcının playlistleri silinebilir!)",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C62828',
                cancelButtonColor: '#666666',
                confirmButtonText: 'Evet, Sil!',
                cancelButtonText: 'İptal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('silForm_' + id).submit();
                }
            })
        }
    </script>

</body>
</html>

<?php
if(isset($result) && $result instanceof mysqli_result) {
    mysqli_free_result($result);
}
mysqli_close($conn);
?>