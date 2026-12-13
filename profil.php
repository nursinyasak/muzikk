<?php
// --- 1. OTURUM (SESSION) BAŞLATMA VE KONTROL ---

// session_status() kontrolü: Eğer sayfa açıldığında daha önceden başlatılmış bir oturum yoksa yeni bir tane başlatır.
// Bu, "Session already started" (Oturum zaten başlatıldı) uyarısını önleyen güvenli bir yöntemdir.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Veritabanı ile iletişim kurmamızı sağlayan `dbcon.php` dosyasını çağırıyoruz.
require "dbcon.php";

// Güvenlik Duvarı: Eğer tarayıcı hafızasında (Session) 'user_id' adında bir değişken yoksa,
// kullanıcının giriş yapmadığını anlarız ve onu zorla giriş ekranına (kullanicigiris.php) yönlendiririz.
if(!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    // Yönlendirmeden sonra aşağıdaki kodların çalışarak sistemi yormasını veya güvenlik açığı oluşturmasını 'exit()' ile engelleriz.
    exit();
}

// Oturumdan aldığımız kullanıcı ID'sini, aşağıdaki sorgularda kolay kullanmak için bir değişkene atıyoruz.
$user_id = $_SESSION['user_id'];

// İşlem sonuçlarını (başarılı/hata) ve SweetAlert'e gidecek mesajları tutacak boş değişkenleri tanımlıyoruz.
$status = ""; 
$message = "";

// --- 2. PROFİL GÜNCELLEME İŞLEMİ (Eğer Form Gönderildiyse) ---

// Sadece form gönderildiğinde (POST) VE gönderilen formda gizli input olan 'profil_guncelle' değeri varsa bu blok çalışır.
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['profil_guncelle'])) {
    
    // Kullanıcının formda yazdığı yeni adı alıyoruz. trim() fonksiyonu ile kelimenin başındaki ve sonundaki kazara bırakılan boşlukları temizliyoruz.
    $yeni_ad = trim($_POST['kullanici_adi']);
    
    // A. KULLANICI ADINI GÜNCELLEME SÜRECİ
    // Eğer kullanıcı adı kutusu boş bırakılmadıysa (kullanıcı adını değiştirmek istiyorsa):
    if(!empty($yeni_ad)) {
        // SQL Injection'ı önlemek için Prepared Statement (Hazırlanmış İfade) kullanıyoruz.
        $stmt = $conn->prepare("UPDATE kullanicilar SET kullanici_adi = ? WHERE kullanici_id = ?");
        // 's' (String/Metin - yeni ad) ve 'i' (Integer/Sayı - kullanıcı ID) parametrelerini "?" işaretlerine bağlıyoruz.
        $stmt->bind_param("si", $yeni_ad, $user_id);
        // Sorguyu çalıştırıyoruz.
        $stmt->execute();
        
        // Veritabanı güncellendi ancak kullanıcının o anki tarayıcı hafızasındaki (Session) adı da güncellenmeli ki,
        // sayfa yenilendiğinde eski adı görmesin.
        $_SESSION['username'] = $yeni_ad; 
    }

    // B. PROFİL FOTOĞRAFI YÜKLEME VE GÜNCELLEME SÜRECİ
    // Eğer formdan bir dosya ('profil_foto') gönderildiyse VE yükleme sırasında teknik bir hata (error == 0) oluşmadıysa:
    if(isset($_FILES['profil_foto']) && $_FILES['profil_foto']['error'] == 0) {
        
        // Sistemin kabul edeceği güvenli resim uzantılarını bir dizi içinde belirliyoruz.
        $izin_verilen_uzantilar = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        // Yüklenen dosyanın adından uzantısını (örn: jpg) buluyoruz ve strtolower ile hepsini küçük harfe (JPG -> jpg) çeviriyoruz.
        $dosya_uzantisi = strtolower(pathinfo($_FILES['profil_foto']['name'], PATHINFO_EXTENSION));
        
        // in_array: Eğer dosyanın uzantısı bizim izin verdiğimiz listede varsa:
        if(in_array($dosya_uzantisi, $izin_verilen_uzantilar)) {
            
            // Aynı isimde (örn: avatar.jpg) iki dosya çakışmasın diye, kullanıcının ID'sini ve o anki zaman damgasını (time) birleştirerek eşsiz bir isim üretiyoruz.
            // Örnek: profil_5_1684521000.jpg
            $yeni_foto_adi = "profil_" . $user_id . "_" . time() . "." . $dosya_uzantisi;
            $hedef_klasor = "uploads/profil/";
            
            // Eğer sunucuda 'uploads/profil/' adında bir klasör henüz yoksa (is_dir), 0777 izinleriyle o klasörü oluştur.
            if(!is_dir($hedef_klasor)) {
                mkdir($hedef_klasor, 0777, true);
            }

            // Dosyayı sunucunun geçici klasöründen (tmp_name) alıp kendi hedef klasörümüze yeni adıyla kalıcı olarak kopyalıyoruz.
            if(move_uploaded_file($_FILES['profil_foto']['tmp_name'], $hedef_klasor . $yeni_foto_adi)) {
                
                // Fiziksel dosya başarıyla taşındı. Şimdi veritabanındaki fotoğraf adını güncelliyoruz.
                $stmt = $conn->prepare("UPDATE kullanicilar SET profil_fotografi = ? WHERE kullanici_id = ?");
                $stmt->bind_param("si", $yeni_foto_adi, $user_id);
                $stmt->execute();
                
            } else {
                // Taşıma başarısız olursa hata mesajı ver.
                $status = "error";
                $message = "Fotoğraf yüklenirken bir sorun oluştu.";
            }
        } else {
            // Zararlı dosya (örn: script.php) yüklenmeye çalışılırsa sistemi koru ve hata ver.
            $status = "error";
            $message = "Lütfen sadece JPG, PNG, GIF veya WEBP formatında görsel yükleyin.";
        }
    }

    // C. SONUÇ MESAJI HAZIRLAMA
    // Eğer yukarıdaki işlemlerde herhangi bir error (hata) bayrağı kalkmadıysa, işlemi başarılı sayıyoruz.
    if($status !== "error") {
        $status = "success";
        $message = "Profiliniz başarıyla güncellendi!";
    }
}

