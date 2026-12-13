<?php
// --- 1. OTURUM VE HATA AYARLARI ---

// Oturumu başlatıyoruz. Eger halihazırda başlamış bir oturum yoksa session_start() ile başlatıyoruz.
// Bu, session hatalarını önlemek için güvenli bir yöntemdir.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Geliştirme aşamasında olası PHP hatalarını ekranda görebilmek için hata raporlamayı açıyoruz.
// Canlı sisteme geçerken bu ayarların kapatılması daha güvenli olacaktır.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Veritabanı bağlantımızı sağlayan dbcon.php dosyasını çağırıyoruz.
require "dbcon.php";

// Kullanıcının sisteme giriş yapıp yapmadığını kontrol ediyoruz.
// Eğer 'user_id' oturumda tanımlı değilse, yetkisiz erişimi engellemek için giriş sayfasına yönlendiriyoruz.
if(!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}

// Oturumdaki kullanıcı ID'sini daha sonra sorgularda kullanmak üzere bir değişkene atıyoruz.
$aktif_kullanici_id = $_SESSION['user_id']; 

// İşlem sonuçlarını (başarılı/hata) ve kullanıcıya gösterilecek mesajı tutacak değişkenleri başlatıyoruz.
$status = "";
$message = "";

// --- 2. KULLANICI BİLGİLERİNİ ÇEKME (Üst Menü - Navbar İçin) ---

// Aktif kullanıcının adını ve varsa profil fotoğrafını veritabanından almak için sorgu hazırlıyoruz.
$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $aktif_kullanici_id";
$kullanici_result = mysqli_query($conn, $kullanici_sql);
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

// Kullanıcı adını olası HTML kodlarından temizleyerek (XSS önlemi) değişkene aktarıyoruz.
$aktif_kullanici_adi = htmlspecialchars($kullanici_bilgi['kullanici_adi']);

// Eğer kullanıcının profil fotoğrafı varsa onu, yoksa varsayılan 'default_avatar.png' dosyasını seçiyoruz.
$profil_foto = !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 
// Fotoğrafın tam yolunu klasör adıyla birleştiriyoruz.
$profil_foto_yolu = "uploads/profil/" . htmlspecialchars($profil_foto);

// --- 3. ŞARKIYI ÇALMA LİSTESİNE (PLAYLIST) EKLEME İŞLEMİ ---

// Eğer sayfa bir form gönderimiyle (POST) yenilendiyse ve 'playliste_ekle' butonuna basıldıysa bu blok çalışır.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['playliste_ekle'])) {
    
    // Formdan gelen şarkı ID'sini ve eklenecek playlist ID'sini güvenli bir şekilde tamsayıya (int) çeviriyoruz.
    $secilen_sarki_id = (int)$_POST['sarki_id'];
    $secilen_playlist_id = (int)$_POST['playlist_id'];

    // Kullanıcının gerçekten bir liste seçip seçmediğini kontrol ediyoruz.
    if ($secilen_playlist_id > 0) {
        
        // Veritabanına ekleme sorgusu. 'INSERT IGNORE' kullanımı önemlidir: 
        // Eğer aynı şarkı o listeye daha önce eklenmişse, SQL hata vermek yerine işlemi sessizce atlar.
        $sql_ekle = "INSERT IGNORE INTO playlist_sarki (playlist_id, sarki_id) VALUES (?, ?)";
        
        // Güvenlik için prepared statement (hazırlanmış ifade) kullanıyoruz.
        $stmt = $conn->prepare($sql_ekle);
        if ($stmt) {
            // İki ID'yi de integer ('ii') olarak sorguya bağlıyoruz.
            $stmt->bind_param("ii", $secilen_playlist_id, $secilen_sarki_id);
            
            // Sorguyu çalıştırıyoruz.
            if ($stmt->execute()) {
                // affected_rows, veritabanında kaç satırın değiştiğini söyler. 
                // Eğer 0'dan büyükse şarkı yeni eklenmiştir.
                if($stmt->affected_rows > 0) {
                    $status = "success";
                    $message = "Şarkı başarıyla çalma listene eklendi!";
                } else {
                    // Eğer 0 ise (IGNORE çalıştığı için), şarkı o listede zaten var demektir.
                    $status = "info"; 
                    $message = "Bu şarkı seçtiğin listede zaten mevcut.";
                }
            } else {
                // Veritabanı kaynaklı bir hata olursa çalışır.
                $status = "error";
                $message = "Eklenirken bir hata oluştu.";
            }
            $stmt->close();
        }
    } else {
        // Kullanıcı menüden "Liste Seç..." kısmını değiştirmeden butona bastıysa uyarı veriyoruz.
        $status = "error";
        $message = "Lütfen geçerli bir çalma listesi seçin.";
    }
}

