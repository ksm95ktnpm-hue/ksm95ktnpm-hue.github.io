# İzmit Gündem - siteyi yönetme kuralları

Sitenin sahibi Türkçe konuşur ve teknik bilgi istemez. Yanıtlar kısa, sade ve Türkçe olmalı.

## Haber ekleme
1. `icerik/haberler.json` dosyasının başına ekle. Alanlar: `id` (en büyük numara + 1), `baslik`, `ozet`, `icerik`, `kategori`, `ilce`, `gorsel`, `gorsel_not`, `kaynak`, `kaynak_url`, `manset`, `son_dakika`, `tarih` (`YYYY-AA-GG SS:DD`, Türkiye saati, ileri tarih yazma). Düzeltilen habere `guncel` ekle.
2. Kategori ve ilçe kodları `site/inc/temel.php` içindedir. Metinde boş satır paragraf, `## ` ara başlık, `- ` madde demektir.
3. `php kur.php https://ksm95ktnpm-hue.github.io` hatasız bitmeli. Sonra `main` dalına tek seferde gönder. Her gönderimde site yaklaşık bir dakika "güncelleniyor" gösterir, bu yüzden değişiklikleri topla.
4. Actions çalışması bitince sitenin açıldığını kontrol et.

## Yayın kuralları
- Yalnızca kaynağını açıp okuduğun haberi yaz. Metni kendi cümlelerinle kısa yaz, ajans metnini kopyalama, kaynağı bağlantıyla göster.
- Kesinleşmemiş suçlamada isim yazma, "iddia" ve "soruşturma sürüyor" ayrımını koru. Kamu görevlisi hakkındaki yargı haberinde sürecin durumunu belirt.
- Çocukların, mağdurların ve intihar olaylarının kimliğini ve ayrıntısını yazma.
- Emin olunmayan sayı, isim veya sebep yazılmaz. Yanlış çıkan bilgi düzeltilir ve haberde belirtilir.
- Ölümlü haberlerde eğlence ya da tatil görüntüsü kullanma.
- Görsel yalnızca `site/assets/foto/kunye.json` listesindeki serbest lisanslı fotoğraflardan ya da sahibin kendi gönderdiği fotoğraflardan seçilir.
- Görsel haberin konusuyla ilgili olmalı (ilaç haberine ilaç, otobüs haberine otobüs). Uygunu yoksa Pexels'ten (images.pexels.com) ya da Wikimedia Commons'tan bul, 1200x675 kırp, `kunye.json` dosyasına ekle, "(temsili)" yaz. Saat kulesi gibi genel görüntüleri ilgisiz haberde kullanma. Ajans ve gazete fotoğrafı izinsiz konmaz.
- En çok 6 manşet, en çok 2 son dakika olsun. Bir günden eski son dakika işaretini, üç günden eski manşeti kaldır.
- Haber gönderme formu `icerik/ayarlar.json` içindeki `form_eposta` adresine yazdırır; sahibi bu adresin görünmesini onayladı.
- Depo herkese açıktır: başka e-posta, şifre, kişisel bilgi koyma.
