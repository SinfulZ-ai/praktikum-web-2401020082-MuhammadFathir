<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BukuFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $pemrograman;
    private Kategori $basisData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pembaca = User::factory()->create(['role' => 'pembaca']);

        $this->pemrograman = Kategori::create(['nama' => 'Pemrograman']);
        $this->basisData = Kategori::create(['nama' => 'Basis Data']);

        Buku::create(['kode' => 'BK001', 'judul' => 'Dasar PHP', 'kategori_id' => $this->pemrograman->id]);
        Buku::create(['kode' => 'BK002', 'judul' => 'Belajar Laravel', 'kategori_id' => $this->pemrograman->id]);
    }

    public function test_pembaca_cari_laravel_hanya_bk002_tanpa_aksi(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari=Laravel')
            ->assertOk()
            ->assertSee('BK002')
            ->assertDontSee('BK001')
            ->assertDontSee('Aksi')
            ->assertDontSee('Tambah Buku');
    }

    public function test_admin_cari_laravel_melihat_aksi(): void
    {
        $this->actingAs($this->admin)->get('/buku?cari=Laravel')
            ->assertOk()
            ->assertSee('BK002')
            ->assertDontSee('BK001')
            ->assertSee('Aksi')
            ->assertSee('Tambah Buku');
    }

    public function test_filter_kategori_pemrograman_menampilkan_dua_buku(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?kategori_id='.$this->pemrograman->id)
            ->assertOk()->assertSee('BK001')->assertSee('BK002');
    }

    public function test_tanpa_parameter_menampilkan_semua_buku(): void
    {
        $this->actingAs($this->pembaca)->get('/buku')
            ->assertOk()->assertSee('BK001')->assertSee('BK002');
    }

    public function test_hasil_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda')
            ->assertOk()->assertSee('Buku tidak ditemukan.');
    }

    public function test_cari_lebih_dari_100_karakter_ditolak_dengan_pesan(): void
    {
        $this->actingAs($this->pembaca)->from('/buku')
            ->get('/buku?cari='.str_repeat('a', 101))
            ->assertRedirect('/buku')
            ->assertSessionHasErrors('cari');
    }

    public function test_kategori_tidak_ada_ditolak(): void
    {
        $this->actingAs($this->pembaca)->from('/buku')->get('/buku?kategori_id=99')
            ->assertRedirect('/buku')
            ->assertSessionHasErrors('kategori_id');
    }

    public function test_pesan_validasi_tampil_di_halaman(): void
    {
        $this->actingAs($this->pembaca)->from('/buku')->followingRedirects()
            ->get('/buku?kategori_id=99')
            ->assertSee('Kategori yang dipilih tidak ada.');
    }

    public function test_karakter_wildcard_diperlakukan_sebagai_teks_biasa(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari=%25')
            ->assertOk()->assertSee('Buku tidak ditemukan.')->assertDontSee('BK001');

        $this->actingAs($this->pembaca)->get('/buku?cari=_')
            ->assertOk()->assertSee('Buku tidak ditemukan.');

        Buku::create(['kode' => 'BK003', 'judul' => 'Diskon 50% Laravel', 'kategori_id' => $this->pemrograman->id]);

        $this->actingAs($this->pembaca)->get('/buku?cari=50%25')
            ->assertOk()->assertSee('BK003')->assertDontSee('BK001');
    }

    public function test_kata_kunci_html_di_escape(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari=%3Cb%3E')
            ->assertOk()->assertSee('&lt;b&gt;', false)->assertDontSee('<b>', false);
    }

    public function test_pengunjung_tanpa_login_dialihkan(): void
    {
        $this->get('/buku?cari=Laravel')->assertRedirect('/login');
    }

    public function test_pembaca_tidak_bisa_menulis(): void
    {
        $this->actingAs($this->pembaca)->get('/buku/create')->assertForbidden();

        $this->actingAs($this->pembaca)
            ->post('/buku', ['kode' => 'BK900', 'judul' => 'Uji', 'kategori_id' => $this->pemrograman->id])
            ->assertForbidden();

        $this->assertDatabaseCount('bukus', 2);
    }

    public function test_admin_masih_bisa_menambah_buku(): void
    {
        $this->actingAs($this->admin)
            ->post('/buku', ['kode' => 'BK010', 'judul' => 'Basis Data Dasar', 'kategori_id' => $this->basisData->id])
            ->assertRedirect('/buku');

        $this->assertDatabaseHas('bukus', ['kode' => 'BK010']);
    }
}
