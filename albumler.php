<?php 
// --- OTURUM (SESSION) BAŞLATMA ---
// session_status() kontrolü: Eğer sayfa açıldığında daha önceden başlatılmış bir oturum yoksa yeni bir tane başlatır.
// Bu sayede "Session already started" hatası almamızı engelleriz.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// İşlem sonuçlarını (başarılı veya hata) ve SweetAlert'e gidecek mesajları tutacak boş değişkenleri tanımlıyoruz.
$status = "";
$message = "";

// 1. ÇIKIŞ YAPMA MANTIĞI
// Formdan 'cikis1' isimli buton aracılığıyla POST isteği geldiyse bu blok çalışır.
if (isset($_POST['cikis1'])) {
    // Tüm oturum değişkenlerini boş bir diziye eşitleyerek sıfırlarız.
    $_SESSION = array();
    // Oturumu sunucu tarafından tamamen yok ederiz.
    session_destroy(); 
    // Kullanıcıyı ziyaretçi/ana sayfasına yönlendiririz.
    header("Location: index.php"); 
    // Yönlendirme sonrasında kalan kodların çalışmasını durdururuz.
    exit();
}

// 2. YETKİ KONTROLÜ (GÜVENLİK)
// Eğer 'logged_in' oturum değişkeni yoksa VEYA giriş yapan kişinin rolü 'admin' değilse:
// (Bu sayede normal bir müşteri bu sayfanın linkini bilse bile giremez).
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    // Kullanıcıyı zorla ana sayfaya yönlendirir.
    header("Location: index.php");
    exit(); // Kodun devamını okumasını engeller.
}

// Navbar'da (Üst menüde) göstermek için oturumdaki adminin adını alıyoruz. 
// Eğer tanımlı değilse varsayılan olarak 'Yönetici' yazdırıyoruz. XSS saldırılarına karşı htmlspecialchars ile temizliyoruz.
$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';

// Veritabanı bağlantı ayarlarını barındıran 'dbcon.php' dosyasını projeye dahil ediyoruz.
require "dbcon.php";
// Eğer veritabanı bağlantısı kurulamazsa, 'die' fonksiyonu ile çalışmayı durdurup hata mesajı basıyoruz.
if (!$conn) {
    die("Bağlantı hatası: " . mysqli_connect_error());
}

