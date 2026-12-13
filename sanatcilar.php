<?php
// --- 1. OTURUM VE HATA YÖNETİMİ ---

// Eğer mevcut bir oturum yoksa yeni bir oturum başlatıyoruz. Bu, oturumların çakışmasını veya hata vermesini önler.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Geliştirme sürecinde olası hataları (Notice, Warning, Fatal Error) ekranda görebilmek için hata raporlamayı aktif ediyoruz.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Veritabanına bağlantı sağlamak için `dbcon.php` dosyasını dahil ediyoruz.
require "dbcon.php";

// --- 2. YETKİ KONTROLÜ ---
// Sisteme sadece giriş yapmış ve rolü 'admin' olan kişilerin erişebilmesini sağlıyoruz.
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    // Şart sağlanmıyorsa (normal kullanıcıysa) ziyaretçi sayfasına yönlendir.
    header("Location: index.php");
    exit(); // Kodun geri kalanını okumasını engelle.
}

// Navbar'da göstermek üzere adminin adını alıyoruz, XSS'e karşı temizliyoruz. Tanımlı değilse 'Yönetici' yazdırıyoruz.
$admin_adi = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Yönetici';

// İşlem sonuçlarını ve ekrana basılacak uyarı mesajlarını tutacak boş değişkenler hazırlıyoruz.
$status = "";
$message = "";

// --- 3. ÇIKIŞ YAPMA MANTIĞI ---
// Kullanıcı sağ üstten Çıkış Yap butonuna basıp 'cikis1' formunu tetiklediyse:
if (isset($_POST['cikis1'])) {
    $_SESSION = array(); // Oturumdaki tüm verileri temizle
    session_destroy(); // Oturumu sonlandır
    header("Location: index.php"); // Ana sayfaya gönder
    exit();
}