// --- 3. KULLANICI BİLGİLERİNİ SAYFAYA ÇEKME ---

// O anki aktif kullanıcının en güncel adını ve profil fotoğrafını veritabanından alıyoruz.
$stmt = $conn->prepare("SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
// Gelen tek satırlık sonucu ilişkisel dizi formatında (fetch_assoc) okuyoruz.
$user_data = $stmt->get_result()->fetch_assoc();

// htmlspecialchars ile veritabanından gelen kullanıcı adını XSS saldırılarına karşı güvenli hale getirip ekrana hazır yapıyoruz.
$aktif_kullanici_adi = htmlspecialchars($user_data['kullanici_adi']);

// Eğer kullanıcının fotoğrafı varsa onu, yoksa sistemdeki varsayılan fotoğrafı seçiyoruz.
$profil_foto = !empty($user_data['profil_fotografi']) ? $user_data['profil_fotografi'] : 'default_avatar.png'; 

// Klasör yoluyla resmin adını birleştirerek HTML <img> etiketinde kullanacağımız tam kaynağı (src) oluşturuyoruz.
$profil_foto_yolu = "uploads/profil/" . htmlspecialchars($profil_foto);


// --- 4. KULLANICININ HERKESE AÇIK ÇARMA LİSTELERİNİ ÇEKME ---

// Kullanıcının profilini ziyaret edenlerin veya kendisinin görebileceği, sadece 'acik' (public) durumdaki listeleri çekiyoruz.
$pl_sql = "SELECT playlist_id, playlist_adi, kapak_fotografi FROM playlistler 
           WHERE kullanici_id = $user_id AND gizlilik_durumu = 'acik' 
           ORDER BY olusturulma_tarihi DESC"; // En yeniler üstte görünsün
$pl_result = mysqli_query($conn, $pl_sql);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $aktif_kullanici_adi; ?> | Profil</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="profilstil.css">
    <link rel="stylesheet" href="kullaniciortakstil.css">
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // İşlem başarılıysa yeşil 'success' pop-up'ı çıkar. heightAuto: false ile arka planın kaymasını engelliyoruz.
                Swal.fire({ icon: 'success', title: 'Harika!', text: '<?php echo $message; ?>', confirmButtonColor: '#025b02', background: '#cec0a4', color: '#1c1a17', heightAuto: false });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // İşlem başarısızsa kırmızı 'error' pop-up'ı çıkar.
                Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#740101', background: '#cec0a4', color: '#1c1a17', heightAuto: false });
            });
        </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Müzik<span>Kulübü</span></a>
        <a href="dashboard.php" style="color: var(--vintage-krem); text-decoration:none;">← Kontrol Paneline Dön</a>
    </nav>

    <div class="sayfa-icerik">
        
        <div class="profil-ust-kisim">
            <div class="profil-bilgi">
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil Fotoğrafı" class="profil-buyuk-foto">
                <h1 class="profil-ad"><?php echo $aktif_kullanici_adi; ?></h1>
            </div>
            
            <button class="duzenle-btn" id="duzenleBtn">
                ✎ Profili Düzenle
            </button>
        </div>

        <h2>Herkese Açık Çalma Listeleri</h2>
        <div class="album-container">
            <?php if (mysqli_num_rows($pl_result) > 0): ?>
                
                <?php while ($pl = mysqli_fetch_assoc($pl_result)): ?>
                    <?php 
                        // Liste kapağı yoksa varsayılan kapağı ata.
                        $pl_kapak = !empty($pl['kapak_fotografi']) ? $pl['kapak_fotografi'] : 'default.png';
                        // Listelerin kapağı ana 'uploads' dizinindedir (profil'de değil).
                        $pl_foto_yolu = "uploads/" . htmlspecialchars($pl_kapak); 
                    ?>
                    
                    <a href="playlistdetay.php?playlist_id=<?php echo $pl['playlist_id']; ?>" class="album-kart">
                        <img src="<?php echo $pl_foto_yolu; ?>" alt="<?php echo htmlspecialchars($pl['playlist_adi']); ?>">
                        <div class="album-isim"><?php echo htmlspecialchars($pl['playlist_adi']); ?></div>
                    </a>
                <?php endwhile; ?>
                
            <?php else: ?>
                <p style="color: var(--vintage-krem); opacity: 0.6; font-style: italic;">Herkese açık bir çalma listeniz bulunmuyor.</p>
            <?php endif; ?>
        </div>

    </div>

    <div id="duzenleModal" class="modal-arkaplan">
        
        <div class="modal-kutu">
            <span class="kapat-btn" id="modalKapat">&times;</span>
            <h2 style="margin-top:0; border-bottom: none; color: var(--caz-yesili);">Profili Düzenle</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                
                <input type="hidden" name="profil_guncelle" value="1">

                <div class="form-grup">
                    <label>Yeni Kullanıcı Adı (İsteğe Bağlı)</label>
                    <input type="text" name="kullanici_adi" placeholder="Mevcut: <?php echo $aktif_kullanici_adi; ?>">
                </div>

                <div class="form-grup">
                    <label>Yeni Profil Fotoğrafı (İsteğe Bağlı)</label>
                    <input type="file" name="profil_foto" accept="image/*">
                </div>

                <button type="submit" class="btn-kaydet">Değişiklikleri Kaydet</button>
            </form>
        </div>
    </div>

    <script>
        // HTML'deki modal elemanlarını hafızaya (değişkenlere) alıyoruz.
        const modal = document.getElementById("duzenleModal");
        const btn = document.getElementById("duzenleBtn");
        const span = document.getElementById("modalKapat");

        // 1. "Profili Düzenle" butonuna tıklandığında, gizli olan modal'ı CSS display:flex yaparak görünür yap.
        btn.onclick = function() { 
            modal.style.display = "flex"; 
        }
        
        // 2. Kutu içindeki (X) tuşuna tıklandığında modal'ı tekrar CSS display:none yaparak gizle.
        span.onclick = function() { 
            modal.style.display = "none"; 
        }
        
        // 3. Kullanıcı kutunun dışındaki herhangi bir yere (arka plana/modal) tıklarsa da kutuyu kapat/gizle.
        window.onclick = function(event) {
            if (event.target == modal) { 
                modal.style.display = "none"; 
            }
        }
    </script>

</body>
</html>