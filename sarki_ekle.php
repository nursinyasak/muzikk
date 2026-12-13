<?php
// --- 1. OTURUM VE GÜVENLİK ---

// session_status() kontrolü ile eğer oturum yoksa yeni bir oturum başlatırız. (Hataları önler)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// GÜVENLİK DUVARI: Kullanıcı giriş yapmamışsa VEYA rolü 'admin' değilse bu sayfaya erişemez.
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    // Normal kullanıcıları veya ziyaretçileri zorla ana sayfaya yollar.
    header("Location: index.php");
    exit(); // Yönlendirme sonrası kodların okunmasını engeller.
}

// --- 2. ÇIKIŞ YAPMA İŞLEMİ ---
// Sağ üstteki Çıkış Yap butonuna basıldıysa form ('cikis1') POST edilir.
if (isset($_POST['cikis1'])) {
    $_SESSION = array(); // Oturum verilerini temizle
    session_destroy(); // Oturumu tamamen sil
    header("Location: index.php"); // Ana sayfaya yönlendir
    exit();
}

// Üst menüde (Navbar) göstermek için oturumdan admin adını al, yoksa 'Yönetici' yaz. XSS'e karşı temizle.
$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';

// Geliştirme aşamasında hataları ekranda görmek için hata raporlamayı (Error Reporting) aç.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Veritabanı bağlantı dosyasını sisteme dahil et.
require "dbcon.php";
if (!$conn) {
    // Bağlantı başarısız olursa kodu durdur ve hatayı ekrana bas.
    die("Bağlantı hatası: " . mysqli_connect_error());
}

// İşlem sonuçlarını ve ekrana (SweetAlert'e) basılacak mesajları tutacak boş değişkenler.
$status = "";
$message = "";

// --- 3. ALBÜM ID'SİNİ ALMA ---
$album_id = 0;

// Ziyaretçi 'Albümler' sayfasından tıkladığında ID, URL üzerinden GET ile gelir (örn: sarki_ekle.php?album_id=5).
if (isset($_GET['album_id'])) {
    $album_id = (int)$_GET['album_id']; // Güvenlik için Integer'a çevir.
} 
// Ziyaretçi aynı sayfada (Şarkı Ekle) formu gönderdiğinde (POST), ID formun içindeki gizli inputtan gelir.
elseif (isset($_POST['album_id'])) {
    $album_id = (int)$_POST['album_id'];
}

// Eğer hiçbir şekilde geçerli bir ID gelmediyse (URL'den 0 veya harf girildiyse) işlemi durdur.
if ($album_id === 0) {
    die("<h2 style='text-align:center; color:#C62828; margin-top:50px; font-family:sans-serif;'>Hata: Herhangi bir albüm seçilmedi! Lütfen albümler sayfasına dönün.</h2>");
}