// --- 4. ALBÜM BİLGİLERİNİ URL'DEN ALMA VE VERİTABANINDAN ÇEKME ---

// URL'de '?album_id=X' şeklinde gelen ID'yi alıyoruz. Eğer yoksa 0 varsayıyoruz.
$album_id = isset($_GET['album_id']) ? (int)$_GET['album_id'] : 0;

// Eğer geçersiz bir ID geldiyse, sayfanın yüklenmesini durdurup basit bir hata mesajı basıyoruz.
if ($album_id === 0) {
    die("<h2 style='text-align:center; color:#740101; margin-top:50px; font-family:sans-serif;'>Geçersiz albüm! Lütfen geri dönün.</h2>");
}

// Albüm bilgilerini tutacağımız değişkenleri varsayılan değerleriyle başlatıyoruz.
$album_adi = "Bilinmeyen Albüm";
$album_sanatci_id = 0;
$album_sanatci_adi = "Bilinmeyen Sanatçı";
$album_cikis_yili = "";
$kapak_yolu = "uploads/default.png";

// İlgili albümün detaylarını ve sanatçı adını getiren SQL sorgusu. 
// LEFT JOIN kullanarak sanatcilar tablosundan sanatçı ismini de eşleştirerek alıyoruz.
$sql_album = "
    SELECT a.album_adi, a.cikis_yili, a.kapak_fotografi, a.sanatci_id, snt.sanatci_adi 
    FROM albumler a
    LEFT JOIN sanatcilar snt ON a.sanatci_id = snt.sanatci_id
    WHERE a.album_id = $album_id
";
$result_album = mysqli_query($conn, $sql_album);

// Eğer albüm veritabanında bulunursa bilgileri değişkenlere aktarıyoruz.
if ($row_album = mysqli_fetch_assoc($result_album)) {
    $album_adi = htmlspecialchars($row_album['album_adi']);
    $album_cikis_yili = htmlspecialchars($row_album['cikis_yili']);
    $album_sanatci_id = (int)$row_album['sanatci_id'];
    
    // Sanatçı adı boş değilse alıyoruz, boşsa 'Bilinmeyen Sanatçı' bırakıyoruz.
    $album_sanatci_adi = !empty($row_album['sanatci_adi']) ? htmlspecialchars($row_album['sanatci_adi']) : "Bilinmeyen Sanatçı";
    
    // Kapak fotoğrafı varsa dosya adını değişkene aktarıyoruz.
    if(!empty($row_album['kapak_fotografi'])){
        $kapak_yolu =  htmlspecialchars($row_album['kapak_fotografi']);
    }
} else {
    // URL'deki ID'ye ait bir albüm bulunamazsa, kullanıcıyı ana panele (dashboard) yönlendiriyoruz.
    header("Location: dashboard.php");
    exit();
}

// --- 5. ALBÜME AİT ŞARKILARI ÇEKME ---
// Bu albüme ait şarkıları ID sırasına göre (ASC) veritabanından getiriyoruz.
$sql_sarkilar = "SELECT sarki_id, sarki_adi, sure_saniye, sarki_yolu FROM sarkilar WHERE album_id = $album_id ORDER BY sarki_id ASC";
$result_sarkilar = mysqli_query($conn, $sql_sarkilar);

// --- 6. KULLANICININ ÇARMA LİSTELERİNİ (Açılır Menü İçin) ÇEKME ---
$kullanici_playlistleri = "";
// Aktif kullanıcının oluşturduğu listeleri yeniden eskiye doğru (DESC) getiriyoruz.
$sql_pl = "SELECT playlist_id, playlist_adi FROM playlistler WHERE kullanici_id = $aktif_kullanici_id ORDER BY olusturulma_tarihi DESC";
$result_pl = mysqli_query($conn, $sql_pl);

