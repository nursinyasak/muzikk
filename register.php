<?php
// PHP bloğunu başlatıyoruz. Sunucu taraflı işlemler (veritabanı, güvenlik vs.) burada çalışacak.

// 'dbcon.php' dosyasını bu sayfaya çağırıyoruz. Bu dosya veritabanına bağlanmamızı sağlayan $conn değişkenini içerir.
require "dbcon.php";

// Veritabanı bağlantısının başarılı olup olmadığını kontrol ediyoruz.
if (!$conn) {
    // Eğer bağlantı başarısızsa (hata varsa), 'die' komutu ile sayfanın çalışmasını durdurur ve hata mesajını ekrana yazar.
    die("Bağlantı hatası: " . mysqli_connect_error());
}

// İşlem sonucunu (başarılı/başarısız) tutmak için boş bir $status değişkeni oluşturuyoruz. (Aşağıda SweetAlert için kullanılacak)
$status = "";
// Kullanıcıya gösterilecek hata veya başarı mesajını tutmak için boş bir $message değişkeni oluşturuyoruz.
$message = "";

// Sayfaya gelen isteğin bir form gönderimi (POST metodu) olup olmadığını kontrol ediyoruz. 
// Sadece butona basıldığında içerideki kodların çalışmasını sağlar.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Formdan gelen 'username' (kullanıcı adı) verisini alıyoruz.
    // filter_input ve FILTER_SANITIZE_SPECIAL_CHARS kullanarak kullanıcının girdiği zararlı HTML/JS kodlarını etkisiz hale getiriyoruz (XSS Koruması).
    $user_input = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS);
    
    // Formdan gelen 'email' verisini alıyoruz. FILTER_SANITIZE_EMAIL ile içindeki geçersiz veya zararlı karakterleri temizliyoruz.
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    
    // Formdan gelen 'password' (şifre) verisini alıyoruz. Eğer boş gelirse '??' operatörü sayesinde hata vermesini önleyip boş bir metin ('') atıyoruz.
    $password= $_POST['password'] ?? '';
    
    // Kayıt olan herkesin sistemdeki rolü varsayılan olarak "kullanici" olacağı için bu değeri sabit bir değişkene atıyoruz.
    $role = "kullanici";

    // 1. KONTROL: Kullanıcı adı, email veya şifre alanlarından herhangi biri boş bırakılmış mı diye kontrol ediyoruz.
    if (empty($user_input) || empty($email) || empty($password)) {
        // Eğer boş alan varsa durumu 'error' (hata) olarak belirliyoruz.
        $status = "error";
        // Kullanıcıya gösterilecek hata mesajını hazırlıyoruz.
        $message = "Lütfen tüm alanları doldurun.";
        
    // 2. KONTROL: Girilen e-posta adresinin gerçekten doğru bir e-posta formatında (örn: a@b.com) olup olmadığını kontrol ediyoruz.
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Format hatalıysa durumu 'error' yapıyoruz.
        $status = "error";
        // E-posta formatı hata mesajını hazırlıyoruz.
        $message = "Geçersiz email formatı.";
        
    // 3. İŞLEM: Eğer hiçbir hata yoksa (alanlar doluysa ve email geçerliyse) kayıt işlemine başlıyoruz.
    } else {
        // Parolayı hashle: Kullanıcının girdiği şifreyi (örneğin "1234") veritabanında açıkça görünmemesi için karmaşık bir şifreleme algoritmasıyla (Bcrypt) gizliyoruz.
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // SQL Injection (veritabanı saldırısı) riskine karşı Prepared Statement (Hazırlanmış İfade) kullanıyoruz.
        // Verileri doğrudan SQL'e yazmak yerine '?' (soru işareti) koyarak taslak bir sorgu oluşturuyoruz.
        $stmt = $conn->prepare("INSERT INTO kullanicilar (kullanici_adi, email, sifre, rol) VALUES (?, ?, ?, ?)");
        
        // Soru işaretlerinin yerine gelecek verileri ve tiplerini bağlıyoruz.
        // "ssss" -> 4 tane String (metin) veri göndereceğimizi belirtiyor. Sırasıyla değişkenleri yerleştiriyoruz.
        $stmt->bind_param("ssss", $user_input, $email, $hashedPassword, $role);/*bindparam ile vereceğimiz veriler soru işaretlerinin yerine geçer */

        // Taslak sorguyu çalıştırıyoruz (execute). Eğer başarıyla veritabanına kayıt eklendiyse:
        if ($stmt->execute()) {
            // Durumu 'success' (başarılı) yapıyoruz.
            $status = "success";
            // Başarı mesajını hazırlıyoruz.
            $message = "Başarıyla kayıt olundu! Giriş sayfasına yönlendiriliyorsunuz.";
            
        // Eğer veritabanına kaydederken teknik bir hata oluşursa:
        } else {
            // Durumu 'error' yapıyoruz.
            $status = "error";
            // Sistemin fırlattığı gerçek veritabanı hatasını ($stmt->error) mesajın sonuna ekliyoruz.
            $message = "Hata oluştu: " . $stmt->error;
        }

        // Güvenlik ve performans için hazırladığımız SQL bağlantı işlemini kapatıyoruz.
        $stmt->close();
    }
}
// PHP bloğunu kapatıyoruz. Bundan sonrası kullanıcının göreceği HTML tasarımıdır.
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol | Caz & Müzik Kulübü</title>
    <link rel="stylesheet" href="registerstil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</head>
