<?php 
// --- HATA GÖSTERİM AYARLARI ---
// Bu üç satır, kod geliştirme aşamasında oluşan hataların tarayıcıda görünmesini sağlar.
// Gerçek bir web sunucusunda (Production) güvenlik sebebiyle bunlar '0' yapılarak kapatılır.
ini_set('display_errors', 1); // Ekranda PHP hatalarını göster
ini_set('display_startup_errors', 1); // PHP'nin başlama/yüklenme hatalarını göster
error_reporting(E_ALL); // Bütün hata türlerini (Uyarılar, ölümcül hatalar vs.) raporla

// 1. OTURUM BAŞLATMA
// session_start(); PHP'nin en kritik fonksiyonlarından biridir.
// Sunucuda bu kullanıcıya özel gizli bir dosya (hafıza) açar ve sayfalar arası geçerken (giriş yapıldıktan sonra profil sayfasına geçerken vb.) kullanıcının kim olduğunu unutmamamızı sağlar.
// Eğer HTML kodundan veya boşluktan sonra yazılırsa hata verir, o yüzden en üstte olmalıdır.
session_start();

// Veritabanı bağlantı dosyasını (dbcon.php) sayfaya dahil ediyoruz. İçindeki $conn değişkenini kullanacağız.
require "dbcon.php";