// --- 4. FORM İŞLEMLERİ (ŞARKI SİLME VE EKLEME) ---
// Sayfaya herhangi bir veri POST edildiyse bu ana If bloğu çalışır.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 4A. ŞARKI SİLME İŞLEMİ

    // Gelen formda 'islem' adında gizli bir değer varsa ve bu 'sarki_sil' e eşitse:
    if (isset($_POST['islem']) && $_POST['islem'] == 'sarki_sil') {
        
        $silinecek_sarki_id = (int)$_POST['sarki_id'];
        
        // FİZİKSEL DOSYAYI SİLME İŞLEMİ:
        // Veritabanındaki kaydı silmeden önce, sunucudaki (.mp3) dosyasını da silmeliyiz ki sunucuda çöp dosya birikmesin.
        $yol_sorgu = mysqli_query($conn, "SELECT sarki_yolu FROM sarkilar WHERE sarki_id = $silinecek_sarki_id");
        
        // Şarkının yolunu bulduysak:
        if($yol_bilgi = mysqli_fetch_assoc($yol_sorgu)) {
            // file_exists: Gerçekten klasörde öyle bir MP3 dosyası var mı kontrol et.
            if(file_exists($yol_bilgi['sarki_yolu'])) {
                // unlink(): Sunucudaki dosyayı kalıcı olarak siler.
                unlink($yol_bilgi['sarki_yolu']); 
            }
        }

        // VERİTABANI KAYDINI SİLME İŞLEMİ:
        $sil_sql = "DELETE FROM sarkilar WHERE sarki_id = ?";
        if ($stmt_sil = mysqli_prepare($conn, $sil_sql)) {
            mysqli_stmt_bind_param($stmt_sil, "i", $silinecek_sarki_id);
            if (mysqli_stmt_execute($stmt_sil)) {
                $status = "success";
                $message = "Şarkı albümden başarıyla silindi.";
            } else {
                $status = "error";
                $message = "Şarkı silinirken bir hata oluştu.";
            }
            mysqli_stmt_close($stmt_sil);
        }
    }
    
    
    // 4B. ŞARKI EKLEME İŞLEMİ

    // Gelen form 'sarki_sil' değil de, yeni şarkı bilgilerini (isim, süre, mp3 dosyası) içeriyorsa:
    elseif (isset($_POST['sarki_adi']) && isset($_POST['sure_saniye']) && isset($_FILES['sarki_dosyasi'])) {
        
        $sarki_adi = trim($_POST['sarki_adi']);
        // Javascript'in hesaplayıp formun gizli (readonly) kısmına yazdığı saniyeyi alırız.
        $sure_saniye = (int)$_POST['sure_saniye'];

        // Şarkı adı boş değilse ve süre 0'dan büyükse işlemlere başla:
        if (!empty($sarki_adi) && $sure_saniye > 0) {
            
            // Yüklenen dosyanın orijinal adı (örn: sarki_1.mp3)
            $dosya_adi = $_FILES['sarki_dosyasi']['name'];
            // Sunucunun dosyayı tuttuğu geçici klasör yolu.
            $dosya_gecici_yol = $_FILES['sarki_dosyasi']['tmp_name'];
            // Yükleme sırasında teknik hata (0 = sorun yok)
            $dosya_hata = $_FILES['sarki_dosyasi']['error'];
            
            // Şarkıların fiziksel olarak kaydedileceği klasör.
            $yukleme_klasoru = "uploads/sarkilar/";
            
            // Eğer o klasör henüz yoksa (ilk defa şarkı yükleniyorsa) oluştur (mkdir).
            if (!is_dir($yukleme_klasoru)) { mkdir($yukleme_klasoru, 0755, true); }

            // Güvenlik: Sadece mp3 ve mpeg formatlarına izin veriyoruz (.exe, .php vb. yüklenemesin).
            $izin_verilen_uzantilar = ['mp3', 'mpeg'];
            $dosya_uzantisi = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
            
            // Dosyada hata yoksa (UPLOAD_ERR_OK) ve uzantısı izin verilenler listesinde varsa:
            if ($dosya_hata === UPLOAD_ERR_OK && in_array($dosya_uzantisi, $izin_verilen_uzantilar)) {
                
                // uniqid(): Dosya isimleri çakışmasın diye 'sarki_5f9a3c...mp3' gibi rastgele ve eşsiz bir ad oluştur.
                $yeni_dosya_adi = uniqid("sarki_", true) . "." . $dosya_uzantisi;
                // Klasör yoluyla eşsiz adı birleştir (hedef yol).
                $hedef_yol = $yukleme_klasoru . $yeni_dosya_adi;

                // Geçici (tmp) dosyayı, asıl hedef yolumuza kalıcı olarak kopyala (taşı).
                if (move_uploaded_file($dosya_gecici_yol, $hedef_yol)) {
                    
                    // Fiziksel taşıma başarılıysa veritabanına kayıt işlemi (SQL Injection Korumalı) başlar.
                    $sql = "INSERT INTO sarkilar (album_id, sarki_adi, sure_saniye, sarki_yolu) VALUES (?, ?, ?, ?)";
                    
                    if ($stmt = mysqli_prepare($conn, $sql)) {
                        // "isis": Integer(Albüm ID), String(Şarkı Adı), Integer(Süre), String(Dosya Yolu) olarak parametreleri bağla.
                        mysqli_stmt_bind_param($stmt, "isis", $album_id, $sarki_adi, $sure_saniye, $hedef_yol);
                        
                        if (mysqli_stmt_execute($stmt)) {
                            // SQL kayıt başarılıysa
                            $status = "success";
                            $message = "Şarkı başarıyla eklendi!";
                        } else {
                            // Veritabanı hatası varsa (Örn: isim çok uzun)
                            $status = "error";
                            $message = "Veritabanı hatası: " . mysqli_error($conn);
                            
                            // ÖNEMLİ: SQL'e kaydedilemediği için, sunucuya kopyaladığımız o fiziksel .mp3 dosyasını çöp olmasın diye geri sileriz (unlink).
                            unlink($hedef_yol); 
                        }
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $status = "error";
                    $message = "Dosya sunucuya yüklenemedi. Klasör izinlerini kontrol edin.";
                }
            } else {
                $status = "error";
                $message = "Lütfen geçerli bir MP3 veya MPEG dosyası seçin.";
            }
        } else {
            // Şarkı adı boş veya süre hesaplanamadıysa hata ver.
            $status = "error";
            $message = "Lütfen geçerli bir şarkı adı girin ve sürenin hesaplanmasını bekleyin.";
        }
    }
}


// --- 5. ALBÜM BİLGİLERİNİ VE ŞARKILARI ÇEKME ---

