<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtorisasiBukuTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function kategori(): Kategori
    {
        return Kategori::create(['nama' => 'Pemrograman']);
    }

    public function test_admin_dan_pembaca_melihat_daftar(): void
    {
        $this->actingAs($this->akun('admin'))->get('/buku')->assertOk();
        $this->actingAs($this->akun('pembaca'))->get('/buku')->assertOk();
    }

    public function test_pembaca_tidak_melihat_fungsi_tulis(): void
    {
        $this->actingAs($this->akun('pembaca'))->get('/buku')
            ->assertDontSee('Tambah Buku')->assertDontSee('Hapus');
    }

    public function test_pembaca_ditolak_di_route_tulis(): void
    {
        $kategori = $this->kategori();
        $buku = Buku::create(['kode' => 'BK001', 'judul' => 'Dasar PHP', 'kategori_id' => $kategori->id]);
        $pembaca = $this->akun('pembaca');

        $this->actingAs($pembaca)->get('/buku/create')->assertForbidden();
        $this->actingAs($pembaca)->post('/buku', [
            'kode' => 'BK999', 'judul' => 'X', 'kategori_id' => $kategori->id,
        ])->assertForbidden();
        $this->actingAs($pembaca)->delete("/buku/{$buku->id}")->assertForbidden();

        $this->assertSame(1, Buku::count());
    }

    public function test_admin_boleh_tulis_dan_kode_duplikat_ditolak(): void
    {
        $kategori = $this->kategori();
        $admin = $this->akun('admin');

        $this->actingAs($admin)->get('/buku/create')->assertOk();
        $this->actingAs($admin)->post('/buku', [
            'kode' => 'BK001', 'judul' => 'Dasar PHP', 'kategori_id' => $kategori->id,
        ])->assertRedirect(route('buku.index'));

        $this->actingAs($admin)->post('/buku', [
            'kode' => 'BK001', 'judul' => 'Lain', 'kategori_id' => $kategori->id,
        ])->assertSessionHasErrors('kode');

        $this->assertSame(1, Buku::count());
    }

    public function test_judul_html_di_escape(): void
    {
        $kategori = $this->kategori();
        Buku::create(['kode' => 'BK002', 'judul' => '<b>Uji</b>', 'kategori_id' => $kategori->id]);

        $this->actingAs($this->akun('admin'))->get('/buku')
            ->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false)
            ->assertDontSee('<b>Uji</b>', false);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/buku')->assertRedirect('/login');
    }
}
