<?php
// 1. VERİTABANI VE OTURUM BAĞLANTILARI
// Veritabanı bağlantısı için 'dbcon.php' dosyasını dahil ediyoruz. Bu dosya, veritabanına bağlanmak için gereken $conn değişkenini içerir.
require "dbcon.php";

// Güvenlik ve oturum kontrolleri için 'kreq.php' dosyasını dahil ediyoruz. (Bu dosyanın içinde session_start() ve giriş yapılıp yapılmadığını kontrol eden kodlar olmalıdır).
require "kreq.php"; 

// 'kreq.php' sayesinde kullanıcının giriş yaptığından eminiz. Oturumdan (Session) giriş yapan kullanıcının ID'sini alıp $aktif_kullanici_id değişkenine atıyoruz.
$aktif_kullanici_id = $_SESSION['user_id'];

// --- KULLANICI BİLGİLERİNİ ÇEKME BÖLÜMÜ ---
// Giriş yapan kullanıcının adını ve profil fotoğrafı dosya adını veritabanından almak için bir SQL sorgusu hazırlıyoruz.
$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $aktif_kullanici_id";

// Hazırladığımız sorguyu veritabanında çalıştırıyoruz.
$kullanici_result = mysqli_query($conn, $kullanici_sql);

// Gelen sonucu (bir satırlık veri) ilişkisel bir dizi olarak alıyoruz.
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

// Kullanıcının adını XSS (Cross-Site Scripting) saldırılarına karşı temizleyip $aktif_kullanici_adi değişkenine atıyoruz.
$aktif_kullanici_adi = htmlspecialchars($kullanici_bilgi['kullanici_adi']);

// Kullanıcının profil fotoğrafı olup olmadığını kontrol ediyoruz. Eğer 'profil_fotografi' sütunu doluysa o değeri alıyoruz, boşsa 'default_avatar.png' adında varsayılan bir görsel kullanıyoruz.
$profil_foto = !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 

// Profil fotoğrafının tam yolunu (klasör adı ile birlikte) oluşturuyoruz ve $profil_foto_yolu değişkenine kaydediyoruz.
$profil_foto_yolu = "uploads/profil/" . htmlspecialchars($profil_foto); 
// -----------------------------------------

// --- 2. KULLANICININ PLAYLİSTLERİ BÖLÜMÜ ---
// Albümlerin veya diğer resimlerin klasör yolu için boş bir değişken (şu an albüm resimleri doğrudan veritabanından tam yol ile geliyor olabilir veya ana dizinde olabilir, kullanımına göre).
$foto_klasoru = ""; 

// Playlist kapak fotoğraflarının bulunduğu klasörün yolunu belirliyoruz.
$playlist_foto_klasoru = "uploads/"; 

// EK GÜVENLİK KONTROLÜ: Eğer oturumda bir 'user_id' yoksa (kullanıcı giriş yapmamışsa), onu zorla 'kullanicigiris.php' sayfasına yönlendiriyoruz.
if(!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    exit(); // Yönlendirmeden sonra kodun çalışmasını durduruyoruz.
}

// Giriş yapan aktif kullanıcının kendi oluşturduğu playlistleri (çalma listelerini) getiren SQL sorgusu.
// ORDER BY olusturulma_tarihi DESC: En son oluşturulan playlist en başta (üstte) listelenecek.
$playlist_sql = "SELECT playlist_id, playlist_adi, kapak_fotografi, gizlilik_durumu FROM playlistler WHERE kullanici_id = $aktif_kullanici_id ORDER BY olusturulma_tarihi DESC";

// Playlist sorgusunu çalıştırıyoruz. Sonuçları daha sonra HTML içinde yazdıracağız.
$playlist_result = mysqli_query($conn, $playlist_sql);


// --- SANATÇI FİLTRESİ (ALBÜMLER İÇİN) BÖLÜMÜ ---
// Kullanıcı HTML'deki açılır menüden bir sanatçı seçip filtreleme yaptığında, URL'e '?sanatci_id=X' şeklinde bir değer gelir.
// Bu değeri alıyoruz. Eğer URL'de böyle bir değer yoksa (sayfa ilk açıldığında) '0' kabul ediyoruz (0 = Tüm Sanatçılar).
$secilen_sanatci_id = isset($_GET['sanatci_id']) ? intval($_GET['sanatci_id']) : 0;

