<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\PesananOnsite;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CibroOperationsTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    private Pengguna $cashier;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'nama_pengguna' => 'Admin Cibro',
            'username' => 'admin',
            'password_hash' => Hash::make('secret-pass'),
            'role' => 'ADMIN',
            'status_akun' => true,
        ]);
        $this->cashier = Pengguna::create([
            'nama_pengguna' => 'Kasir Cibro',
            'username' => 'kasir',
            'password_hash' => Hash::make('secret-pass'),
            'role' => 'KASIR',
            'status_akun' => true,
        ]);
        $category = KategoriMenu::create(['nama_kategori' => 'Coffee']);
        $this->menu = Menu::create([
            'id_kategori' => $category->id_kategori,
            'nama_menu' => 'Aren Latte',
            'harga' => 28000,
            'status_ketersediaan' => 'AVAILABLE',
        ]);
    }

    public function test_active_staff_can_log_in_but_disabled_accounts_cannot(): void
    {
        $this->post(route('login.store'), ['username' => 'kasir', 'password' => 'secret-pass'])
            ->assertRedirect(route('panel.dashboard'));
        $this->assertAuthenticatedAs($this->cashier);

        auth()->logout();
        $this->cashier->update(['status_akun' => false]);
        $this->post(route('login.store'), ['username' => 'kasir', 'password' => 'secret-pass'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_cashier_can_record_cash_sale_with_server_calculated_total_and_change(): void
    {
        $this->actingAs($this->cashier)
            ->post(route('panel.pos.store'), [
                'uang_diterima' => 100000,
                'items' => [['id_menu' => $this->menu->id_menu, 'jumlah' => 2, 'catatan_pesanan' => 'Less sweet']],
            ])
            ->assertRedirect();

        $transaction = Transaksi::with('detail')->firstOrFail();
        $this->assertSame('56000.00', $transaction->total_pembayaran);
        $this->assertSame('44000.00', $transaction->kembalian);
        $this->assertSame('Less sweet', $transaction->detail->first()->catatan_pesanan);
    }

    public function test_unavailable_menu_is_rejected_at_checkout(): void
    {
        $this->menu->update(['status_ketersediaan' => 'UNAVAILABLE']);

        $this->actingAs($this->cashier)
            ->post(route('panel.pos.store'), [
                'uang_diterima' => 50000,
                'items' => [['id_menu' => $this->menu->id_menu, 'jumlah' => 1]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('TRANSAKSI', 0);
    }

    public function test_cashier_cannot_complete_a_sale_with_insufficient_cash(): void
    {
        $this->actingAs($this->cashier)
            ->post(route('panel.pos.store'), [
                'uang_diterima' => 27000,
                'items' => [['id_menu' => $this->menu->id_menu, 'jumlah' => 1]],
            ])
            ->assertSessionHasErrors('uang_diterima');

        $this->assertDatabaseCount('TRANSAKSI', 0);
    }

    public function test_dine_in_order_stays_unpaid_until_cashier_confirms_payment(): void
    {
        $this->post(route('orders.store'), [
            'nama_pelanggan' => 'Nara',
            'items' => [[
                'id_menu' => $this->menu->id_menu,
                'jumlah' => 1,
                'catatan_pesanan' => 'Oat milk',
            ]],
        ])->assertRedirect();

        $order = PesananOnsite::with('detail')->firstOrFail();
        $this->assertSame('MENUNGGU_KASIR', $order->status_pesanan);
        $this->assertSame('Oat milk', $order->detail->first()->catatan_pesanan);
        $this->assertDatabaseCount('TRANSAKSI', 0);

        $this->actingAs($this->cashier)
            ->get(route('panel.onsite.ticket', $order))
            ->assertOk()
            ->assertSee('Oat milk');

        $this->actingAs($this->cashier)
            ->post(route('panel.onsite.fulfill', $order), ['uang_diterima' => 30000])
            ->assertRedirect();

        $this->assertSame('SELESAI', $order->fresh()->status_pesanan);
        $this->assertDatabaseCount('TRANSAKSI', 1);
    }

    public function test_only_admin_can_correct_a_stored_transaction_and_reason_is_audited(): void
    {
        $transaction = $this->makeTransaction();

        $this->actingAs($this->cashier)
            ->post(route('panel.transactions.correct', $transaction), ['alasan_koreksi' => 'Kesalahan input'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('panel.transactions.correct', $transaction), [
                'action' => 'cancel',
                'alasan_koreksi' => 'Kesalahan input kasir',
            ])
            ->assertSessionHasNoErrors();

        $transaction->refresh();
        $this->assertSame('DIBATALKAN', $transaction->status_transaksi);
        $this->assertSame($this->admin->id_pengguna, $transaction->id_admin_koreksi);
        $this->assertSame('Kesalahan input kasir', $transaction->alasan_koreksi);
        $this->assertNotNull($transaction->waktu_koreksi);
    }

    public function test_admin_can_adjust_transaction_quantities_using_historical_prices(): void
    {
        $transaction = $this->makeTransaction();
        $detail = DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_menu' => $this->menu->id_menu,
            'jumlah' => 1,
            'harga_satuan' => 28000,
        ]);

        $this->actingAs($this->admin)
            ->post(route('panel.transactions.correct', $transaction), [
                'action' => 'adjust',
                'alasan_koreksi' => 'Jumlah item salah input',
                'uang_diterima' => 60000,
                'items' => [[
                    'id_detail_transaksi' => $detail->id_detail_transaksi,
                    'jumlah' => 2,
                ]],
            ])
            ->assertSessionHasNoErrors();

        $transaction->refresh();
        $this->assertSame('SELESAI', $transaction->status_transaksi);
        $this->assertSame('56000.00', $transaction->total_pembayaran);
        $this->assertSame('4000.00', $transaction->kembalian);
        $this->assertSame('2', (string) $detail->fresh()->jumlah);
        $this->assertSame($this->admin->id_pengguna, $transaction->id_admin_koreksi);
        $this->assertNotNull($transaction->waktu_koreksi);
    }

    public function test_stock_mutation_cannot_create_negative_stock(): void
    {
        $ingredient = BahanBaku::create([
            'nama_bahan' => 'Susu segar',
            'satuan' => 'ml',
            'stok_saat_ini' => 500,
            'batas_minimum' => 100,
        ]);

        $this->actingAs($this->admin)
            ->post(route('panel.inventory.mutation', $ingredient), [
                'jenis_mutasi' => 'KELUAR',
                'jumlah' => 501,
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame('500.000', $ingredient->fresh()->stok_saat_ini);
        $this->assertSame(0, MutasiStok::count());
    }

    public function test_report_respects_the_requested_date_range(): void
    {
        $this->makeTransaction(['waktu_transaksi' => now()->startOfDay()]);
        $this->makeTransaction(['waktu_transaksi' => now()->subDays(10)]);

        $this->actingAs($this->admin)
            ->get(route('panel.reports', ['from' => today()->toDateString(), 'to' => today()->toDateString()]))
            ->assertOk()
            ->assertSee('Rp 28.000')
            ->assertDontSee('Rp 56.000');

        $this->actingAs($this->admin)
            ->get(route('panel.reports', ['to' => today()->subDays(10)->toDateString()]))
            ->assertOk();
    }

    public function test_admin_panel_pages_render(): void
    {
        $transaction = $this->makeTransaction();

        foreach ([
            'panel.dashboard',
            'panel.pos',
            'panel.menu',
            'panel.onsite',
            'panel.transactions',
            'panel.inventory',
            'panel.reports',
            'panel.users',
        ] as $routeName) {
            $this->actingAs($this->admin)->get(route($routeName))->assertOk();
        }

        $this->actingAs($this->admin)->get(route('panel.receipt', $transaction))->assertOk();
        $this->actingAs($this->admin)->get(route('panel.transaction.ticket', $transaction))->assertOk();
    }

    private function makeTransaction(array $attributes = []): Transaksi
    {
        return Transaksi::create(array_merge([
            'id_kasir' => $this->cashier->id_pengguna,
            'nomor_transaksi' => 'TEST-'.uniqid(),
            'waktu_transaksi' => now(),
            'total_pembayaran' => 28000,
            'uang_diterima' => 30000,
            'kembalian' => 2000,
            'metode_pembayaran' => 'TUNAI',
            'status_transaksi' => 'SELESAI',
        ], $attributes));
    }
}
