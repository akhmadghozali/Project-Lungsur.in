<?php

namespace Tests\Feature;

use App\Models\BoostPayment;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBoostPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $seller;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->seller = User::factory()->create([
            'role' => 'seller',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->listing = Listing::create([
            'user_id' => $this->seller->id,
            'category_id' => $category->id,
            'title' => 'Monitor 24 Inch',
            'description' => 'Kondisi mulus siap pakai.',
            'price' => 850000,
            'addresses' => 'Jl. Soekarno Hatta, Malang',
            'status' => 'available',
        ]);
    }

    public function test_admin_cannot_reprocess_already_verified_boost_payment(): void
    {
        $payment = BoostPayment::create([
            'user_id' => $this->seller->id,
            'listing_id' => $this->listing->id,
            'invoice_code' => 'BST-20261208-AAAAA',
            'amount' => 5000,
            'payment_channel' => 'qris',
            'proof_image' => 'boost_proofs/sample.jpg',
            'status' => 'verified',
            'verified_by' => $this->admin->id,
            'verified_at' => now()->subDay(),
        ]);

        $approveResponse = $this->actingAs($this->admin)
            ->post(route('admin.payments.boost.approve', $payment));

        $approveResponse->assertRedirect(route('admin.payments.boost'));
        $approveResponse->assertSessionHas('warning');

        $rejectResponse = $this->actingAs($this->admin)
            ->post(route('admin.payments.boost.reject', $payment), [
                'rejection_note' => 'Tes tolak ulang',
            ]);

        $rejectResponse->assertRedirect(route('admin.payments.boost'));
        $rejectResponse->assertSessionHas('warning');
        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_admin_handles_boost_payment_for_deleted_listing_without_500(): void
    {
        $payment = BoostPayment::create([
            'user_id' => $this->seller->id,
            'listing_id' => $this->listing->id,
            'invoice_code' => 'BST-20261208-BBBBB',
            'amount' => 5000,
            'payment_channel' => 'qris',
            'proof_image' => 'boost_proofs/sample.jpg',
            'status' => 'pending',
        ]);

        $this->listing->delete();

        $approveResponse = $this->actingAs($this->admin)
            ->post(route('admin.payments.boost.approve', $payment));

        $approveResponse->assertRedirect(route('admin.payments.boost'));
        $approveResponse->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        $rejectResponse = $this->actingAs($this->admin)
            ->post(route('admin.payments.boost.reject', $payment), [
                'rejection_note' => 'Iklan sudah dihapus.',
            ]);

        $rejectResponse->assertRedirect(route('admin.payments.boost'));
        $rejectResponse->assertSessionHas('warning');
        $this->assertSame('rejected', $payment->fresh()->status);
    }

    public function test_all_admin_pages_render_with_mobile_account_reports_navigation(): void
    {
        $routes = [
            route('admin.dashboard'),
            route('admin.verifications.index'),
            route('admin.payments.boost'),
            route('admin.payments.auction'),
            route('admin.reports.index'),
            route('admin.account_reports.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertStatus(200);
            $response->assertSee('Menu Admin Mobile', false);
            $response->assertSee(route('admin.account_reports.index'), false);
        }
    }
}
