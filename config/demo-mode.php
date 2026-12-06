<?php

return [

    // Demo modunu açar/kapatır.
    'enabled' => env('DEMO_MODE', false),

    // Demo modu açıkken veri yazmayı engeller.
    'readonly' => env('DEMO_MODE_READONLY', true),

    // Artisan komutları (migrate, seed, queue:work...) da korunsun mu?
    // false yaparsanız sunucuda migrate/seed çalıştırabilirsiniz.
    'protect_console' => env('DEMO_MODE_PROTECT_CONSOLE', true),

    'protection' => [
        // Eloquent model olayları (create/save/update/delete/restore/increment).
        'eloquent' => true,

        // `demo.readonly` route middleware alias'ı.
        'middleware' => true,

        // Gate::before ile veri değiştiren yetkileri reddeder (blocked_abilities).
        // Filament Resource'ları trait eklemeden korunur; @can / authorize() de etkilenir.
        'gate' => true,

        // HasDemoModeRelationProtection trait'i (relation manager'lar).
        'filament' => true,

        // Livewire action'larında engellenen işlem 403 penceresi yerine bildirim olarak gösterilir.
        'livewire' => true,

        // Sorgu seviyesinde koruma: toplu update/delete, DB::table(), ham SQL,
        // saveQuietly() gibi olay tetiklemeyen işlemleri de yakalar.
        // Uygulamanızın yazmak zorunda olduğu tabloları except_tables'a ekleyin.
        'database' => env('DEMO_MODE_PROTECT_DATABASE', false),

        // Storage diskleri (local, public, s3...): put, store, delete, move, copy engellenir.
        // Okuma, url() ve download çalışmaya devam eder.
        'filesystem' => true,

        // Dosya içeren HTTP isteklerini reddeder. Storage kullanmayan yüklemeleri de kapsar:
        // $request->file('x')->move(public_path('uploads')).
        'uploads' => true,
    ],

    // Demo modunda da yazılabilir diskler (ör. sadece log/rapor için kullanılan bir disk).
    'except_disks' => [],

    // Dosya yüklemeye izin verilen yollar ($request->is() desenleri), ör. 'api/telemetry/*'.
    'except_upload_paths' => [],

    // Demo modunda reddedilecek yetki (ability/policy metodu) adları: bu butonlar gizlenir.
    //
    // 'create' ve 'update' bilerek listede YOK: ziyaretçi Oluştur/Düzenle sayfalarını açıp
    // kayıt detaylarını ve formları görebilir; "Kaydet"e bastığında veritabanı katmanı
    // işlemi durdurur ve bildirim gösterir. Bu sayfaları da tamamen kapatmak için
    // listeye 'create' ve 'update' ekleyin.
    'blocked_abilities' => [
        'replicate', 'reorder',
        'delete', 'deleteAny', 'forceDelete', 'forceDeleteAny',
        'restore', 'restoreAny',
        'attach', 'attachAny', 'detach', 'detachAny',
        'associate', 'associateAny', 'dissociate', 'dissociateAny',
    ],

    // Demo modunda da yazılabilir modeller (ör. ziyaretçi logları). Varsayılan boş olmalıdır.
    'except_models' => [],

    // Veritabanı koruması açıkken yazılabilir tablolar (session/cache/queue sürücüleri).
    'except_tables' => [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ],

    // Yalnızca bu kolonları değiştiren güncellemelere izin verilir.
    // remember_token: "Beni hatırla" ile giriş ve çıkış işlemi için gereklidir.
    'allowed_attributes' => [
        'remember_token',
    ],

    // Engellenen yazma denemelerinin yazılacağı log kanalı (ör. 'daily'). null = loglama yok.
    'log_channel' => env('DEMO_MODE_LOG_CHANNEL'),

    'message' => env('DEMO_MODE_MESSAGE', 'Demo modunda bu işlem gerçekleştirilemez.'),

    'response_code' => 403,

    // Klasik form gönderiminde (Blade + controller) engellenen işlemden sonra ne olsun?
    // 'back'  : önceki sayfaya dön, mesajı session('error') ile göster, form verilerini koru.
    // 'abort' : Laravel'in 403 hata sayfasını göster.
    'web_response' => 'back',

    // 'back' modunda mesajın yazılacağı session anahtarı: session('error')
    'flash_key' => 'error',

];