<body>
    
    <?php if ($status === "success"): ?>
        <script>
            // HTML sayfasının tamamen yüklenmesini bekler, yüklendikten sonra içindeki kodu çalıştırır.
            document.addEventListener('DOMContentLoaded', function() {
                // SweetAlert (Swal) kütüphanesini kullanarak ekranda bir pop-up çıkartır.
                Swal.fire({
                    icon: 'success', // Yeşil onay tikli ikon gösterir.
                    title: 'Harika!', // Pop-up'ın ana başlığı.
                    text: '<?php echo $message; ?>', // PHP'de hazırladığımız başarı mesajını buraya yazdırır.
                    confirmButtonColor: '#025b02', // 'Tamam' butonunun rengini Caz yeşili yapar.
                    background: '#cec0a4', // Pop-up'ın arkaplan rengini vintage krem tonu yapar.
                    color: '#1c1a17', // Yazı rengini koyu siyah yapar.
                    heightAuto: false // SweetAlert açıldığında arkadaki sayfanın aniden kaymasını/titremesini engeller.
                // Kullanıcı 'Tamam' butonuna bastıktan (veya pop-up kapandıktan) sonra çalışacak fonksiyon:
                }).then(function() {
                    // Sayfayı otomatik olarak 'kullanicigiris.php' (giriş) sayfasına yönlendirir.
                    window.location.href = 'kullanicigiris.php';
                });
            });
        </script>
        
    <?php elseif ($status === "error"): ?>
        <script>
            // Yine sayfa yüklendikten sonra çalışmasını sağlıyoruz.
            document.addEventListener('DOMContentLoaded', function() {
                // Hata pop-up'ını oluşturuyoruz.
                Swal.fire({
                    icon: 'error', // Kırmızı çarpı ikonu gösterir.
                    title: 'Kayıt Başarısız!', // Hata ana başlığı.
                    text: '<?php echo $message; ?>', // PHP'den gelen hatanın tam metnini ekrana yazdırır.
                    confirmButtonColor: '#740101', // 'Tamam' butonunu mat kırmızı yapar.
                    background: '#cec0a4', // Arkaplan rengi.
                    color: '#1c1a17', // Yazı rengi.
                    heightAuto: false // Sayfa kaymasını önleyen kod.
                });
            });
        </script>
    <?php endif; ?> <div class="kapsayici">
        
        <div class="sol-taraf">
            <div class="plak">
                <div class="plak-etiket">
                    <div class="plak-yazi">JASS<br>BAND</div>
                    <div class="plak-delik"></div>
                </div>
            </div>
        </div>

        <div class="sag-taraf">
            <div class="kayit-kutusu">
                <h2>Kayıt Ol</h2>
                
                <form action="" method="POST">
                    
                    <div class="form-grup">
                        <input type="text" name="username" placeholder="Kullanıcı Adı" required>
                    </div>
                    
                    <div class="form-grup">
                        <input type="email" name="email" placeholder="Email Adresi" required>
                    </div>
                    
                    <div class="form-grup">
                        <input type="password" name="password" placeholder="Şifre" required>
                    </div>
                    
                    <button type="submit" class="btn-kayit">Kayıt Ol</button>
                    
                </form>

                <div class="alt-linkler">
                    <p>Hesabınız var mı? <a href="kullanicigiris.php">Giriş Yapın.</a></p>
                    <p><a href="index.php">Ana Sayfaya Dön</a></p>
                </div>
                
            </div> </div> </div> </body>
</html>