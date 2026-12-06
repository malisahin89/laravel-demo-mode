# Changelog

## [1.0.0] - 2026-12-06
- Core: DemoModeManager, Facade, Contract, DemoModeException (JSON/HTML yanıt)
- Eloquent koruması (create/update/delete/forceDelete/restore), `except_models`
- `demo.readonly` route middleware
- Filament `HasDemoModeRelationProtection` trait (relation manager'lar)
- Opsiyonel veritabanı seviyesinde koruma (`protection.database`, `except_tables`)
- `DemoMode::allowWrites()`, `protect_console`, `allowed_attributes`

### Düzeltmeler (ilk taslağa göre)
- `increment()/decrement()` Eloquent korumasını atlıyordu (yalnızca `updating` tetikler).
- Demo modunda "Beni hatırla" girişi ve çıkış `remember_token` yazımı nedeniyle 403 veriyordu.
- Filament 5'te `canDelete()` vb. override'lar çağrılmadığı için silme/geri yükleme butonları görünüyordu.
- `DemoModeException` HttpException'a mesaj/kod ters sırayla veriliyordu.

### İkinci tur
- `HasDemoModeRelationProtection` artık `ManageRelatedRecords` sayfalarını da kapsıyor; Attach/Detach/Associate/Dissociate/Import action'ları demo modunda reddediliyor.
- Livewire: `DemoModeException` 403 penceresi yerine Filament bildirimi / `demo-mode-blocked` tarayıcı olayı olarak gösteriliyor.
- Veritabanı koruması: `WITH ... DELETE` (CTE), baştaki SQL yorumları ve `DB::unprepared()` ile çoklu ifade yakalanıyor.
- Laravel 11 desteği kaldırıldı (11.x sürümleri Composer güvenlik uyarılarıyla engelleniyor). Destek: Laravel 12/13.
- Test matrisi: PHP 8.2–8.4 × Laravel 12/13 × Filament 4/5.

### Üçüncü tur
- Dosya koruması: tüm Storage disklerinde yazma/silme/taşıma/kopyalama engellenir (`protection.filesystem`, `except_disks`).
- Yükleme koruması: demo modunda dosya içeren HTTP istekleri reddedilir; `->move(public_path())` gibi Storage dışı yüklemeler de kapsanır (`protection.uploads`, `except_upload_paths`).
- `log_channel`: engellenen yazma denemeleri seçilen log kanalına istek bilgileriyle yazılır.
- Loglama testleri: dosya logları ve istisna tanımlı veritabanı logları demo modunda çalışır.

### Dördüncü tur — klasik Laravel projeleri
- Klasik form gönderimlerinde 403 sayfası yerine önceki sayfaya dönüş, `session('error')` mesajı ve eski form verileri (`web_response`, `flash_key`).
- `@demomode ... @enddemomode` Blade direktifi.
- Düzeltme: yükleme kontrolü global middleware olduğu için session'dan önce çalışıyordu; artık `web`/`api` gruplarında session'dan sonra çalışıyor.
- Düzeltme: geri dönüşte yüklenen dosyalar session'a yazılmaya çalışılıyordu (serileştirme hatası).

### Beşinci tur — gerçek proje testi (Filament 5 + Laravel 13, ifyilcomtrdemo)
- Filament Resource koruması artık `Gate::before` ile otomatik; trait gerekmez (`protection.gate`, `blocked_abilities`).
- `HasDemoModeProtection` trait'i kaldırıldı: projelerin kendi `getAuthorizationResponse()` override'larıyla
  "trait method collision" fatal hatasına yol açıyordu (gerçek projede bulundu).
- `@can('update')`, `authorize('delete')` gibi kontroller de demo modunda yazma yetkilerini reddeder.
- Gerçek proje doğrulaması: 32 Resource liste sayfasının hepsi açılıyor, tüm oluştur/düzenle sayfaları reddediliyor,
  40 ön yüz sayfası etkilenmiyor, Livewire yükleme reddediliyor; 69 tablo ve 346 dosya değişmedi
  (yalnızca izinli `remember_token`).
- Varsayılan değişti: Oluştur/Düzenle sayfaları demo modunda açılır (kayıt detayları ve formlar görünür),
  "Kaydet" veritabanı katmanında engellenir ve bildirim gösterilir. Gerçek projede 47 sayfa açıldı,
  22 Edit sayfasında kaydetme denendi; hepsi bildirimle durdu, veritabanı değişmedi.