// Eğer kullanıcı '0'dan büyük bir değer (yani spesifik bir sanatçı) seçtiyse, SQL sorgumuza eklenecek bir "WHERE" (şart) cümlesi hazırlıyoruz.
// Seçilmediyse boş bir metin ("") kalıyor.
$album_sart = $secilen_sanatci_id > 0 ? "WHERE a.sanatci_id = $secilen_sanatci_id" : "";

// --- 3. ALBÜMLERİ VE SANATÇI ADLARINI BİRLİKTE ÇEKME SORGUSU (JOIN İLE) ---
// Sisteme kayıtlı tüm müzik albümlerini getiren karmaşık bir sorgu.
// LEFT JOIN: 'albumler' (a) tablosu ile 'sanatcilar' (s) tablosunu 'sanatci_id' sütunları üzerinden birleştirir. Bu sayede albümün yanında sanatçının adını da çekebiliriz.
// $album_sart: Eğer yukarıda bir sanatçı filtrelemesi yapıldıysa, sadece o sanatçının albümlerini getirmesi için şarta eklenir.
// ORDER BY a.cikis_yili DESC: Albümleri çıkış yılı en yeni olandan en eskiye doğru sıralar.
$album_sql = "
    SELECT a.album_id, a.album_adi, a.cikis_yili, a.kapak_fotografi, s.sanatci_adi 
    FROM albumler a 
    LEFT JOIN sanatcilar s ON a.sanatci_id = s.sanatci_id 
    $album_sart 
    ORDER BY a.cikis_yili DESC
";
// Albüm sorgusunu çalıştırıyoruz.
$album_result = mysqli_query($conn, $album_sql);

