<?php
// --- OTURUM BAŞLATMA ---
// session_status() === PHP_SESSION_NONE : Eğer mevcut sayfada daha önceden başlatılmış bir oturum yoksa,
// session_start() komutu ile yeni bir oturum başlatır. Bu sayede session çakışması hatalarının (Notice) önüne geçilir.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- HATA GÖSTERİM AYARLARI ---
// Geliştirme aşamasında hataları görmek için bu ayarları açıyoruz.
ini_set('display_errors', 1); // Ekranda hataları göster
ini_set('display_startup_errors', 1); // Başlangıç hatalarını göster
error_reporting(E_ALL); // Tüm hataları (uyarılar, ölümcül hatalar vb.) raporla

// Veritabanına bağlanmamızı sağlayan dosyayı (dbcon.php) kodumuza dahil ediyoruz.
require 'dbcon.php';

// --- GÜVENLİK VE OTURUM KONTROLÜ ---
// Eğer kullanıcı giriş yapmamışsa (ne standart 'user_id' ne de admin için kullanılan 'aktif_kullanici_id' oturumda yoksa)
// Kullanıcıyı zorla giriş sayfasına ('kullanicigiris.php') yönlendir.
if (!isset($_SESSION['user_id']) && !isset($_SESSION['aktif_kullanici_id'])) {
    header("Location: kullanicigiris.php");
    exit(); // Yönlendirme sonrası kalan kodların çalışmasını durdurur.
}

// Güvenli Oturum Değişkeni: Kullanıcı normal giriş mi yaptı yoksa admin olarak mı giriş yaptı kontrol eder.
// Hangi ID doluysa onu `$kullanici_id` değişkenine atar (Ternary Operator kullanımı).
$kullanici_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : $_SESSION['aktif_kullanici_id'];


// --- KULLANICI BİLGİLERİNİ ÇEKME (Navbar/Üst Menü İçin) ---
// Aktif kullanıcının adı ve profil fotoğrafını çekmek için SQL sorgusu hazırlıyoruz.
$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $kullanici_id";

// Sorguyu çalıştırıyoruz.
$kullanici_result = mysqli_query($conn, $kullanici_sql);

// Gelen sonucu (tek satır) ilişkisel dizi (associative array) formatında alıyoruz.
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

// Kullanıcı Adı: Eğer bilgi geldiyse XSS saldırısına karşı temizle (htmlspecialchars), gelmediyse varsayılan olarak 'Kullanıcı' yazdır.
$aktif_kullanici_adi = $kullanici_bilgi ? htmlspecialchars($kullanici_bilgi['kullanici_adi']) : 'Kullanıcı';

// Profil Fotoğrafı: Bilgi geldiyse ve boş değilse o fotoğrafı al, yoksa varsayılan 'default_avatar.png' kullan.
$profil_foto = $kullanici_bilgi && !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 

// Klasör yoluyla fotoğraf adını birleştirip tam adresi oluşturuyoruz.
$profil_foto_yolu = "uploads/profil/" . $profil_foto;


// İşlem sonucunu ve mesajını SweetAlert'te (HTML kısmında) göstermek için boş değişkenler tanımlıyoruz.
$status = "";
$message = "";

