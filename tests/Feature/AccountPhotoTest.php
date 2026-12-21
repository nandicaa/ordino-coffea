<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AccountPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_update_profile_with_photo(): void
    {
        $createdFiles = [];

        try {
            $file = UploadedFile::fake()->image('budi.jpg', 200, 200);

            $this->post('/daftar', [
                'name' => 'Budi Santoso',
                'email' => 'budi.foto@test.id',
                'wa' => '081234567890',
                'password' => 'rahasia123',
                'photo' => $file,
            ])->assertRedirect(route('menu'));

            $customer = Customer::where('email', 'budi.foto@test.id')->firstOrFail();
            $this->assertNotNull($customer->photo);
            $this->assertStringStartsWith('uploads/avatars/customer_', $customer->photo);
            $createdFiles[] = public_path($customer->photo);
            $this->assertFileExists(public_path($customer->photo));

            // Foto muncul di Live Chat saat pelanggan mengirim pesan
            config(['chat.tcp_port' => 59996, 'chat.connect_timeout' => 0.15]);
            $this->actingAs($customer, 'customer')
                ->postJson('/chat/messages', ['room' => 'umum', 'body' => 'Halo dengan foto profil!'])
                ->assertCreated()
                ->assertJsonPath('message.avatar', asset($customer->photo));

            // Pelanggan dapat mengganti foto di halaman Akun Saya
            $oldPath = public_path($customer->photo);
            $newFile = UploadedFile::fake()->image('budi-baru.png', 180, 180);
            $this->actingAs($customer, 'customer')
                ->put('/akun', [
                    'name' => 'Budi Santoso',
                    'email' => 'budi.foto@test.id',
                    'wa' => '081234567890',
                    'photo' => $newFile,
                ])->assertRedirect();

            $customer->refresh();
            $createdFiles[] = public_path($customer->photo);
            $this->assertFileDoesNotExist($oldPath);
            $this->assertFileExists(public_path($customer->photo));
        } finally {
            foreach ($createdFiles as $f) {
                if (is_file($f)) @unlink($f);
            }
        }
    }

    public function test_admin_can_create_and_edit_cashier_with_photo_and_see_it_in_chat(): void
    {
        $createdFiles = [];

        try {
            $admin = Admin::create([
                'name' => 'Admin Foto',
                'email' => 'admin.foto@test.id',
                'password' => 'admin123',
            ]);

            $file = UploadedFile::fake()->image('kasir-rina.jpg', 200, 200);

            $this->actingAs($admin, 'admin')
                ->post('/admin/pengguna', [
                    'name' => 'Rina Barista',
                    'email' => 'rina.foto@test.id',
                    'password' => 'kasir123',
                    'role' => 'cashier',
                    'shift' => 'Pagi',
                    'phone' => '081200001111',
                    'photo' => $file,
                ])->assertRedirect(route('admin.users'));

            $cashier = Cashier::where('email', 'rina.foto@test.id')->firstOrFail();
            $this->assertNotNull($cashier->photo);
            $this->assertStringStartsWith('uploads/avatars/cashier_', $cashier->photo);
            $createdFiles[] = public_path($cashier->photo);
            $this->assertFileExists(public_path($cashier->photo));

            // Foto kasir muncul di halaman Pengguna & Staf serta di daftar Privat Kasir Live Chat
            $this->actingAs($admin, 'admin')
                ->get('/admin/pengguna')
                ->assertOk()
                ->assertSee($cashier->photo);

            $this->actingAs($admin, 'admin')
                ->getJson('/chat/state?room=barista')
                ->assertOk()
                ->assertJsonPath('threads.0.avatar', asset($cashier->photo));

            // Admin dapat menghapus foto kasir lewat checkbox remove_photo
            $oldPath = public_path($cashier->photo);
            $this->actingAs($admin, 'admin')
                ->put("/admin/pengguna/cashier/{$cashier->id}", [
                    'name' => 'Rina Barista',
                    'email' => 'rina.foto@test.id',
                    'shift' => 'Sore',
                    'remove_photo' => '1',
                ])->assertRedirect(route('admin.users'));

            $cashier->refresh();
            $this->assertNull($cashier->photo);
            $this->assertFileDoesNotExist($oldPath);

            // Admin dapat menghapus permanen akun kasir dan pelanggan, tapi tidak bisa menghapus akunnya sendiri
            $customer = Customer::create([
                'name' => 'Tamu Hapus',
                'email' => 'hapus@test.id',
                'password' => 'rahasia123',
            ]);

            $this->actingAs($admin, 'admin')
                ->delete("/admin/pengguna/cashier/{$cashier->id}")
                ->assertRedirect(route('admin.users'));
            $this->assertDatabaseMissing('cashiers', ['id' => $cashier->id]);

            $this->actingAs($admin, 'admin')
                ->delete("/admin/pengguna/customer/{$customer->id}")
                ->assertRedirect(route('admin.users'));
            $this->assertDatabaseMissing('customers', ['id' => $customer->id]);

            $this->actingAs($admin, 'admin')
                ->delete("/admin/pengguna/admin/{$admin->id}")
                ->assertSessionHasErrors('delete');
            $this->assertDatabaseHas('admins', ['id' => $admin->id]);
        } finally {
            foreach ($createdFiles as $f) {
                if (is_file($f)) @unlink($f);
            }
        }
    }

    public function test_customer_can_reset_own_password_from_forgot_password_page(): void
    {
        config(['mail.default' => 'log']);

        $customer = Customer::create([
            'name' => 'Nadia Reset',
            'email' => 'nadia.reset@test.id',
            'password' => 'sandilama123',
        ]);

        // 1. Minta atur ulang dari /lupa-sandi -> langsung diarahkan ke halaman reset dengan token resmi
        $resp = $this->post('/lupa-sandi', ['email' => 'nadia.reset@test.id']);
        $resp->assertRedirect();
        $resetUrl = $resp->headers->get('Location');
        $this->assertStringContainsString('/atur-ulang-sandi/', $resetUrl);

        // Ekstrak token dari URL
        preg_match('#/atur-ulang-sandi/([^?]+)#', $resetUrl, $m);
        $token = $m[1] ?? '';
        $this->assertNotEmpty($token);

        // 2. Simpan kata sandi baru
        $this->post('/atur-ulang-sandi', [
            'token' => $token,
            'email' => 'nadia.reset@test.id',
            'password' => 'sandibaru999',
            'password_confirmation' => 'sandibaru999',
        ])->assertRedirect(route('login'));

        // 3. Login dengan kata sandi baru berhasil, sandi lama ditolak
        $this->post('/masuk', ['email' => 'nadia.reset@test.id', 'password' => 'sandilama123'])
            ->assertSessionHasErrors('email');

        $this->post('/masuk', ['email' => 'nadia.reset@test.id', 'password' => 'sandibaru999'])
            ->assertRedirect(route('menu'));
    }
}
