<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require "dbcon.php";

if(!isset($_SESSION['user_id'])) {
    header("Location: kullanicigiris.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$playlist_id = isset($_GET['playlist_id']) ? intval($_GET['playlist_id']) : 0;
$status = "";
$message = "";

if ($playlist_id === 0) {
    die("<h2 style='text-align:center; color:red; margin-top:50px;'>Geçersiz Playlist! Lütfen geri dönün.</h2>");
}

// 1. KULLANICI BİLGİLERİNİ ÇEK (Navbar İçin)

$kullanici_sql = "SELECT kullanici_adi, profil_fotografi FROM kullanicilar WHERE kullanici_id = $user_id";
$kullanici_result = mysqli_query($conn, $kullanici_sql);
$kullanici_bilgi = mysqli_fetch_assoc($kullanici_result);

$aktif_kullanici_adi = htmlspecialchars($kullanici_bilgi['kullanici_adi']);
$profil_foto = !empty($kullanici_bilgi['profil_fotografi']) ? $kullanici_bilgi['profil_fotografi'] : 'default_avatar.png'; 
$profil_foto_yolu = "uploads/profil/" . htmlspecialchars($profil_foto);

// 2. POST İŞLEMLERİ (SİLME, GÜNCELLEME, ŞARKI ÇIKARMA)

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- A. ŞARKI ÇIKARMA İŞLEMİ ---
    if (isset($_POST['islem']) && $_POST['islem'] == 'sarki_cikar') {
        $cikarilacak_sarki_id = (int)$_POST['sarki_id'];
        $sql_cikar = "DELETE FROM playlist_sarki WHERE playlist_id = ? AND sarki_id = ?";
        $stmt_cikar = $conn->prepare($sql_cikar);
        if ($stmt_cikar) {
            $stmt_cikar->bind_param("ii", $playlist_id, $cikarilacak_sarki_id);
            if ($stmt_cikar->execute()) {
                $status = "success";
                $message = "Şarkı başarıyla listeden çıkarıldı.";
            } else {
                $status = "error";
                $message = "Şarkı çıkarılırken bir hata oluştu.";
            }
            $stmt_cikar->close();
        }
    }

    // --- B. PLAYLİST SİLME İŞLEMİ ---
    elseif (isset($_POST['islem']) && $_POST['islem'] == 'sil') {
        $stmt = $conn->prepare("DELETE FROM playlistler WHERE playlist_id = ? AND kullanici_id = ?");
        $stmt->bind_param("ii", $playlist_id, $user_id);
        if($stmt->execute()) {
            $_SESSION['basari_mesaji'] = "Playlist başarıyla silindi.";
            header("Location: dashboard.php");
            exit();
        } else {
            $status = "error";
            $message = "Silme işlemi sırasında bir hata oluştu.";
        }
    }
    
    // --- C. PLAYLİST GÜNCELLEME İŞLEMİ ---
    elseif (isset($_POST['islem']) && $_POST['islem'] == 'guncelle') {
        $yeni_ad = trim($_POST['playlist_adi']);
        $yeni_gizlilik = $_POST['gizlilik_durumu'];
        
        if (!empty($yeni_ad)) {
            $stmt = $conn->prepare("UPDATE playlistler SET playlist_adi = ?, gizlilik_durumu = ? WHERE playlist_id = ? AND kullanici_id = ?");
            $stmt->bind_param("ssii", $yeni_ad, $yeni_gizlilik, $playlist_id, $user_id);
            $stmt->execute();
        }

        if (isset($_FILES['kapak_foto']) && $_FILES['kapak_foto']['error'] == 0) {
            $izin_verilenler = ['jpg', 'jpeg', 'png', 'webp'];
            $uzanti = strtolower(pathinfo($_FILES['kapak_foto']['name'], PATHINFO_EXTENSION));
            if (in_array($uzanti, $izin_verilenler)) {
                $yeni_kapak_adi = "pl_" . $playlist_id . "_" . time() . "." . $uzanti;
                $hedef = "uploads/" . $yeni_kapak_adi;
                if (move_uploaded_file($_FILES['kapak_foto']['tmp_name'], $hedef)) {
                    $stmt = $conn->prepare("UPDATE playlistler SET kapak_fotografi = ? WHERE playlist_id = ? AND kullanici_id = ?");
                    $stmt->bind_param("sii", $yeni_kapak_adi, $playlist_id, $user_id);
                    $stmt->execute();
                }
            } else {
                $status = "error";
                $message = "Sadece resim dosyaları yükleyebilirsiniz!";
            }
        }
        
        if($status !== "error"){
            $status = "success";
            $message = "Playlist başarıyla güncellendi.";
        }
    }
}

// 3. PLAYLİST BİLGİLERİNİ ÇEKME

$stmt = $conn->prepare("SELECT * FROM playlistler WHERE playlist_id = ?");
$stmt->bind_param("i", $playlist_id);
$stmt->execute();
$playlist = $stmt->get_result()->fetch_assoc();

if(!$playlist) {
    header("Location: dashboard.php");
    exit();
}

$sahip_mi = ($playlist['kullanici_id'] == $user_id);
$pl_kapak = !empty($playlist['kapak_fotografi']) ? $playlist['kapak_fotografi'] : 'default.png';
$pl_foto_yolu = "uploads/" . htmlspecialchars($pl_kapak);


// 4. ŞARKILARI, ALBÜMÜ VE SANATÇIYI BİRLİKTE ÇEKME
$sql_sarkilar = "
    SELECT s.sarki_id, s.sarki_adi, s.sure_saniye, s.sarki_yolu,
           a.album_id, a.album_adi, 
           sn.sanatci_id, sn.sanatci_adi 
    FROM sarkilar s
    INNER JOIN playlist_sarki ps ON s.sarki_id = ps.sarki_id
    LEFT JOIN albumler a ON s.album_id = a.album_id
    LEFT JOIN sanatcilar sn ON a.sanatci_id = sn.sanatci_id
    WHERE ps.playlist_id = $playlist_id
";
$result_sarkilar = mysqli_query($conn, $sql_sarkilar);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($playlist['playlist_adi']); ?> | Müzik Kulübü</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="pldetaystil.css">
     <link rel="stylesheet" href="kullaniciortakstil.css">
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?php echo $message; ?>', confirmButtonColor: '#025b02', background: '#cec0a4', color: '#1c1a17', heightAuto: false }); });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'error', title: 'Hata!', text: '<?php echo $message; ?>', confirmButtonColor: '#740101', background: '#cec0a4', color: '#1c1a17', heightAuto: false }); });
        </script>
    <?php endif; ?>

    <nav class="navbar">
        <a href="dashboard.php" class="logo-isim">Müzik<span>Kulübü</span></a>
        
        <div class="sag-menu">
            <a href="dashboard.php" class="btn-geri">← Geri Dön</a>
            
            <a href="index.php" class="cikis-btn">Çıkış Yap</a>
            <a href="profil.php" class="kullanici-profil">
                <span class="kullanici-adi"><?php echo $aktif_kullanici_adi; ?></span>
                <img src="<?php echo $profil_foto_yolu; ?>" alt="Profil" class="profil-foto">
            </a>
        </div>
    </nav>

    <div class="sayfa-icerik">

        <div class="playlist-baslik-alani">
            <img src="<?php echo $pl_foto_yolu; ?>" alt="Kapak" class="pl-kapak-buyuk">
            
            <div class="pl-bilgi-metni">
                <span class="pl-tur-etiket">Çalma Listesi</span>
                <h1 class="pl-isim"><?php echo htmlspecialchars($playlist['playlist_adi']); ?></h1>
                
                <div class="pl-ek-bilgi">
                    <span>Oluşturan: <?php echo $aktif_kullanici_adi; ?></span>
                    <span>•</span>
                    <span>Durum: <?php echo ucfirst(htmlspecialchars($playlist['gizlilik_durumu'])); ?></span>
                </div>

                <?php if($sahip_mi): ?>
                    <button class="btn-duzenle" id="duzenleBtn">✎ Düzenle</button>
                <?php endif; ?>
            </div>
        </div>

        <h3 class="sarkilar-baslik">Şarkılar</h3>
        
        <?php if (mysqli_num_rows($result_sarkilar) > 0): ?>
        <div class="sarki-tablo-baslik">
            <div>#</div>
            <div></div> <div>Şarkı Adı</div>
            <div>Sanatçı</div>
            <div>Albüm</div>
            <div>Süre</div>
            <div></div>
        </div>
        <?php endif; ?>

        <div>
            <?php 
            if (mysqli_num_rows($result_sarkilar) > 0) {
                $sira_no = 1;
                while ($sarki = mysqli_fetch_assoc($result_sarkilar)) {
                    $dakika = floor($sarki['sure_saniye'] / 60);
                    $saniye = $sarki['sure_saniye'] % 60;
                    $formatli_sure = $dakika . ":" . str_pad($saniye, 2, "0", STR_PAD_LEFT);

                    $sanatci_adi = !empty($sarki['sanatci_adi']) ? htmlspecialchars($sarki['sanatci_adi']) : "Bilinmeyen Sanatçı";
                    $sanatci_id  = !empty($sarki['sanatci_id']) ? $sarki['sanatci_id'] : 0;
                    
                    $album_adi   = !empty($sarki['album_adi']) ? htmlspecialchars($sarki['album_adi']) : "Tekli Albüm";
                    $album_id    = !empty($sarki['album_id']) ? $sarki['album_id'] : 0;
                    
                    // Şarkı dosya yolunu alıyoruz
                    $sarki_yolu = !empty($sarki['sarki_yolu']) ? htmlspecialchars($sarki['sarki_yolu']) : '';

                    echo "<div class='sarki-satiri'>";
                    
                    echo "<div class='sarki-no'>{$sira_no}</div>";
                    
                    // YENİ: Oynat Tuşu
                    if(!empty($sarki_yolu)) {
                        echo "<div><button class='btn-oynat' onclick='oynatDurdur(\"{$sarki_yolu}\", this)' title='Oynat / Durdur'>▶</button></div>";
                    } else {
                        echo "<div><span style='color:red; font-size:10px;'>Yok</span></div>";
                    }
                    
                    echo "<div class='sarki-adi'>" . htmlspecialchars($sarki['sarki_adi']) . "</div>";
                    
                    echo "<div><a href='sanatcidetay.php?sanatci_id={$sanatci_id}' class='sarki-link'>{$sanatci_adi}</a></div>";                    
                    echo "<div><a href='albumsarki.php?album_id={$album_id}' class='sarki-link'>{$album_adi}</a></div>";
                    
                    echo "<div class='sarki-sure'>⏱ {$formatli_sure}</div>";
                    
                    if($sahip_mi) {
                        echo "<div>";
                        echo "<form id='sarkiSilForm_{$sarki['sarki_id']}' method='post' action='' style='margin:0;'>";
                        echo "<input type='hidden' name='islem' value='sarki_cikar'>";
                        echo "<input type='hidden' name='sarki_id' value='" . $sarki['sarki_id'] . "'>";
                        echo "<button type='button' class='btn-sarki-kaldir' onclick='sarkiKaldir({$sarki['sarki_id']})'>Kaldır</button>";
                        echo "</form>";
                        echo "</div>";
                    } else {
                        echo "<div></div>"; 
                    }

                    echo "</div>";
                    $sira_no++;
                }
            } else {
                echo "<div class='bos-durum'>Bu playlist'te henüz hiç şarkı yok. Albümlerden şarkı ekleyebilirsiniz.</div>";
            }
            ?>
        </div>

    </div>

    <?php if($sahip_mi): ?>
    <div id="duzenleModal" class="modal-arkaplan">
        <div class="modal-kutu">
            <span class="kapat-btn" id="modalKapat">&times;</span>
            <h2 style="margin-top:0; color: var(--hardal-sarisi);">Playlisti Düzenle</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="islem" value="guncelle">
                <div class="form-grup">
                    <label>Playlist Adı</label>
                    <input type="text" name="playlist_adi" value="<?php echo htmlspecialchars($playlist['playlist_adi']); ?>" required>
                </div>
                <div class="form-grup">
                    <label>Gizlilik Durumu</label>
                    <select name="gizlilik_durumu">
                        <option value="acik" <?php if($playlist['gizlilik_durumu'] == 'acik') echo 'selected'; ?>>Herkese Açık</option>
                        <option value="gizli" <?php if($playlist['gizlilik_durumu'] == 'gizli') echo 'selected'; ?>>Gizli</option>
                    </select>
                </div>
                <div class="form-grup">
                    <label>Yeni Kapak Fotoğrafı (Opsiyonel)</label>
                    <input type="file" name="kapak_foto" accept="image/*">
                </div>
                <button type="submit" class="btn-kaydet">Değişiklikleri Kaydet</button>
            </form>

            <hr style="border: 0; border-top: 1px solid rgba(206,192,164,0.2); margin: 20px 0;">

            <form id="silForm" action="" method="POST">
                <input type="hidden" name="islem" value="sil">
                <button type="button" class="btn-sil" onclick="playlistSil()">🗑 Playlisti Sil</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById("duzenleModal");
        const btn = document.getElementById("duzenleBtn");
        const span = document.getElementById("modalKapat");

        if(btn) { btn.onclick = function() { modal.style.display = "flex"; } }
        if(span) { span.onclick = function() { modal.style.display = "none"; } }
        window.onclick = function(event) { if (event.target == modal) { modal.style.display = "none"; } }

        function playlistSil() {
            Swal.fire({
                title: 'Emin misiniz?', text: "Bu çalma listesi tamamen silinecek!", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#740101', cancelButtonColor: '#025b02',
                confirmButtonText: 'Evet, Sil!', cancelButtonText: 'İptal', background: '#cec0a4', color: '#1c1a17', heightAuto: false
            }).then((result) => {
                if (result.isConfirmed) { document.getElementById('silForm').submit(); }
            })
        }

        function sarkiKaldir(sarkiId) {
            Swal.fire({
                title: 'Şarkı Kaldırılsın mı?', text: "Bu şarkı çalma listenizden çıkarılacaktır.", icon: 'question',
                showCancelButton: true, confirmButtonColor: '#740101', cancelButtonColor: '#025b02',
                confirmButtonText: 'Kaldır', cancelButtonText: 'İptal', background: '#cec0a4', color: '#1c1a17', heightAuto: false
            }).then((result) => {
                if (result.isConfirmed) { document.getElementById('sarkiSilForm_' + sarkiId).submit(); }
            })
        }
    </script>
    <?php endif; ?>

    <script>
        // Arka planda çalışacak HTML5 Audio objesi
        let aktifSes = new Audio();
        let aktifButon = null;

        function oynatDurdur(dosyaYolu, buton) {
            // Eğer butona basıldığında müzik ZATEN çalıyorsa ve aynı şarkıysa DURDUR
            if (aktifSes.src.includes(dosyaYolu) && !aktifSes.paused) {
                aktifSes.pause();
                buton.innerHTML = '▶'; // İkonu tekrar Play yap
            } 
            else {
                // Eğer başka bir şarkı çalıyorsa eski butonun ikonunu sıfırla
                if (aktifButon && aktifButon !== buton) {
                    aktifButon.innerHTML = '▶';
                }
                
                // Şarkı kaynağını değiştir ve OYNAT
                if (!aktifSes.src.includes(dosyaYolu)) {
                    aktifSes.src = dosyaYolu;
                }
                
                aktifSes.play();
                buton.innerHTML = '⏸'; // Çaldığını belli etmek için Pause yap
                aktifButon = buton;
            }
        }

        // Şarkı bittiğinde ikonu otomatik sıfırla
        aktifSes.onended = function() {
            if (aktifButon) {
                aktifButon.innerHTML = '▶';
            }
        };
    </script>

</body>
</html>