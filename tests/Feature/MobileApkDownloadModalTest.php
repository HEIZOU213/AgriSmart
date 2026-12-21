<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders Unduh Aplikasi (.APK) in the mobile download modal without Hubungi Admin fallback', function () {
    $response = $this->get(route('mobile.app'));

    $response->assertStatus(200);
    $response->assertSee('Unduh Aplikasi (.APK)', false);
    $response->assertSee(route('mobile.app.download'), false);
    $response->assertDontSee('Hubungi Admin untuk APK', false);
    $response->assertDontSee('Info Server:', false);
});

it('serves the local APK file with Android package headers from /unduh-apk', function () {
    $apkPath = public_path('downloads/agrismart-mobile.apk');
    expect(is_file($apkPath))->toBeTrue();

    $response = $this->get(route('mobile.app.download'));

    $response->assertStatus(200);
    expect((string) $response->headers->get('content-type'))
        ->toContain('application/vnd.android.package-archive');
    expect((string) $response->headers->get('content-disposition'))
        ->toContain('AgriSmart-Mobile.apk');
});

it('redirects /unduh-apk to configured mobile_app_download_url when set', function () {
    config(['app.mobile_app_download_url' => 'https://example.com/AgriSmart-Mobile.apk']);

    $this->get(route('mobile.app.download'))
        ->assertRedirect('https://example.com/AgriSmart-Mobile.apk');
});
