<?php 
// Hata gösterimini açık tutuyoruz
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Oturumu en üstte başlatıyoruz
session_start();
require "dbcon.php";

$status = "";
$message = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $inputPassword = $_POST["password"];
    $username = $_POST["username"];
    
    $stmt = $conn->prepare("SELECT kullanici_id, sifre, rol FROM kullanicilar WHERE kullanici_adi = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($row = $result->fetch_assoc()){
        $db_password = $row['sifre'];
        $rol = $row['rol'];
        
        if($rol == 'admin'){
            if(password_verify($inputPassword, $db_password)){
                
                session_unset();
                
                // Şimdi admin oturum değişkenlerini tertemiz bir sayfaya kaydediyoruz
                $_SESSION['logged_in'] = true;
                $_SESSION['role'] = 'admin';
                $_SESSION['admin_id'] = $row['kullanici_id'];
                
                // Yönetici panelindeki "Hoş geldin" alanları ile tam uyum sağlaması için ikisini de eşitliyoruz
                $_SESSION['username'] = $username; 
                $_SESSION['admin_username'] = $username;
                
                $status = "success";
                $message = "Yönetici girişi başarılı! Panele yönlendiriliyorsunuz.";
                
            } else {
                $status = "error";
                $message = "Hatalı şifre girdiniz!";
            }
        } else {
            $status = "error";
            $message = "Bu alana girmek için Yönetici (Admin) yetkiniz bulunmamaktadır!";
        }
    } else {
        $status = "error";
        $message = "Böyle bir kullanıcı bulunamadı!";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetici Girişi | Caz & Müzik Kulübü</title>
    <link rel="stylesheet" href="admingiristil.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php if ($status === "success"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Hoş Geldiniz!',
                    text: '<?php echo $message; ?>',
                    confirmButtonColor: '#e5a93b', 
                    background: '#1c1a17',
                    color: '#cec0a4',
                    heightAuto: false,
                    timer: 2000,
                    showConfirmButton: false
                }).then(function() {
                   
                    window.location.href = 'adminmain.php'; 
                });
            });
        </script>
    <?php elseif ($status === "error"): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Erişim Engellendi!',
                    text: '<?php echo $message; ?>',
                    confirmButtonColor: '#740101', 
                    background: '#1c1a17',
                    color: '#cec0a4',
                    heightAuto: false
                });
            });
        </script>
    <?php endif; ?>

    <div class="kapsayici">
        
        <div class="sol-taraf">
            <div class="admin-kutusu">
                <h2>Yetkili Girişi</h2>
                <form action="" method="POST">
                    <div class="form-grup">
                        <input type="text" name="username" placeholder="Yönetici Kullanıcı Adı" required>
                    </div>
                    <div class="form-grup">
                        <input type="password" name="password" placeholder="Yönetici Şifresi" required>
                    </div>
                    <button type="submit" class="btn-admin">Giriş Yap</button>
                </form>

                <div class="alt-linkler">
                    <p><a href="kullanicigiris.php">← Normal Kullanıcı Girişine Dön</a></p>
                      <p><a href="index.php">Ana Sayfaya Dön</a></p>
                </div>
            </div>
        </div>

        <div class="sag-taraf">
            <div class="plak">
                <div class="plak-etiket">
                    <div class="plak-yazi">ADMIN<br>ONLY</div>
                    <div class="plak-delik"></div>
                </div>
            </div>
        </div>

    </div>

</body>
</html>