// Eğer kullanıcının listeleri varsa, HTML <option> etiketleri olarak hazırlayıp birleştiriyoruz.
if (mysqli_num_rows($result_pl) > 0) {
    while ($pl = mysqli_fetch_assoc($result_pl)) {
        $kullanici_playlistleri .= "<option value='" . $pl['playlist_id'] . "'>" . htmlspecialchars($pl['playlist_adi']) . "</option>";
    }
} else {
    // Eğer listesi yoksa, seçilemeyen (disabled) bir uyarı seçeneği ekliyoruz.
    $kullanici_playlistleri = "<option value='' disabled>Hiç Playlistiniz Yok</option>";
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $album_adi; ?> | Müzik Kulübü</title>
    <link rel="stylesheet" href="albumsarkistil.css">
    <link rel="stylesheet" href="kullaniciortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'success', title: 'Eklendi!', text: '<?php echo $message; ?>', confirmButtonColor: '#025b02', background: '#cec0a4', color: '#1c1a17', timer: 2000, showConfirmButton: false }); }); </script>
    <?php elseif ($status === "info"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'info', title: 'Zaten Var!', text: '<?php echo $message; ?>', confirmButtonColor: '#e5a93b', background: '#cec0a4', color: '#1c1a17' }); }); </script>
    <?php elseif ($status === "error"): ?>
        <script> document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#740101', background: '#cec0a4', color: '#1c1a17' }); }); </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Müzik<span>Kulübü</span></a>
        
        <div class="sag-menu">
            <a href="dashboard.php" class="btn-geri">← Albümlere Dön</a>
            
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil" class="profil-foto">
            </a>
        </div>
    </nav>

    <div class="sayfa-icerik">

        <div class="album-baslik-alani">
            <img src="<?php echo $kapak_yolu; ?>" alt="Kapak" class="album-kapak-buyuk">
            
            <div class="album-bilgi-metni">
                <span class="tur-etiket">Albüm</span>
                <h1 class="album-isim"><?php echo $album_adi; ?></h1>
                
                <div class="album-ek-bilgi">
                    <?php if($album_sanatci_id > 0): ?>
                        <a href="sanatcidetay.php?sanatci_id=<?php echo $album_sanatci_id; ?>" class="album-sanatci-link"> <?php echo $album_sanatci_adi; ?></a>
                    <?php else: ?>
                        <span style="color: var(--caz-yesili);">🎤 <?php echo $album_sanatci_adi; ?></span>
                    <?php endif; ?>
                    
                    <span style="color: var(--vintage-krem);">•</span>
                    <span class="album-yil"><?php echo $album_cikis_yili; ?></span>
                </div>
            </div>
        </div>

        <h3 class="sarkilar-baslik">Albümdeki Şarkılar</h3>
        
        <?php if (mysqli_num_rows($result_sarkilar) > 0): ?>
        <div class="sarki-tablo-baslik">
            <div>#</div> <div></div>  <div>Şarkı Adı</div>
            <div>Süre</div>
            <div style="text-align: right;">Listeye Ekle</div>
        </div>
        <?php endif; ?>

        <div>
            <?php 
            // Eğer albümde şarkı varsa döngüye giriyoruz.
            if (mysqli_num_rows($result_sarkilar) > 0) {
                // Şarkılara sıra numarası vermek için bir sayaç başlatıyoruz.
                $sira_no = 1;
                
                // Her bir şarkı verisini veritabanından çekip döngüyü işletiyoruz.
                while ($sarki = mysqli_fetch_assoc($result_sarkilar)) {
                    
                    // --- Süre Hesaplama ---
                    // Saniye cinsinden gelen süreyi dakika ve saniyeye çeviriyoruz.
                    $dakika = floor($sarki['sure_saniye'] / 60);
                    $saniye = $sarki['sure_saniye'] % 60;
                    // Saniye kısmı tek haneliyse (örn: 5), başına 0 ekleyerek (05) düzenli görünmesini sağlıyoruz.
                    $formatli_sure = $dakika . ":" . str_pad($saniye, 2, "0", STR_PAD_LEFT);
                    
                    // Şarkının MP3 dosya yolunu güvenli hale getiriyoruz.
                    $ses_yolu = htmlspecialchars($sarki['sarki_yolu']);

                    // --- Her Bir Şarkı İçin CSS Satırı ---
                    // Bu div, tablodaki tek bir satırı temsil eder. İçindeki öğeler yatayda hizalanır.
                    echo "<div class='sarki-satiri'>";
                    
                    // 1. Sütun: Sıra Numarası
                    echo "<div class='sarki-no'>{$sira_no}</div>";
                    
                    // 2. Sütun: Oynat/Durdur Butonu ve Ses Dosyası (Audio)
                    if (!empty($ses_yolu)) {
                        echo "<div>";
                        // HTML5 Audio nesnesi. preload='none' ile sayfa açılır açılmaz tüm MP3'lerin indirilmesini engelliyor, veri tasarrufu sağlıyoruz.
                        echo "<audio id='audio_{$sarki['sarki_id']}' src='{$ses_yolu}' preload='none'></audio>";
                        // JavaScript fonksiyonunu ('sarkiOynatDurdur') tetikleyen tıklanabilir oynatma butonu.
                        echo "<button type='button' class='btn-oynat' id='btn_{$sarki['sarki_id']}' onclick='sarkiOynatDurdur(\"{$sarki['sarki_id']}\")' title='Oynat/Durdur'>▶</button>";
                        echo "</div>";
                    } else {
                        // Eğer MP3 dosyası sisteme yüklenmemişse kullanıcıya 'Yok' bilgisini gösteriyoruz.
                        echo "<div><span class='hata-mesaji'>Yok</span></div>";
                    }
                    
                    // 3. Sütun: Şarkı Adı
                    echo "<div class='sarki-adi'>" . htmlspecialchars($sarki['sarki_adi']) . "</div>";
                    
                    // 4. Sütun: Şarkı Süresi
                    echo "<div class='sarki-sure'>⏱ {$formatli_sure}</div>";
                    
                    // 5. Sütun: Playlist'e Ekleme Formu
                    echo "<div>";
                    // Bu form, şarkıyı kullanıcının seçtiği bir çalma listesine eklemeye yarar. 
                    echo "<form method='POST' action='' class='ekleme-formu'>";
                    
                    // Hangi şarkının ekleneceğini PHP'ye bildirmek için şarkı ID'sini gizli (hidden) bir input ile gönderiyoruz.
                    echo "<input type='hidden' name='sarki_id' value='{$sarki['sarki_id']}'>";
                    
                    // Kullanıcının listelerini içeren açılır menü. 'required' ile seçim yapmadan gönderilmesi engelleniyor.
                    echo "<select name='playlist_id' class='playlist-secim' required>";
                    echo "<option value=''>Liste Seç...</option>";
                    echo $kullanici_playlistleri; // Yukarıda PHP ile hazırladığımız <option> listesini buraya basıyoruz.
                    echo "</select>";
                    
                    // Formu onaylayan ekle butonu.
                    echo "<button type='submit' name='playliste_ekle' class='btn-ekle'>Ekle</button>";
                    
                    echo "</form>";
                    echo "</div>";

                    echo "</div>"; // sarki-satiri div kapanışı
                    
                    // Sıra numarasını bir sonraki şarkı için 1 arttırıyoruz.
                    $sira_no++;
                }
            } else {
                // Eğer albümde hiç şarkı yoksa bu bilgilendirme mesajı gösterilir.
                echo "<div class='bos-durum'>Sanatçı bu albüme henüz hiç şarkı eklememiş.</div>";
            }
            ?>
        </div>

    </div> <script>
        // O an hangi şarkının ve hangi butonun aktif olduğunu hafızada tutmak için iki değişken tanımlıyoruz.
        let aktifSes = null;
        let aktifButon = null;

        // Oynat butonuna basıldığında çalışan fonksiyon. İlgili şarkının ID'sini parametre olarak alır.
        function sarkiOynatDurdur(sarkiId) {
            
            // HTML'deki ilgili <audio> etiketini ve butonu buluyoruz.
            let audioNesnesi = document.getElementById('audio_' + sarkiId);
            let butonNesnesi = document.getElementById('btn_' + sarkiId);

            // DURUM 1: Kullanıcı o an çalan şarkının butonuna tekrar bastıysa (Duraklatma/Devam Etme işlemi)
            if (audioNesnesi === aktifSes) {
                // Şarkı duraklatılmış (paused) durumdaysa oynatmaya devam et.
                if (audioNesnesi.paused) {
                    audioNesnesi.play();
                    butonNesnesi.innerHTML = '⏸'; // Buton simgesini duraklat (Pause) yap.
                } else {
                    // Şarkı çalıyorsa duraklat.
                    audioNesnesi.pause();
                    butonNesnesi.innerHTML = '▶'; // Buton simgesini oynat (Play) yap.
                }
                // İşlemi burada kesiyoruz (aşağıdaki kodlara geçmemesi için).
                return;
            }

            // DURUM 2: Kullanıcı listeden başka bir şarkı çalmaya karar verdiyse
            // Eğer daha önceden çalan başka bir şarkı (aktifSes) varsa:
            if (aktifSes) {
                aktifSes.pause(); // Eski şarkıyı durdur.
                aktifSes.currentTime = 0; // Eski şarkıyı başa sar.
                if (aktifButon) aktifButon.innerHTML = '▶'; // Eski şarkının buton simgesini normale (Play) döndür.
            }

            // DURUM 3: Yeni seçilen şarkıyı oynat.
            audioNesnesi.play();
            butonNesnesi.innerHTML = '⏸'; // Butonunu Pause simgesi yap.
            
            // Yeni şarkıyı "o an çalan aktif şarkı" olarak hafızaya al.
            aktifSes = audioNesnesi;
            aktifButon = butonNesnesi;

            // Şarkı kendi kendine bitince (onended), buton simgesini normale döndürüp hafızayı temizliyoruz.
            audioNesnesi.onended = function() {
                butonNesnesi.innerHTML = '▶';
                aktifSes = null;
                aktifButon = null;
            };
        }
    </script>

</body>
</html>