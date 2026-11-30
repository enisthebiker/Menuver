# Menuver (berbat bir isim, menoverdan çağrıştı bir anda)

**QR Kod Destekli Dijital Menü Yönetim Sistemi**

Demo: https://menuverdemo.wuaze.com/welcome.html

Senin Menün. Senin Web Siten. Kontrol Sende. Paran cebinde.

Your Menu. Your Website. Your Control. Your Money Stays Yours.

Menuver, birden fazla işletmenin aynı sistem üzerinden kendi dijital menülerini oluşturup yönetebildiği, PHP ve MySQL tabanlı bir web uygulamasıdır.

Abonelik veya platform bağımlılığı olmadan, kendi sunucunuzda barındırabileceğiniz özgür bir dijital menü çözümü.

Çoklu işletme yapısı sayesinde farklı işletmeler kendi hesaplarıyla sisteme kayıt olabilir ve menülerini bağımsız olarak yönetebilir. İsteyen işletmeler ise sistemi kendi web sunucularına kurarak yalnızca kendi işletmelerine özel, bağımsız bir dijital menü olarak kullanabilir.

Müşteriler menülere QR kod veya doğrudan bağlantı üzerinden ulaşabilir. İşletme yöneticileri ürünlerini, kategorilerini, logolarını ve işletme bilgilerini yönetim panelinden kolayca düzenleyebilir. Ücretsizdir, kendi web sayfanızın sunucusunda olacağından ayrıca abonelik gerektirmez, arayüzü basit tutulmuştur. 

## Özellikler

- İşletme kaydı ve kullanıcı girişi
- İşletmelere özel dijital menü sayfaları
- Kategori oluşturma ve yönetme
- Ürün ekleme, düzenleme ve silme
- İşletme adı ve logo yönetimi
- QR kod ile menüye erişim
- İşletme yönetim paneli
- Geliştirici yönetim paneli
- İşletme seçerek yönetim işlemlerini gerçekleştirme
- Şifre değiştirme ve hesap silme
- Ürün içeriği, kalori miktarı, alerjenler gibi bilgileri ekleyip düzenleyebilme

## Kullanılan Teknolojiler

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL

## Yerel Kurulum

Projeyi kendi bilgisayarınızda çalıştırmak için:

1. XAMPP kurun ve Apache ile MySQL servislerini başlatın.
2. Proje klasörünü XAMPP içerisindeki `htdocs` klasörüne kopyalayın.
3. phpMyAdmin üzerinden `qrmenu` adında bir veritabanı oluşturun.
4. `database` klasöründeki SQL yedek dosyasını içe aktarın.
5. `api/config.php` dosyasındaki veritabanı bağlantı ayarlarını kendi ortamınıza göre kontrol edin.
6. Tarayıcıdan aşağıdaki adresi açın:

   `http://localhost/QRMenu/` `C:\xampp\htdocs\`

### Canlı Sunucu (cPanel / Hosting) Kurulumu

Sistemi kendi web sitenizde veya hosting hesabınızda yayınlamak için şu adımları izleyin:
Kurulumdan önce api/config.php ayarları ve SQL dosyası içe aktarılacak
1. **Dosyaları Yükleyin:** Depodaki `QRmenu` klasörünün içindeki tüm dosyaları cPanel **Dosya Yöneticisi (File Manager)** üzerinden `public_html` dizinine (veya oluşturacağınız `public_html/menu` gibi bir alt klasöre) yükleyin.
2. **Veritabanı Oluşturun:** cPanel üzerinden **MySQL Veritabanları (MySQL Databases)** bölümüne girerek yeni bir veritabanı ve veritabanı kullanıcısı oluşturun; kullanıcıya tüm yetkileri (All Privileges) verin.
3. **Tabloları İçe Aktarın:** cPanel ana ekranından **phpMyAdmin**'i açın, sol menüden oluşturduğunuz veritabanını seçin ve üstteki **İçe Aktar (Import)** sekmesinden proje içerisindeki `database` klasöründe yer alan `.sql` dosyasını yükleyin.
4. **Bağlantı Ayarlarını Yapın:** Dosya Yöneticisi üzerinden `api/config.php` dosyasını düzenleyerek oluşturduğunuz veritabanı adı, kullanıcı adı ve şifre bilgilerini girin.
5. **Yayına Alın:** Tarayıcınızdan `https://siteniz.com` (veya alt klasöre kurduysanız `https://siteniz.com`) adresine giderek sistemi kullanmaya başlayın.

---
## Proje Hakkında

Menuver, bağımsız olarak geliştirilmiş bir dijital menü projesidir.

Proje şu anda yerel geliştirme ortamında çalışacak şekilde hazırlanmıştır. Canlı yayın bağlantısı ve hosting bilgileri ileride eklenecektir.

edit: https://menuverdemo.wuaze.com
---

**Geliştiren:** Enis Baydemir

## Ekran Görüntüleri
<img width="349" height="376" alt="decaf" src="https://github.com/user-attachments/assets/3498bf42-3c68-45d1-8c56-c5fd00c6fa1b" />

<img width="859" height="423" alt="decafe" src="https://github.com/user-attachments/assets/18877e2f-42e2-426c-a827-d02433cd0edb" />

## Diagram

<img width="11024" height="5141" alt="diagram" src="https://github.com/user-attachments/assets/85c1883e-a0b3-45ca-8e1d-087512e307cc" />



