// 1. DAKTİLO (TYPING) EFEKTİ
const baslikMetni = "Müziğin Ritmine Kapılın";
const daktiloElementi = document.getElementById("daktilo-baslik");
let harfSirasi = 0;

function daktiloYaz() {
    if (harfSirasi < baslikMetni.length) {
        daktiloElementi.innerHTML += baslikMetni.charAt(harfSirasi);/*Ekranda daha önce yazanların yanına bu yeni harfi iliştir*/
        harfSirasi++;
        setTimeout(daktiloYaz, 100); // Her harf 100 milisaniye arayla yazılır,hızıdır.
    }
}

// Sayfa yüklendiğinde daktilo efektini başlat
window.onload = daktiloYaz;


// 2. KARTLARIN AŞAĞIDAN BELİRME (FADE-UP) EFEKTİ
// Sayfayı kaydırdıkça elemanları izleyen modern 'Intersection Observer' API'si kullanıyoruz.
const gozlemci = new IntersectionObserver((girdiler) => {/* girdiler =Ekrana giren çıkan kartlar*/
    girdiler.forEach((girdi) => {
        // Eğer kart ekranda görünür hale geldiyse
        if (girdi.isIntersecting) {
            girdi.target.classList.add('goster'); // Gizli kartı göster,css çağırılır
        }
    });
}, {
    threshold: 0.1 // Kartın %10'u ekrana girdiğinde animasyon tetiklenir
});

// Sayfadaki tüm '.gizli' sınıfına sahip kartları gözlemlemeye başla
const gizliKartlar = document.querySelectorAll('.gizli');
gizliKartlar.forEach((kart) => gozlemci.observe(kart));


// 3. CAM EFEKTLİ YAPIŞKAN (STICKY) NAVBAR
window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    // Eğer sayfa yukarıdan 50px'den fazla aşağı kaydırıldıysa 'scrolled' sınıfını ekle
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        // En tepeye dönüldüyse sınıfı geri al
        navbar.classList.remove('scrolled');
    }
});