# Müzik Kütüphanesi Otomasyon Sistemi

Kullanıcıların albümlerden şarkı seçip çalma listeleri oluşturabildiği ve dinleyebildiği bir web uygulaması. Veritabanı Yönetim Sistemleri dersi projesidir.

## Özellikler
- Kayıt ve giriş (şifreler hash'lenerek saklanır)
- Açık veya gizli çalma listesi oluşturma, düzenleme, silme
- Sayfa içi müzik çalar
- Profil düzenleme
- Yönetici paneli: sanatçı, albüm, şarkı ve kullanıcı yönetimi

## Teknolojiler
PHP, MySQL, HTML, CSS, JavaScript, SweetAlert2

## Kurulum
1. Projeyi XAMPP'in `htdocs` klasörüne kopyalayın.
2. Apache ve MySQL'i başlatın.
3. phpMyAdmin'de `muzikk` adlı bir veritabanı oluşturup `muzikk.sql` dosyasını içe aktarın.
4. Tarayıcıda `http://localhost/muzikk` adresini açın.

Yönetici hesabı için önce kayıt olun, sonra phpMyAdmin'de `kullanicilar` tablosunda bu hesabın `rol` değerini `admin` yapın.

Not: Şarkı ve görsel yüklemeleri depoya dahil edilmemiştir.

## Geliştirenler
- Nurşin Yasak (Takım Lideri)
- Mehmet Arda Zabun