// --- 4. POST İŞLEMLERİ (SİLME VE GÜNCELLEME) ---
// Sayfaya herhangi bir form gönderildiyse bu bloğa girer.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // ------------------------------------
    // 4A. SANATÇI SİLME İŞLEMİ
    // ------------------------------------
    // Gönderilen formdaki gizli 'islem' inputu 'sanatci_sil' ise:
    if (isset($_POST['islem']) && $_POST['islem'] == 'sanatci_sil') {
        
        // Silinecek sanatçının ID'sini güvenlik amacıyla Integer'a (Tam sayı) çeviriyoruz.
        $silinecek_id = (int)$_POST['sanatci_id'];
        
        // Güvenli Silme (Prepared Statement) taslağını hazırlıyoruz.
        $sil_sql = "DELETE FROM sanatcilar WHERE sanatci_id = ?";
        if ($stmt = mysqli_prepare($conn, $sil_sql)) {
            // Soru işaretinin yerine Integer ('i') formatında ID'yi bağlıyoruz.
            mysqli_stmt_bind_param($stmt, "i", $silinecek_id);
            
            // Komutu çalıştırıyoruz.
            if (mysqli_stmt_execute($stmt)) {
                $status = "success";
                $message = "Sanatçı başarıyla silindi.";
            } else {
                // Eğer sanatçının sistemde albümleri varsa, veritabanı (Foreign Key kuralları gereği) silmeye izin vermez, bu hata tetiklenir.
                $status = "error";
                $message = "Sanatçı silinemedi. (Bu sanatçıya ait albümler olabilir, önce onları silmelisiniz).";
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    // ------------------------------------
    // 4B. SANATÇI DÜZENLEME (GÜNCELLEME) İŞLEMİ
    // ------------------------------------
    // Gönderilen formdaki gizli 'islem' inputu 'sanatci_duzenle' ise (Modal formundan geldiyse):
    elseif (isset($_POST['islem']) && $_POST['islem'] == 'sanatci_duzenle') {
        
        // Formdan gelen verileri alıyoruz. ID'yi sayıya çeviriyor, metinlerdeki fazlalık boşlukları kırpıyoruz (trim).
        $guncellenecek_id = (int)$_POST['sanatci_id'];
        $yeni_ad = trim($_POST['sanatci_adi']);
        $yeni_biyo = trim($_POST['biyografi']);
        
        // Sadece sanatçı adı boş bırakılmadıysa işlemlere başla:
        if(!empty($yeni_ad)) {
            
            // Eğer fotoğraf güncellenmezse SQL sorgusunun sonuna eklenecek kısım boş ("") kalmalı.
            $foto_sql_ek = ""; 
            
            // İleride bind_param yaparken kullanacağımız veri türlerini ('ss' -> String String) tutan değişken.
            $param_tipleri = "ss"; 
            
            // Veritabanına gidecek verileri bir diziye koyuyoruz. Şimdilik [Ad, Biyografi] var.
            $param_degerleri = [$yeni_ad, $yeni_biyo];
            
            // FOTOĞRAF YÜKLEME KONTROLÜ
            // Kullanıcı forma yeni bir dosya eklediyse ve yüklemede hata çıkmadıysa:
            if (isset($_FILES['sanatci_fotograf']) && $_FILES['sanatci_fotograf']['error'] === UPLOAD_ERR_OK) {
                
                // Resmin kaydedileceği ana dizin.
                $upload_dir = "uploads/";
                if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

                $dosya_adi = basename($_FILES["sanatci_fotograf"]["name"]);
                // Dosyanın uzantısını al ve küçük harfe çevir (Örn: .JPG -> .jpg).
                $dosya_uzantisi = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
                
                // Aynı isimli dosyalar birbirini ezmesin diye rastgele bir isim üret ('sanatci_5f1a...jpg').
                $yeni_dosya_adi = uniqid("sanatci_") . "." . $dosya_uzantisi;
                $hedef_dosya = $upload_dir . $yeni_dosya_adi;

                // İzin verilen resim formatları listesi.
                $izin_verilenler = array("jpg", "jpeg", "png", "gif", "webp");

                // Eğer yüklenen dosyanın uzantısı listemizde varsa:
                if (in_array($dosya_uzantisi, $izin_verilenler)) {
                    // Geçici dosyayı asıl hedef klasöre kopyala.
                    if (move_uploaded_file($_FILES["sanatci_fotograf"]["tmp_name"], $hedef_dosya)) {
                        
                        // Kopyalama başarılı olduysa, Update (Güncelleme) SQL sorgusunun içine eklenecek parçayı hazırlıyoruz.
                        $foto_sql_ek = ", sanatci_yolu = ?"; 
                        // Veri türlerine bir String ('s') daha ekliyoruz ('sss' oluyor).
                        $param_tipleri .= "s";
                        // Bağlanacak veriler dizisine yüklediğimiz fotoğrafın adını da ekliyoruz.
                        $param_degerleri[] = $hedef_dosya;
                        
                    } else {
                        $status = "error";
                        $message = "Fotoğraf yüklenirken sistemsel bir hata oluştu.";
                    }
                } else {
                    $status = "error";
                    $message = "Sadece JPG, JPEG, PNG, GIF ve WEBP formatında görsel yükleyebilirsiniz.";
                }
            }

            // GÜNCELLEMEYİ UYGULAMA
            // Fotoğraf yüklemesinde herhangi bir hata çıkmadıysa ana güncellemeyi yap:
            if ($status !== "error") {
                
                // SQL Taslağı: {$foto_sql_ek} kısmı, resim yüklenmişse ", sanatci_yolu = ?" olur, yüklenmemişse boş kalır.
                $guncelle_sql = "UPDATE sanatcilar SET sanatci_adi = ?, biyografi = ? {$foto_sql_ek} WHERE sanatci_id = ?";
                
                // En sona ID'yi (Integer) bağlayacağımız için tür listesine 'i' ekliyoruz. ('ssi' veya 'sssi' olur).
                $param_tipleri .= "i";
                // Değerler dizisinin sonuna güncellenecek ID'yi ekliyoruz.
                $param_degerleri[] = $guncellenecek_id;
                
                if ($stmt = mysqli_prepare($conn, $guncelle_sql)) {
                    
                    // Çok Önemli: ...$param_degerleri spread operatörüdür. 
                    // Dizinin içindeki elemanları paketinden çıkartıp fonksiyonun içine tek tek değişkenmiş gibi yerleştirir.
                    mysqli_stmt_bind_param($stmt, $param_tipleri, ...$param_degerleri);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $status = "success";
                        $message = "Sanatçı bilgileri başarıyla güncellendi.";
                    } else {
                        $status = "error";
                        $message = "Güncelleme sırasında bir hata oluştu.";
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $status = "error";
            $message = "Sanatçı adı boş bırakılamaz.";
        }
    }
}

// --- 5. GET İŞLEMİ (ARAMA YAPMA VE SANATÇILARI LİSTELEME) ---

// URL'de '?arama=Tarkan' gibi bir parametre varsa onu al ve boşluklarını kırp. Yoksa boş bırak ('').
$arama_metni = isset($_GET['arama']) ? trim($_GET['arama']) : '';

if (!empty($arama_metni)) {
    // ARAMA YAPILDIYSA: LIKE komutu ile arama metnini içeren sanatçıları (eskiden yeniye) getiriyoruz.
    $sql = "SELECT sanatci_id, sanatci_adi, biyografi, eklenme_tarihi FROM sanatcilar WHERE sanatci_adi LIKE ? ORDER BY eklenme_tarihi DESC";
    $stmt = $conn->prepare($sql);
    
    // LIKE komutu için aranan kelimenin başına ve sonuna % işareti koyuyoruz (Örn: %Tarkan% -> İçinde Tarkan geçenleri bulur).
    $like_arama = "%" . $arama_metni . "%";
    $stmt->bind_param("s", $like_arama);
    $stmt->execute();
    $result = $stmt->get_result(); // Sonuçları değişkene al
} else {
    // ARAMA YAPILMADIYSA: Sistemdeki tüm sanatçıları getir.
    $sql = "SELECT sanatci_id, sanatci_adi, biyografi, eklenme_tarihi FROM sanatcilar ORDER BY eklenme_tarihi DESC";
    $result = mysqli_query($conn, $sql);
}

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sanatçılar | Yönetici Paneli</title>
    <link rel="stylesheet" href="sanatcilarstil.css">
    <link rel="stylesheet" href="adminortakstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            <h1 class="sayfa-baslik">Kayıtlı Sanatçılar</h1>
            
            <form action="" method="GET" class="arama-formu">
                <input type="text" name="arama" class="arama-input" placeholder="Sanatçı adı ara..." value="<?php echo htmlspecialchars($arama_metni); ?>">
                <button type="submit" class="btn-ara"> Ara</button>
            </form>

            <a href="sanatciekle.php" class="btn-ekle">+ Yeni Sanatçı</a>
        </div>

        <div class="tablo-kapsayici">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th style="width: 250px;">Sanatçı Adı</th>
                        <th>Biyografi</th>
                        <th style="width: 150px;">Kayıt Tarihi</th>
                        <th style="width: 180px;">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Eğer veritabanından en az 1 satır (sanatçı) geldiyse:
                    if (mysqli_num_rows($result) > 0) {
                        
                        // Sanatçıları tek tek döngüye al
                        while ($row = mysqli_fetch_assoc($result)) {
                            // XSS'e karşı temizle
                            $s_id = htmlspecialchars($row['sanatci_id']);
                            $s_ad = htmlspecialchars($row['sanatci_adi']);
                            
                            // Biyografi boşsa "Belirtilmemiş" yaz.
                            $s_biyo_tam = !empty($row['biyografi']) ? htmlspecialchars($row['biyografi']) : "";
                            $s_biyo_kisa = !empty($row['biyografi']) ? htmlspecialchars($row['biyografi']) : "<em>Belirtilmemiş</em>";
                            
                            // Veritabanından gelen İngilizce formatlı tarihi (Y-m-d) Türk formatına (Gün.Ay.Yıl Saat:Dakika) çeviriyoruz.
                            $tarih = date("d.m.Y H:i", strtotime($row['eklenme_tarihi']));
                            
                            echo "<tr>";
                            echo "<td><strong>#{$s_id}</strong></td>";
                            echo "<td><strong>{$s_ad}</strong></td>";
                            // title özelliği sayesinde kullanıcı farenin imlecini kısa biyografinin üzerinde bekletirse tam biyografiyi görür.
                            echo "<td class='biyo-metni' title='{$s_biyo_tam}'>{$s_biyo_kisa}</td>";
                            echo "<td><span style='font-size:13px; color:#888;'>{$tarih}</span></td>";
                            
                            // İŞLEM BUTONLARI (Düzenle ve Sil)
                            
                            // ENT_QUOTES: Eğer sanatçı adında kesme işareti varsa (Örn: O'Connor), bu işaret HTML yapısını (data-ad='O'Connor') bozar. 
                            // ENT_QUOTES bu tırnakları zararsız HTML kodlarına (&#039;) çevirir ve sistemi kilitlenmekten korur.
                            $guvenli_ad = htmlspecialchars($row['sanatci_adi'], ENT_QUOTES);
                            $guvenli_biyo = htmlspecialchars($row['biyografi'], ENT_QUOTES);

                            echo "<td>
                                <div class='aksiyon-alani'>
                                    <button class='btn-duzenle' data-id='{$s_id}' data-ad='{$guvenli_ad}' data-biyo='{$guvenli_biyo}' onclick='modalAc(this)'>✎ Düzenle</button>
                                    
                                    <form id='silForm_{$s_id}' method='POST' action='' style='margin:0;'>
                                        <input type='hidden' name='islem' value='sanatci_sil'>
                                        <input type='hidden' name='sanatci_id' value='{$s_id}'>
                                        <button type='button' class='btn-sil' onclick='sanatciSil({$s_id})'>🗑 Sil</button>
                                    </form>
                                </div>
                            </td>";
                            echo "</tr>";
                        }
                    } else {
                        // Arama yapıldıysa veya sistem boşsa çıkan uyarı. (colspan='5' ile 5 sütunu da birleştirir)
                        echo "<tr><td colspan='5' style='text-align:center; padding:30px; color:#888; font-style:italic;'>Aramanıza veya sisteme uygun sanatçı bulunamadı.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

    </div>

    <div id="duzenleModal" class="modal-arkaplan">
        <div class="modal-kutu">
            <span class="kapat-btn" onclick="modalKapat()">&times;</span>
            <h2 style="margin-top:0; color:var(--classic-text); font-family:'Georgia', serif;">Sanatçıyı Düzenle</h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="islem" value="sanatci_duzenle">
                
                <input type="hidden" name="sanatci_id" id="modal_sanatci_id" value="">
                
                <div class="form-grup">
                    <label>Sanatçı Adı</label>
                    <input type="text" name="sanatci_adi" id="modal_sanatci_adi" required>
                </div>

                <div class="form-grup">
                    <label>Biyografi</label>
                    <textarea name="biyografi" id="modal_biyografi" rows="5" placeholder="Sanatçı hakkında bilgiler..."></textarea>
                </div>
                <div class="form-grup">
                    <label>Sanatçı Fotoğrafı (Değiştirmek istemiyorsanız boş bırakın)</label>
                    <input type="file" name="sanatci_fotograf" accept="image/*" style="font-size: 14px; padding: 5px 0; color: var(--classic-text); cursor: pointer;">
                </div>

                <button type="submit" class="btn-kaydet">Değişiklikleri Kaydet</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('duzenleModal');

        // Düzenle Butonuna Tıklandığında:
        function modalAc(buton) {
            // 'buton' parametresi, üzerine tıklanan elementi (DÜZENLE butonunu) temsil eder.
            // Butonun üzerinde 'data-id', 'data-ad' olarak sakladığımız verileri alıp, Modaldaki inputların içine yerleştiririz.
            // Bu sayede modal açıldığında form dolu gelir.
            document.getElementById('modal_sanatci_id').value = buton.getAttribute('data-id');
            document.getElementById('modal_sanatci_adi').value = buton.getAttribute('data-ad');
            document.getElementById('modal_biyografi').value = buton.getAttribute('data-biyo');
            
            // Gizli olan Modalı görünür (flex) yap.
            modal.style.display = 'flex';
        }

        // Kapat (X) tuşuna tıklandığında:
        function modalKapat() {
            modal.style.display = 'none';
        }

        // Kullanıcı formun dışındaki siyah (arkaplan) alana tıklarsa da formu kapat.
        window.onclick = function(event) {
            if (event.target == modal) { modalKapat(); }
        }

        // Sil Butonuna Tıklandığında:
        function sanatciSil(id) {
            Swal.fire({
                title: 'Emin misiniz?',
                text: "Bu sanatçıyı silmek üzeresiniz. İşlem geri alınamaz!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C62828',
                cancelButtonColor: '#666666',
                confirmButtonText: 'Evet, Sil!',
                cancelButtonText: 'İptal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Kullanıcı Evet derse, silinmek istenen Sanatçının gizli formunu bul ve submit et (PHP'ye yolla).
                    document.getElementById('silForm_' + id).submit();
                }
            })
        }
    </script>

</body>
</html>




<?php
// Sayfanın en sonunda, eğer bir veritabanı sorgu sonucu ($result) bellekte (RAM) hala duruyorsa onu serbest bırak.
// (Performans optimizasyonu)
if(isset($result) && $result instanceof mysqli_result) {
    mysqli_free_result($result);
}
// Veritabanı bağlantısını güvenlice kapat.
mysqli_close($conn);
?>