// HTML'deki açılır menünün (Select Box) içini doldurmak için, sistemdeki tüm sanatçıların id'sini ve adını alfabetik sırayla (ASC) getiren sorgu.
$sanatcilar_sql = "SELECT sanatci_id, sanatci_adi FROM sanatcilar ORDER BY sanatci_adi ASC";
// Sanatçılar sorgusunu çalıştırıyoruz.
$sanatcilar_result = mysqli_query($conn, $sanatcilar_sql);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Müzik Platformu | Kontrol Paneli</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
    <link rel="stylesheet" href="dashstil.css">
    <link rel="stylesheet" href="kullaniciortakstil.css">
    
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>
<body>
    
    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">
            Müzik<span>Kulübü</span>
        </a>

        <div class="sag-menu">
            <a href="index.php" class="cikis-btn">Çıkış Yap</a>
            
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil Fotoğrafı" class="profil-foto">
            </a>
        </div>
    </nav>
    
    <div class="sayfa-icerik">
        
        <div class="baslik-satiri">
            <h2>Senin Çalma Listelerin</h2>
            <a href="yenipl.php" class="buton-link">+ Yeni Playlist Ekle</a>
        </div>
    </div>
    <div class="album-container">
        <?php if (mysqli_num_rows($playlist_result) > 0): ?>
            <?php while ($pl = mysqli_fetch_assoc($playlist_result)): ?>
                
                <?php 
                    // O anki playlist'in ID'sini değişkene alıyoruz (Link vermek için).
                    $pl_id = $pl['playlist_id'];
                    // Eğer kapak fotoğrafı veritabanında kayıtlıysa onu al, yoksa varsayılan görsel adını ('default.png') kullan.
                    $pl_kapak = !empty($pl['kapak_fotografi']) ? $pl['kapak_fotografi'] : 'default.png';
                    // Kapak fotoğrafının tam dosya yolunu hazırlıyoruz.
                    $pl_foto_yolu = $playlist_foto_klasoru . htmlspecialchars($pl_kapak); 
                ?>

                <a href="playlistdetay.php?playlist_id=<?php echo $pl_id; ?>" class="album-kart">
                    <img src="<?php echo $pl_foto_yolu; ?>" alt="<?php echo htmlspecialchars($pl['playlist_adi']); ?>">
                    <div class="album-isim"><?php echo htmlspecialchars($pl['playlist_adi']); ?></div>
                    <div class="album-yil">
                        <?php echo htmlspecialchars(ucfirst($pl['gizlilik_durumu'])); ?>
                    </div>
                </a>

            <?php endwhile; // Playlist döngüsünün sonu. ?>
        <?php else: ?>
            <p class="bos-mesaj">Henüz hiç çalma listesi oluşturmadın. Yukarıdaki butondan ilk listeni yapabilirsin!</p>
        <?php endif; ?>
    </div>

    <hr class="ayirici">

    <div class="baslik-satiri">
        <h2>Müzik Albümleri</h2>
        
        <form action="" method="GET">
            <select name="sanatci_id" class="sanatci-secim" onchange="this.form.submit()">
                <option value="0">Tüm Sanatçılar</option>
                // Sanatçılar döngüsü: Veritabanından çektiğimiz sanatçıları tek tek ekrana yazdırıyoruz, her biri için bir option etiketi oluşturuyoruz.
                <?php while($snt = mysqli_fetch_assoc($sanatcilar_result)): ?>
                    <option value="<?php echo $snt['sanatci_id']; ?>" <?php echo ($secilen_sanatci_id == $snt['sanatci_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($snt['sanatci_adi']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>

    <div class="album-container">
        <?php if (mysqli_num_rows($album_result) > 0): ?>
            <?php while ($album = mysqli_fetch_assoc($album_result)): ?>
                
                <?php 
                    $guncel_album_id = $album['album_id'];
                    // Albüm kapağı varsa al, yoksa varsayılan kapağı kullan.
                    $kapak_adi = !empty($album['kapak_fotografi']) ? $album['kapak_fotografi'] : 'varsayilan_album_kapak.jpg';
                    $foto_yolu = $foto_klasoru . htmlspecialchars($kapak_adi); 
                ?>

                <a href="albumsarki.php?album_id=<?php echo $guncel_album_id; ?>" class="album-kart">
                    <img src="<?php echo $foto_yolu; ?>" alt="<?php echo htmlspecialchars($album['album_adi']); ?>">
                    <div class="album-isim"><?php echo htmlspecialchars($album['album_adi']); ?></div>
                    <div class="album-yil">Çıkış Yılı: <?php echo htmlspecialchars($album['cikis_yili']); ?></div>
                    
                    <div class="album-sanatci">
                        <?php echo htmlspecialchars($album['sanatci_adi'] ?? 'Bilinmeyen Sanatçı'); ?>
                    </div>
                </a>

            <?php endwhile; ?>
        <?php else: ?>
            <p class="bos-mesaj">Bu sanatçıya ait veya sistemde genel olarak hiç albüm bulunmuyor.</p>
        <?php endif; ?>
    </div>

    <script>
        // Sayfadaki tüm HTML kodları (DOM) yüklendiğinde içerideki kodları çalıştırır.
        $(document).ready(function() {
            
            // HTML'de hazırladığımız '<select class="sanatci-secim">' menüsünü, Select2 eklentisinin gelişmiş özellikleriyle donatıyoruz.
            $('.sanatci-secim').select2({
                // Kullanıcı seçim yapmadığında görünen ipucu yazısı.
                placeholder: "Sanatçı Ara...",
                // Kutunun genişliğini sabitliyoruz.
                width: '200px', 
                // Eklentinin dil ayarlarını yapıyoruz.
                language: {
                    // Kullanıcı arama kısmına olmayan bir şey yazdığında çıkacak mesaj.
                    noResults: function() {
                        return "Sanatçı bulunamadı!"; 
                    }
                }
            });

            // GÜNCELLEME: Orijinal kodda HTML içindeki 'onchange' (seçim yapıldığında) özelliği formu göndermeye yetiyordu. 
            // Ancak Select2 eklentisi kullanıldığında bazen HTML tetiklenmeyebilir. Bu jQuery kodu, Select2 üzerinden bir değişim (change) algılandığında da formun garantili bir şekilde ('submit') gönderilmesini sağlar.
            $('.sanatci-secim').on('change', function() {
                // Bu Select kutusunu barındıran en yakın '<form>' etiketini bul ve formu sunucuya gönder.
                $(this).closest('form').submit();
            });
        });
    </script>
</body>
</html>