// FORM GÖNDERİLDİ Mİ KONTROLÜ
// Sadece butona basılıp veriler POST metoduyla geldiyse içerideki kodları çalıştırır. Sayfa normal açıldığında bu kısım atlanır.
if($_SERVER["REQUEST_METHOD"] == "POST"){
    
    // HTML formundaki 'name="password"' ve 'name="username"' kutularına girilen verileri PHP değişkenlerine alıyoruz.
    $inputPassword = $_POST["password"];
    $username = $_POST["username"];

    // SORGUNUN HAZIRLANMASI (PREPARED STATEMENT)
    // SQL Injection (veritabanı saldırısı) önlemek için verileri direkt SQL'e yazmıyoruz. Yerlerine soru işareti (?) koyuyoruz.
    // Sadece ihtiyacımız olan 4 bilgiyi (kullanici_id, kullanici_adi, sifre, rol) çekiyoruz ki sistem yorulmasın.
    $stmt = $conn->prepare("SELECT kullanici_id, kullanici_adi, sifre, rol FROM kullanicilar WHERE kullanici_adi = ?");
    
    // Soru işaretinin yerine kullanıcının formda yazdığı $username değişkenini "s" (String/Metin) olarak güvenle bağlıyoruz.
    $stmt->bind_param("s", $username);
    
    // Güvenli hale getirilmiş sorguyu veritabanında çalıştırıyoruz.
    $stmt->execute();
    
    // Sorgudan dönen sonucu (kutu içinde) alıp $result değişkenine atıyoruz.
    $result = $stmt->get_result();

    // VERİ TABANINDA BU KULLANICI VAR MI KONTROLÜ
    // fetch_assoc() kutunun içini açar. Eğer kullanıcının yazdığı isim veritabanında varsa o satırı (row) getirir ve if'in içine girer.
    if($row = $result->fetch_assoc()){
        
        // ŞİFRE DOĞRULAMA (ŞİFRELEME - HASH KONTROLÜ)
        // password_verify() fonksiyonu, formdan gelen düz metin şifreyi ("1234" vb.) alır ve veritabanındaki karmaşık şifrelenmiş metinle (Hash) eşleşip eşleşmediğini test eder.
        if(password_verify($inputPassword, $row['sifre'])){
            
            // 2. OTURUMA (SESSION) BİLGİLERİ KAYDETME
            // Şifre doğruysa, bu kullanıcının bilgilerini (ID'si, Adı, Rolü) sunucudaki o gizli dosyaya (Session) kaydediyoruz.
            // Bu sayede kullanıcı sitede dolaşırken her sayfada şifre girmek zorunda kalmaz, site onu hatırlar.
            $_SESSION['user_id'] = $row['kullanici_id']; 
            $_SESSION['username'] = $row['kullanici_adi'];
            $_SESSION['role'] = $row['rol']; 
            // Kullanıcının sisteme başarıyla giriş yaptığını belirten anahtarı true yapıyoruz.
            $_SESSION['logged_in'] = true;

            // 3. SAYFA YÖNLENDİRMESİ
            // Kullanıcıyı HTML kısmı yüklenmeden hızlıca yönetim/ana sayfasına (dashboard.php) fırlatıyoruz.
            header("Location: dashboard.php");
            // exit(); çok kritiktir. Yönlendirmeden sonra aşağıda kalan HTML kodlarının boşuna yüklenmesini ve güvenlik açıklarını engeller.
            exit(); 
        } else {
            // Eğer veritabanındaki şifre ile formdaki şifre uyuşmazsa SweetAlert ile göstermek üzere hata mesajını hazırlıyoruz.
            $error_message = "Hatalı şifre!";
        }
    } else {
        // fetch_assoc() boş döndüyse (veritabanında böyle bir kullanıcı adı yoksa) bu hata mesajını hazırlıyoruz.
        $error_message = "Kullanıcı bulunamadı!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap | Caz & Müzik Kulübü</title>
    <link rel="stylesheet" href="kullanicistil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>
<body>
    
    <?php 
    // isset() fonksiyonu "Böyle bir değişken var mı?" diye kontrol eder.
    // Eğer yukarıdaki PHP kodlarında şifre veya kullanıcı adı yanlış girildiyse $error_message değişkeni oluşturulmuş demektir.
    if(isset($error_message)){
        // Eğer hata varsa, sayfanın içine bu JavaScript (SweetAlert) kod bloğunu yazdırıyoruz.
        echo "<script>
            // Sayfa tamamen yüklendiğinde içindeki uyarı kutusunu (Swal.fire) çalıştır.
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error', // Uyarı simgesini çarpı işareti (hata) yapar.
                    title: 'Giriş Başarısız!', // Pop-up'ın ana başlığı.
                    text: '$error_message', // PHP'deki 'Hatalı şifre!' veya 'Kullanıcı bulunamadı!' metnini buraya yazar.
                    confirmButtonColor: '#740101', // Tamam butonunu koyu mat kırmızı yapar.
                    background: '#cec0a4', // Arkaplanı vintage (krem) rengi yapar.
                    color: '#1c1a17', // Yazı rengini antrasit/siyah yapar.
                    heightAuto: false /* SweetAlert açıldığında arkaplanın kaymasını engeller. */
                });
            });
        </script>";
    }
    ?>

    <div class="kapsayici">
        
        <div class="sol-taraf">
            <div class="giris-kutusu">
                
                <h2>Giriş Yap</h2>
                
                <form action="" method="POST">
                    
                    <div class="form-grup">
                        <input type="text" name="username" placeholder="Kullanıcı Adı" required>
                    </div>
                    
                    <div class="form-grup">
                        <input type="password" name="password" placeholder="Şifre" required>
                    </div>
                    
                    <button type="submit" class="btn-giris">Giriş Yap</button>
                    
                </form>

                <div class="alt-linkler">
                    <p>Hesabın yok mu? <a href="register.php">Kayıt Ol!</a></p>
                    
                    <hr class="cizgi">
                    
                    <p style="font-size: 15px; opacity: 0.9;">Admin misin? &nbsp;<a href="admingiris.php" class="admin-link">Giriş Yap</a></p>
                    
                    <p><a href="index.php">Ana Sayfaya Dön</a></p>
                </div>
            </div>
        </div>

        <div class="sag-taraf">
            <div class="plak">
                <div class="plak-etiket">
                    <div class="plak-yazi">ROCK<br>&ROLL</div>
                    <div class="plak-delik"></div>
                </div>
            </div>
        </div>

    </div>

</body>
</html>