// 3. ALBÜM SİLME İŞLEMİ (Eğer Form Gönderildiyse)
// Formun POST metoduyla gelip gelmediğini ve gizli 'islem' inputunun 'album_sil' olup olmadığını kontrol ediyoruz.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['islem']) && $_POST['islem'] == 'album_sil') {
    
    // Güvenlik için, silinecek albümün ID'sini alırken onu kesinlikle bir tam sayıya (int) çeviriyoruz. 
    $silinecek_id = (int)$_POST['album_id'];
    
    // Albümü veritabanından silmek için "Prepared Statement" (Hazırlanmış İfade) taslağı oluşturuyoruz. ID yerine '?' koyuyoruz.
    $sil_sql = "DELETE FROM albumler WHERE album_id = ?";// veri tabanında bir placeholder alanı oluşturduk
    
    // Taslağı veritabanı bağlantısı ile hazırlıyoruz.
    if ($stmt = mysqli_prepare($conn, $sil_sql)) {
        // '?' işaretinin yerine silinecek ID'yi, türünün Integer ('i') olduğunu belirterek bağlıyoruz.
        mysqli_stmt_bind_param($stmt, "i", $silinecek_id);
        
        // Sorguyu çalıştırıyoruz (execute).
        if (mysqli_stmt_execute($stmt)) {
            // Silme işlemi veritabanında başarılı olduysa:
            $status = "success";
            $message = "Albüm sistemden başarıyla silindi.";
        } else {
            // Silme işlemi başarısız olduysa:
            $status = "error";
            // Eğer albümün içinde şarkılar varsa (Foreign Key kısıtlaması nedeniyle) MySQL silmeye izin vermeyebilir.
            $message = "Albüm silinirken hata oluştu. (İçinde şarkı bulunan albümleri silemiyor olabilirsiniz).";
        }
        // Belleği temizlemek için statement'ı kapatıyoruz.
        mysqli_stmt_close($stmt);
    }
}
// PHP bloğu sonu.
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Albümler | Yönetici Paneli</title>
    <link rel="stylesheet" href="albumlerstil.css"> 
    <link rel="stylesheet" href="adminortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            // Sayfa yüklendiğinde Başarılı (Yeşil ikonlu) pop-up açılır
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#E5A93B' });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            // Sayfa yüklendiğinde Hatalı (Kırmızı ikonlu) pop-up açılır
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
            <a href="adminmain.php" class="btn-geri">← Geri Dön</a>
            
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="ust-baslik-alani">
            <h1 class="sayfa-baslik">Sistemdeki Albümler</h1>
            <a href="albumekle.php" class="btn-ekle">+ Yeni Albüm Ekle</a>
        </div>
        
        <?php 
        // Albüm id'si, adı, çıkış yılı, kapak resmi vb. bilgileri getiren SQL sorgusu. (Sondan başa doğru sıralar - DESC)
        $sql = "SELECT album_id, album_adi, cikis_yili, sanatci_id, kapak_fotografi FROM albumler ORDER BY album_id DESC";
        $result = mysqli_query($conn, $sql);

        // Eğer veritabanından dönen satır sayısı 0'dan büyükse (yani albüm varsa):
        if (mysqli_num_rows($result) > 0) {
            
            // CSS Grid veya Flexbox ile albümleri yan yana dizecek olan ana kapsayıcı div'i açıyoruz.
            echo "<div class='album-galerisi'>";

            // Gelen albümleri tek tek dizi formatında okumak için while döngüsü kullanıyoruz.
            while($row = mysqli_fetch_assoc($result)) {
                
                // Güvenlik Önlemi (XSS): Veritabanından gelen verileri (zararlı kod içermemesi için) htmlspecialchars ile temizliyoruz.
                $album_id = htmlspecialchars($row["album_id"]);
                $album_adi = htmlspecialchars($row["album_adi"]);
                $kapak_yolu = htmlspecialchars($row["kapak_fotografi"]);
                
                // Eğer veritabanında albüme ait bir kapak yolu belirtilmemişse:
                if($kapak_yolu==""){
                    // Sistemdeki varsayılan resmin yolunu kullan
                    $kapak_yolu = "uploads/default.png";
                }
                $cikis_yili = htmlspecialchars($row["cikis_yili"]);

                // Her bir albüm kartının dış kutusu (div)
                echo "<div class='album-kart'>";
                
                // --- SİLME BUTONU VE FORMU ---
                // Sil butonuna tıklandığında hangi albümün silineceğini bilmemiz için her karta gizli bir form ekliyoruz.
                echo "<form id='silForm_{$album_id}' method='POST' action='' style='margin:0;'>";
                // İşlem türünü belirten gizli input (yukarıdaki PHP if bloğunda bu kontrol ediliyor)
                echo "<input type='hidden' name='islem' value='album_sil'>";
                // Silinecek albümün ID'sini tutan gizli input
                echo "<input type='hidden' name='album_id' value='{$album_id}'>";
                // Silme butonu (Tıklandığında alttaki Javascript fonksiyonunu (albumSil) çalıştırır ve ID'yi yollar)
                echo "<button type='button' class='btn-album-sil' onclick='albumSil(event, {$album_id})' title='Albümü Sil'>🗑 Sil</button>";
                echo "</form>";

                // --- ALBÜM İNCELEME (ŞARKI EKLEME) LİNKİ ---
                // Kartın geri kalanı, tıklandığında o albümün detaylarına ('sarki_ekle.php?album_id=X') gidecek olan bir link (a) etiketidir.
                echo "<a href='sarki_ekle.php?album_id={$album_id}' class='album-link' title='İncele ve Şarkı Ekle'>";
                    // Albüm Kapağı Resmi
                    echo "<img src='{$kapak_yolu}' alt='{$album_adi} Kapak' class='album-kapak'>";
                    // İsim ve Yılı barındıran alt div
                    echo "<div class='album-icerik'>";
                        echo "<div class='album-isim'>{$album_adi}</div>";
                        echo "<div class='cikis-yili'>{$cikis_yili}</div>";
                    echo "</div>";
                echo "</a>";

                echo "</div>"; // .album-kart div'inin kapanışı
            } // While döngüsünün sonu
            
            echo "</div>"; // .album-galerisi ana kapsayıcı kapanışı
            
        } else {
            // Eğer albüm sayısı 0 ise, ekranda çirkin bir boşluk durmaması için kullanıcıya mesaj gösterilir.
            echo "<div class='bos-mesaj'>Sistemde henüz hiç albüm kaydı bulunmuyor. Yukarıdaki butonu kullanarak ilk albümü ekleyebilirsiniz.</div>";
        }

        // Güvenlik ve performans için tüm işlemler bitince veritabanı bağlantısını kapatıyoruz.
        mysqli_close($conn);
        ?>
    </div> <script>
        // Silme butonuna basıldığında tetiklenen fonksiyon.
        // Parametreler: event (tıklama olayı), albumId (silinecek albümün ID'si)
        function albumSil(event, albumId) {
            
            // preventDefault(): Butonun bağlı olduğu `<a href>` gibi yönlendirmeleri durdurur, sayfanın aniden gitmesini engeller.
            event.preventDefault(); 
            // stopPropagation(): Tıklamanın ebeveyn div'lere (örneğin kartın tamamına) sıçramasını/bulaşmasını önler.
            event.stopPropagation();
            
            // SweetAlert2 (Swal.fire) kütüphanesini kullanarak kullanıcıya çok şık bir onay pop-up'ı (uyarısı) gösteriyoruz.
            Swal.fire({
                title: 'Albüm Silinsin mi?', // Pop-up Başlığı
                text: "Bu albümü veritabanından tamamen silmek istediğinize emin misiniz?", // Açıklama metni
                icon: 'warning', // Sarı uyarı üçgeni simgesi gösterir
                showCancelButton: true, // İptal butonunu görünür yapar
                confirmButtonColor: '#C62828', // Onay butonunu ('Evet, Sil!') kırmızı yapar (Tehlikeli işlem olduğu için)
                cancelButtonColor: '#666666', // İptal butonunu gri yapar
                confirmButtonText: 'Evet, Sil!',
                cancelButtonText: 'İptal'
            }).then((result) => {
                // Kullanıcı seçim yaptıktan sonra '.then' bloğu çalışır.
                if (result.isConfirmed) {
                    // isConfirmed: Kullanıcı 'Evet, Sil!' butonuna basmışsa true döner.
                    // Bu durumda, sayfanın içindeki gizli HTML formunu (id'sini kullanarak) Javascript ile zorla göndeririz (submit).
                    // Bu form sunucuya gidip en üstteki PHP kodunu çalıştıracak ve albümü silecektir.
                    document.getElementById('silForm_' + albumId).submit();
                }
            })
        }
    </script>

</body>
</html>