// --- POST İŞLEMİ (FORM GÖNDERİLDİĞİNDE ÇALIŞACAK KISIM) ---
// Sadece kullanıcı "Listeyi Oluştur" butonuna basıp formu gönderdiyse bu blok çalışır.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // HTML Formundan gelen verileri alıyoruz.
    // trim() : Kullanıcı form alanının başına veya sonuna yanlışlıkla boşluk koyduysa (örn: " Pop Müzik ") bu boşlukları siler.
    $playlist_adi = trim($_POST['playlist_adi']);
    $gizlilik_durumu = trim($_POST['gizlilik_durumu']); 
    
    // Kullanıcı fotoğraf yüklemezse diye başlangıçta varsayılan bir isim atıyoruz.
    $kapak_fotografi = "default.png"; 

    // --- DOSYA (KAPAK FOTOĞRAFI) YÜKLEME İŞLEMİ ---
    // Eğer HTML formunda bir dosya seçildiyse ('kapak_fotografi') VE dosyada hiçbir hata yoksa (UPLOAD_ERR_OK) bu bloğa gir.
    if (isset($_FILES['kapak_fotografi']) && $_FILES['kapak_fotografi']['error'] === UPLOAD_ERR_OK) {
        
        // Fotoğrafların yükleneceği sunucu klasörü.
        $hedef_klasor = "uploads/";
        
        // is_dir() : Eğer sunucuda 'uploads/' adında bir klasör YOKSA
        if (!is_dir($hedef_klasor)) {
            // mkdir() : O klasörü oluştur. 0777 izinleri (okuma/yazma) verir.
            mkdir($hedef_klasor, 0777, true);
        }
     
        // Kullanıcının yüklediği orijinal dosyanın adını al (örn: "benim_resmim.jpg")
        $dosya_adi = $_FILES['kapak_fotografi']['name'];
        
        // Sunucunun yükleme sırasında dosyayı tuttuğu geçici (temp) adresi al.
        $gecici_yol = $_FILES['kapak_fotografi']['tmp_name'];
        
        // Dosyanın uzantısını bul (örn: "jpg"). strtolower ile "JPG" veya "JpG" gibi yazımları tamamen küçük harfe (jpg) çevir.
        $uzanti = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
        
        // Sistemimizin kabul edeceği (güvenli) dosya uzantılarının bir listesini oluşturuyoruz.
        $izin_verilen_uzantilar = array("jpg", "jpeg", "png", "gif", "webp");

        // Eğer yüklenen dosyanın uzantısı, bizim izin verdiğimiz listede varsa (in_array):
        if (in_array($uzanti, $izin_verilen_uzantilar)) {
            
            // uniqid() : Sunucuya aynı isimde ("kapak.jpg") birden fazla dosya yüklendiğinde eski dosyanın ezilmesini engellemek için,
            // "cover_64a1b2..." gibi rastgele ve eşsiz bir yeni isim oluşturuyoruz.
            $yeni_dosya_adi = uniqid('cover_') . '.' . $uzanti;
            
            // Dosyanın kaydedileceği tam adresi (Klasör + Yeni İsim) oluşturuyoruz.
            $hedef_dosya = $hedef_klasor . $yeni_dosya_adi;

            // move_uploaded_file() : Dosyayı geçici klasörden (tmp) alıp, bizim belirlediğimiz asıl hedefe (uploads/cover_...) kalıcı olarak kopyalar.
            if (move_uploaded_file($gecici_yol, $hedef_dosya)) {
                // Taşıma başarılı olursa, veritabanına kaydedilecek resim adını güncelleriz.
                $kapak_fotografi = $yeni_dosya_adi; 
            } else {
                // Taşıma başarısız olursa (sunucu hatası vb.) hata mesajı ver.
                $status = "error";
                $message = "Dosya klasöre taşınırken bir hata oluştu.";
            }
        } else {
            // Eğer yüklenen dosya resim değilse (örn: .exe, .php veya .pdf) hacker saldırısını engelle ve hata ver.
            $status = "error";
            $message = "Lütfen sadece JPG, PNG, GIF veya WEBP formatında resim yükleyin.";
        }
    }

    // --- VERİTABANINA KAYIT (SQL) BÖLÜMÜ ---
    // Eğer temel bilgiler (playlist_adi, gizlilik_durumu) boş değilse VE dosya yüklemesinde herhangi bir hata ('error') çıkmadıysa işlemi tamamla.
    if (!empty($playlist_adi) && !empty($gizlilik_durumu) && $status !== "error") {
        
        // SQL Injection saldırılarını engellemek için "Prepared Statement" (Hazırlanmış İfade) taslağı oluşturuyoruz. Veriler yerine (?) koyuyoruz.
        $sql = "INSERT INTO playlistler (playlist_adi, kullanici_id, kapak_fotografi, gizlilik_durumu) VALUES (?, ?, ?, ?)";
        
        // Taslağı veritabanında hazırlıyoruz.
        if ($stmt = mysqli_prepare($conn, $sql)) {
            
            // Parametreleri bağlıyoruz. "siss" -> String (playlist_adi), Integer (kullanici_id), String (kapak_fotografi), String (gizlilik_durumu) anlamına gelir.
            mysqli_stmt_bind_param($stmt, "siss", $playlist_adi, $kullanici_id, $kapak_fotografi, $gizlilik_durumu);
            
            // Bağlanan verilerle birlikte sorguyu çalıştırıyoruz. (execute)
            if (mysqli_stmt_execute($stmt)) {
                $status = "success";
                $message = "Çalma listeniz başarıyla oluşturuldu!";
            } else {
                $status = "error";
                // Eğer SQL kaydında teknik bir hata çıkarsa, sistemi kuran kişinin (admin) hatayı görmesi için ekrana yazdırırız.
                $message = "Veritabanı hatası: " . mysqli_error($conn);
            }
            // Güvenlik ve performans için hazırlanmış ifadeyi kapatıyoruz.
            mysqli_stmt_close($stmt);
        }
    // Eğer yukarıdaki If bloğuna girmediyse ve hata sebebi "isim kısmının boş bırakılmasıysa" bu bloğa girer.
    } elseif (empty($message) && $status !== "error") {
        $status = "error";
        $message = "Lütfen çalma listesi adını boş bırakmayın.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Çalma Listesi Oluştur | Caz Kulübü</title>
    <link rel="stylesheet" href="yeniplstil.css">
    <link rel="stylesheet" href="kullaniciortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success', title: 'Mükemmel!', text: '<?php echo $message; ?>', // PHP'deki mesajı yazar
                    confirmButtonColor: '#025b02', background: '#cec0a4', color: '#1c1a17'
                }).then((result) => {
                    // Kullanıcı 'Tamam' butonuna bastıktan sonra ana yönetim paneline yönlendirir.
                    window.location.href = 'dashboard.php';
                });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Yönlendirme yapmaz, sadece hata mesajını gösterip sayfada kalmasını sağlar (Formu yeniden doldurabilmesi için).
                Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#740101', background: '#cec0a4', color: '#1c1a17' });
            });
        </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Müzik<span>Kulübü</span></a>
        
        <div class="sag-menu">
            <a href="dashboard.php" class="btn-geri">← İptal Et ve Dön</a>
            
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil" class="profil-foto">
            </a>
        </div>
    </nav>

    <div class="sayfa-icerik">
        <div class="form-karti">
            <h2>Yeni Çalma Listesi</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="input-grubu">
                    <label for="playlist_adi">Çalma Listesi Adı</label>
                    <input type="text" id="playlist_adi" name="playlist_adi" placeholder="Örn: Gece Yarısı Cazı" required>
                </div>

                <div class="input-grubu">
                    <label for="kapak_fotografi">Kapak Fotoğrafı (İsteğe Bağlı)</label>
                    <input type="file" id="kapak_fotografi" name="kapak_fotografi" accept="image/*">
                </div>

                <div class="input-grubu">
                    <label>Görünürlük Ayarı</label>
                    <div class="radio-alani">
                        
                        <label for="acik" class="radio-label">
                            <input type="radio" id="acik" name="gizlilik_durumu" value="Acik" required checked>
                            Herkese Açık
                        </label>

                        <label for="gizli" class="radio-label">
                            <input type="radio" id="gizli" name="gizlilik_durumu" value="Gizli" required>
                            Gizli (Sadece Ben)
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn-olustur">Listeyi Oluştur</button>
            </form>
        </div>
    </div>

</body>
</html>
<?php mysqli_close($conn); ?>