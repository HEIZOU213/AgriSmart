<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('hides Google login and consumer signup links from the web login page while keeping mobile OAuth route', function () {
    $response = $this->get(route('login'));

    $response->assertStatus(200);
    $response->assertDontSee('Masuk dengan Google', false);
    $response->assertDontSee('Buat Akun Baru', false);
    $response->assertSee('Ajukan Pendaftaran Mitra Petani', false);
    expect(route('socialite.google.redirect'))->toContain('/auth/google/redirect');
});

it('renders /register as farmer partner application form without Google signup and saves to kontak', function () {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
    $response->assertSee('Pengajuan Mitra Petani', false);
    $response->assertSee(route('kontak.store'), false);
    $response->assertDontSee('Daftar dengan Google', false);

    $submit = $this->post(route('kontak.store'), [
        'nama' => 'Pak Budi Kebun',
        'email' => 'budi.kebun@example.com',
        'no_hp' => '081234567890',
        'pesan' => 'PENDAFTARAN MITRA PETANI DURIAN BENGKALIS - Kecamatan Bantan',
    ]);

    $submit->assertRedirect();
    $this->assertDatabaseHas(\App\Models\Kontak::class, [
        'nama' => 'Pak Budi Kebun',
        'email' => 'budi.kebun@example.com',
    ]);
});

it('focuses admin user creation UI on farmer partner (pekebun) accounts', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get(route('admin.users.create'));

    $response->assertStatus(200);
    $response->assertSee('Tambah Akun Mitra Petani (Pekebun)', false);
    $response->assertSee('name="role" value="pekebun"', false);
    $response->assertDontSee('-- Pilih Role --', false);
    $response->assertDontSee('>User<', false);
});
