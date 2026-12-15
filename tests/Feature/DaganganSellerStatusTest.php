<?php

namespace Tests\Feature;

use App\Models\BoostPayment;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DaganganSellerStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;
    private User $buyer;
    private User $otherBuyer;
    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create([
            'name' => 'Penjual Uji',
            'role' => 'seller',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->buyer = User::factory()->create([
            'name' => 'Pembeli Uji',
            'role' => 'buyer',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->otherBuyer = User::factory()->create([
            'name' => 'Pembeli Lain',
            'role' => 'buyer',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
    }

    private function createListing(array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'user_id' => $this->seller->id,
            'category_id' => $this->category->id,
            'title' => 'Kipas Angin Kos',
            'description' => 'Kondisi sangat baik dan terawat.',
            'price' => 150000,
            'addresses' => 'Jl. Veteran, Malang',
            'status' => 'available',
            'is_boosted' => false,
            'boosted_until' => null,
        ], $overrides));
    }

    public function test_dagangan_saya_dan_dashboard_tidak_menampilkan_arsip_atau_aksi_edit_hapus_pada_iklan_terjual(): void
    {
        $available = $this->createListing(['title' => 'Meja Belajar Kayu']);
        $sold = $this->createListing([
            'title' => 'Lampu Belajar LED',
            'status' => 'sold',
            'buyer_id' => $this->buyer->id,
        ]);
        $this->createListing([
            'title' => 'Iklan Arsip Lama',
            'status' => 'archived',
        ]);

        Conversation::create([
            'listing_id' => $available->id,
            'seller_id' => $this->seller->id,
            'buyer_id' => $this->buyer->id,
        ]);

        foreach ([route('dagangan.index'), route('dashboard', ['tab' => 'dagangan'])] as $url) {
            $response = $this->actingAs($this->seller)
                ->withSession(['user_mode' => 'seller'])
                ->get($url);

            $response->assertStatus(200);
            $response->assertSee('Meja Belajar Kayu');
            $response->assertSee('Lampu Belajar LED');
            $response->assertSee('Konfirmasi Barang Terjual?');
            $response->assertSee('Terjual');
            $response->assertDontSee('Terjual Permanen');
            $response->assertSee('Pembeli: Pembeli Uji');

            // Fitur arsip dan Jadikan Tersedia hilang
            $response->assertDontSee('Arsipkan');
            $response->assertDontSee('Arsip Iklan Selesai');
            $response->assertDontSee('Jadikan Tersedia');
            $response->assertDontSee('Iklan Arsip Lama');
            $response->assertDontSee('>Aktifkan<', false);

            // Iklan available tetap memiliki tombol Edit & Hapus; iklan sold tidak memilikinya
            $response->assertSee(route('iklan.edit', $available->id), false);
            $response->assertDontSee(route('iklan.edit', $sold->id), false);
            $response->assertDontSee(route('dashboard.listings.destroy', $sold->id), false);
        }
    }

    public function test_menandai_terjual_menghentikan_boost_tanpa_hapus_pembayaran_dan_tercatat_di_riwayat_pembeli_dan_penjual(): void
    {
        $listing = $this->createListing([
            'title' => 'Monitor 24 Inch Boosted',
            'is_boosted' => true,
            'boosted_until' => now()->addDays(25),
        ]);

        $boostPayment = BoostPayment::create([
            'user_id' => $this->seller->id,
            'listing_id' => $listing->id,
            'invoice_code' => 'BST-20261215-KEEP1',
            'amount' => 5000,
            'payment_channel' => 'qris',
            'proof_image' => 'boost_proofs/sample.jpg',
            'status' => 'verified',
            'verified_by' => $this->admin->id,
            'verified_at' => now()->subDays(5),
        ]);

        Conversation::create([
            'listing_id' => $listing->id,
            'seller_id' => $this->seller->id,
            'buyer_id' => $this->buyer->id,
        ]);

        $response = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->from(route('dagangan.index'))
            ->patch(route('dashboard.listings.status', $listing), [
                'status' => 'sold',
                'buyer_id' => $this->buyer->id,
            ]);

        $response->assertRedirect(route('dagangan.index') . '#listing-' . $listing->id);
        $response->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame('sold', $fresh->status);
        $this->assertSame($this->buyer->id, $fresh->buyer_id);
        $this->assertSame($this->seller->id, $fresh->user_id);
        $this->assertFalse($fresh->is_boosted);
        $this->assertNull($fresh->boosted_until);
        $this->assertFalse($fresh->isCurrentlyBoosted());

        // Catatan pembayaran Boost tetap utuh di database
        $this->assertDatabaseHas('boost_payments', [
            'id' => $boostPayment->id,
            'invoice_code' => 'BST-20261215-KEEP1',
            'status' => 'verified',
        ]);

        // Pembeli melihatnya pada bagian Barang yang Dibeli
        $buyerHistory = $this->actingAs($this->buyer)
            ->withSession(['user_mode' => 'buyer'])
            ->get(route('dashboard.history'));

        $buyerHistory->assertStatus(200);
        $buyerHistory->assertSee('Barang yang Dibeli');
        $buyerHistory->assertSee('Monitor 24 Inch Boosted');
        $buyerHistory->assertSee('Penjual Uji');

        // Penjual melihatnya pada bagian Barang yang Terjual
        $sellerHistory = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->get(route('dashboard.history'));

        $sellerHistory->assertStatus(200);
        $sellerHistory->assertSee('Barang yang Terjual');
        $sellerHistory->assertSee('Monitor 24 Inch Boosted');
        $sellerHistory->assertSee('Pembeli Uji');
    }

    public function test_status_sold_bersifat_permanen_tidak_bisa_diubah_diedit_atau_dihapus_di_backend(): void
    {
        $listing = $this->createListing([
            'title' => 'Kursi Ergonomis',
            'status' => 'sold',
            'buyer_id' => $this->buyer->id,
            'is_boosted' => false,
            'boosted_until' => null,
        ]);

        ListingImage::create([
            'listing_id' => $listing->id,
            'image_url' => 'listings/dummy.webp',
            'is_primary' => true,
        ]);

        Conversation::create([
            'listing_id' => $listing->id,
            'seller_id' => $this->seller->id,
            'buyer_id' => $this->otherBuyer->id,
        ]);

        // 1. Tidak bisa ubah status ke available/archived/booked/sold ulang
        foreach (['available', 'archived', 'booked', 'sold'] as $attemptedStatus) {
            $resp = $this->actingAs($this->seller)
                ->withSession(['user_mode' => 'seller'])
                ->from(route('dagangan.index'))
                ->patch(route('dashboard.listings.status', $listing), [
                    'status' => $attemptedStatus,
                    'buyer_id' => $this->otherBuyer->id,
                ]);

            $resp->assertSessionHas('warning');
            $this->assertSame('sold', $listing->fresh()->status);
            $this->assertSame($this->buyer->id, $listing->fresh()->buyer_id);
        }

        // 2. Tidak bisa buka halaman edit iklan sold
        $editResp = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->get(route('iklan.edit', $listing));

        $editResp->assertRedirect(route('dagangan.index'));
        $editResp->assertSessionHas('warning');

        // 3. Tidak bisa update langsung via PUT /katalog/{listing}
        $updateResp = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->put(route('iklan.update', $listing), [
                'title' => 'Judul Diubah Paksa',
                'price' => '200000',
                'condition' => 'bekas_baik',
                'category_id' => $this->category->id,
                'addresses' => 'Malang',
                'description' => 'Mencoba ubah barang terjual.',
            ]);

        $updateResp->assertRedirect(route('dagangan.index'));
        $updateResp->assertSessionHas('warning');
        $this->assertSame('Kursi Ergonomis', $listing->fresh()->title);

        // 4. Tidak bisa hapus langsung via DELETE /dashboard/listings/{listing}
        $deleteResp = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->from(route('dagangan.index'))
            ->delete(route('dashboard.listings.destroy', $listing));

        $deleteResp->assertRedirect(route('dagangan.index'));
        $deleteResp->assertSessionHas('warning');
        $this->assertNotNull($listing->fresh());
        $this->assertNull($listing->fresh()->deleted_at);
    }

    public function test_penjual_tidak_bisa_mengarsipkan_atau_mengaktifkan_kembali_iklan_arsip(): void
    {
        $available = $this->createListing(['title' => 'Rak Sepatu Minimalis']);
        $archived = $this->createListing(['title' => 'Dispenser Lama', 'status' => 'archived']);

        $respArchive = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->from(route('dagangan.index'))
            ->patch(route('dashboard.listings.status', $available), [
                'status' => 'archived',
            ]);

        $respArchive->assertSessionHasErrors('status');
        $this->assertSame('available', $available->fresh()->status);

        $respReactivate = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->from(route('dagangan.index'))
            ->patch(route('dashboard.listings.status', $archived), [
                'status' => 'available',
            ]);

        $respReactivate->assertSessionHas('warning');
        $this->assertSame('archived', $archived->fresh()->status);
    }

    public function test_iklan_terjual_tidak_bisa_diajukan_atau_disetujui_boost(): void
    {
        $soldListing = $this->createListing([
            'title' => 'Rice Cooker Mini',
            'status' => 'sold',
            'buyer_id' => $this->buyer->id,
        ]);

        $createResp = $this->actingAs($this->seller)
            ->withSession(['user_mode' => 'seller'])
            ->get(route('boost.create', $soldListing));

        $createResp->assertRedirect(route('dagangan.index'));
        $createResp->assertSessionHas('warning');

        $payment = BoostPayment::create([
            'user_id' => $this->seller->id,
            'listing_id' => $soldListing->id,
            'invoice_code' => 'BST-20261215-SOLD1',
            'amount' => 5000,
            'payment_channel' => 'qris',
            'proof_image' => 'boost_proofs/sample.jpg',
            'status' => 'pending',
        ]);

        $approveResp = $this->actingAs($this->admin)
            ->post(route('admin.payments.boost.approve', $payment));

        $approveResp->assertRedirect(route('admin.payments.boost'));
        $approveResp->assertSessionHas('warning');

        $freshListing = $soldListing->fresh();
        $this->assertSame('sold', $freshListing->status);
        $this->assertFalse($freshListing->is_boosted);
        $this->assertNull($freshListing->boosted_until);
        $this->assertSame('pending', $payment->fresh()->status);
    }
}