// 5A. Sol taraftaki önizleme kartında göstermek için Albümün kapak resmi, yılı ve sanatçı adını (JOIN ile) çekiyoruz.
$album_sorgu = mysqli_query($conn, "
    SELECT a.album_adi, a.cikis_yili, a.kapak_fotografi, s.sanatci_adi 
    FROM albumler a 
    LEFT JOIN sanatcilar s ON a.sanatci_id = s.sanatci_id 
    WHERE a.album_id = $album_id
");
// Gelen tek satırı okuyoruz.
$album_bilgi = mysqli_fetch_assoc($album_sorgu);

// Veriler varsa XSS korumalı (htmlspecialchars) şekilde al, yoksa Bilinmeyen yap.
$secilen_album_adi = $album_bilgi ? htmlspecialchars($album_bilgi['album_adi']) : "Bilinmeyen Albüm";
$secilen_album_yili = $album_bilgi ? htmlspecialchars($album_bilgi['cikis_yili']) : "";
$secilen_sanatci_adi = ($album_bilgi && !empty($album_bilgi['sanatci_adi'])) ? htmlspecialchars($album_bilgi['sanatci_adi']) : "Bilinmeyen Sanatçı";

// Kapak fotoğrafı kontrolü (Veritabanı boşsa varsayılan resim koyar)
if($album_bilgi && !empty($album_bilgi['kapak_fotografi'])) {
    $kapak_yolu = htmlspecialchars($album_bilgi['kapak_fotografi']);
} else {
    $kapak_yolu = "uploads/default.png";
}

// 5B. Bu albüme ait daha önceden yüklenmiş şarkıları veritabanından çek.
$sarkilar_sorgu = mysqli_query($conn, "SELECT sarki_id, sarki_adi, sure_saniye FROM sarkilar WHERE album_id = $album_id ORDER BY sarki_id ASC");

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $secilen_album_adi; ?> - Şarkı Yönetimi | Yönetici Paneli</title>
    <link rel="stylesheet" href="sarkieklestil.css">    
    <link rel="stylesheet" href="adminortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#E5A93B' });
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
            <a href="albumler.php" class="btn-geri">← Albümlere Dön</a>
            <form action="" method="post" style="margin:0;">
                <button type="submit" name="cikis1" class="cikis-btn">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="onizleme-karti">
            
            <div class="onizleme-ust">
                <img src="<?php echo $kapak_yolu; ?>" alt="Albüm Kapak" class="onizleme-kapak">
                <div class="onizleme-bilgi">
                    <h2><?php echo $secilen_album_adi; ?></h2>   
                    <h4>Sanatçı: <?php echo $secilen_sanatci_adi; ?></h4>
                    <p>Çıkış Yılı: <?php echo $secilen_album_yili; ?></p>
                </div>
            </div>

            <div class="sarki-listesi">
                <h3>Kayıtlı Şarkılar</h3>
                
                <?php if(mysqli_num_rows($sarkilar_sorgu) > 0): ?>
                    <?php 
                    // Sıra numarası sayacı
                    $sira = 1;
                    while($s = mysqli_fetch_assoc($sarkilar_sorgu)): 
                        
                        // Saniye cinsinden gelen süreyi dakika:saniye formatına çevir
                        // floor(): Sayıyı aşağı yuvarlar (Örn: 200 saniye / 60 = 3.33 => 3 Dakika)
                        $dk = floor($s['sure_saniye'] / 60);
                        // Mod (%) alarak kalan saniyeyi buluruz (Örn: 200 saniye % 60 = 20 Saniye)
                        // str_pad ile eğer saniye 5 ise başına 0 koyup 05 yaparız.
                        $sn = str_pad($s['sure_saniye'] % 60, 2, '0', STR_PAD_LEFT);
                    ?>
                        <div class="sarki-satir">
                            <div>
                                <span style="color:#E5A93B; font-weight:bold; margin-right:10px;"><?php echo $sira; ?>.</span>
                                <span class="sarki-isim"><?php echo htmlspecialchars($s['sarki_adi']); ?></span>
                                <span class="sarki-sure">(<?php echo $dk . ':' . $sn; ?>)</span>
                            </div>
                            
                            <form method="POST" id="silForm_<?php echo $s['sarki_id']; ?>" style="margin:0;">
                                <input type="hidden" name="islem" value="sarki_sil">
                                <input type="hidden" name="sarki_id" value="<?php echo $s['sarki_id']; ?>">
                                <button type="button" class="btn-kucuk-sil" onclick="sarkiSil(<?php echo $s['sarki_id']; ?>)">Sil</button>
                            </form>
                        </div>
                    <?php $sira++; endwhile; ?>
                <?php else: ?>
                    <div class="bos-liste">Bu albüme henüz hiç şarkı eklenmemiş. Sağdaki formu kullanarak ilk şarkıyı ekleyebilirsiniz.</div>
                <?php endif; ?>

            </div>

        </div>

        <div class="form-karti">
            <h2 class="form-baslik">Albüme Yeni Bir Parça Ekle</h2>
                    
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="album_id" value="<?php echo htmlspecialchars($album_id); ?>">

                <div class="form-grup">
                    <label for="sarki_adi">Şarkı Adı</label>
                    <input type="text" name="sarki_adi" id="sarki_adi" placeholder="Şarkının adını giriniz..." required>
                </div>

                <div class="form-grup">
                    <label for="sarki_dosyasi">Müzik Dosyası Yükle (MP3 / MPEG)</label>
                    <input type="file" name="sarki_dosyasi" id="sarki_dosyasi" accept=".mp3, .mpeg, audio/mpeg" required>
                </div>

                <div class="form-grup">
                    <label for="sure_saniye">Şarkı Süresi (Saniye)</label>
                    <input type="number" name="sure_saniye" id="sure_saniye" min="1" placeholder="Dosya seçildiğinde hesaplanacak..." readonly required>
                </div>

                <button type="submit" class="btn-kaydet">Şarkıyı Kaydet</button>
            </form>
        </div>

    </div>

    <script>
    
    // 1. DİNAMİK SÜRE HESAPLAMA MANTIĞI
    // Kullanıcı bir dosya seçtiğinde (change eventi tetiklendiğinde) bu fonksiyon çalışır.
    document.getElementById('sarki_dosyasi').addEventListener('change', function(event) {
        
        // Seçilen ilk dosyayı al (Kullanıcı birden fazla dosya seçmeye çalışsa bile sadece ilkini alırız).
        const dosya = event.target.files[0];
        // Sonucu yazdıracağımız salt okunur (readonly) HTML input elemanını buluyoruz.
        const sureInput = document.getElementById('sure_saniye');
        
        // Eğer gerçekten bir dosya seçildiyse:
        if (dosya) {
            // Tarayıcı belleğinde o dosyaya ait geçici ve sanal bir URL/link (Örn: blob:http://localhost/...) oluştururuz.
            const nesneURL = URL.createObjectURL(dosya);
            
            // Arka planda HTML5'in standart bir <audio> etiketini Javascript ile (görünmez olarak) oluşturuyoruz.
            const ses = new Audio();
            // Bu sanal müzik oynatıcısına kaynağı veriyoruz.
            ses.src = nesneURL;
            
            // loadedmetadata: Şarkının sesi yüklenmeye başladığında, sadece teknik bilgileri (uzunluk vb.) okunur okunmaz tetiklenir (Tüm şarkıyı indirmesini beklemez).
            ses.addEventListener('loadedmetadata', function() {
                // ses.duration bize saniyeyi küsuratlı verir (Örn: 184.6612). Math.round() ile bunu tam sayıya (185) yuvarlarız.
                const sure = Math.round(ses.duration);
                // Hesaplanan saniyeyi HTML'deki form inputuna otomatik olarak yazarız.
                sureInput.value = sure;
                
                // Bellek (RAM) tasarrufu için oluşturduğumuz sanal linki siliyoruz.
                URL.revokeObjectURL(nesneURL);
            });

            // Eğer dosya bozuksa veya gerçek bir ses dosyası değilse (Örn: uzantısı değiştirilmiş .exe dosyası) error tetiklenir.
            ses.addEventListener('error', function() {
                // Güvenlik amaçlı hata ver.
                Swal.fire({ icon: 'error', title: 'Hata!', text: 'Ses dosyasının süresi hesaplanamadı. Lütfen geçerli bir dosya yükleyin.', confirmButtonColor: '#C62828' });
                // Formun süresini boşalt ki onaylanamasın.
                sureInput.value = '';
                URL.revokeObjectURL(nesneURL);
            });
        } else {
            // Kullanıcı dosya seçmeyi iptal ederse inputu boşalt.
            sureInput.value = '';
        }
    });

    // 2. ŞARKI SİLME ONAYI (SWEETALERT)
    // Silme butonuna basıldığında tetiklenir ve sarkiId'yi alır.
    function sarkiSil(sarkiId) {
        Swal.fire({
            title: 'Emin misiniz?',
            text: "Bu şarkı albümden tamamen silinecek!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#C62828',
            cancelButtonColor: '#666666',
            confirmButtonText: 'Evet, Sil!',
            cancelButtonText: 'İptal'
        }).then((result) => {
            // Kullanıcı "Evet, Sil" dediyse (isConfirmed):
            if (result.isConfirmed) {
                // İlgili şarkıya ait gizli HTML formunu otomatik olarak submit et (En üstteki PHP kısmına gönder).
                document.getElementById('silForm_' + sarkiId).submit();
            }
        })
    }
    </script>

</body>
</html>