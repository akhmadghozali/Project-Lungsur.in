<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\BoostPayment;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\ListingTakedown;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Services\ListingTakedownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListingTakedownAutoBanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $seller;

    private User $reporterOne;

    private User $reporterTwo;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Moderator',
            'role' => 'admin',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->seller = User::factory()->create([
            'name' => 'Penjual Uji',
            'email' => 'penjual.uji@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->reporterOne = User::factory()->create([
            'role' => 'buyer',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->reporterTwo = User::factory()->create([
            'role' => 'buyer',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $this->category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
    }

    public function test_first_and_second_takedown_keep_account_active_and_display_strikes_in_admin(): void
    {
        $listing1 = $this->createListing($this->seller, 'Iklan Melanggar 1');
        $listing2 = $this->createListing($this->seller, 'Iklan Melanggar 2');

        $report1 = $this->createListingReport($this->reporterOne, $listing1);
        $report2 = $this->createListingReport($this->reporterOne, $listing2);

        $response1 = $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $report1));

        $response1->assertRedirect(route('admin.reports.index'));

        $this->seller->refresh();
        $this->assertSame('active', $this->seller->status);
        $this->assertSame(1, $this->seller->takedown_strikes_count);
        $this->assertSame(1, ListingTakedown::where('user_id', $this->seller->id)->count());
        $this->assertSoftDeleted('listings', ['id' => $listing1->id]);

        $adminIndexAfterFirst = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $adminIndexAfterFirst->assertOk()->assertSee('1/3 takedown');

        $adminShowSecond = $this->actingAs($this->admin)->get(route('admin.reports.show', $report2));
        $adminShowSecond->assertOk()->assertSee('1/3 takedown');

        $response2 = $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $report2));

        $response2->assertRedirect(route('admin.reports.index'));

        $this->seller->refresh();
        $this->assertSame('active', $this->seller->status);
        $this->assertNull($this->seller->banned_at);
        $this->assertNull($this->seller->ban_expires_at);
        $this->assertSame(2, $this->seller->takedown_strikes_count);
        $this->assertSame(2, ListingTakedown::where('user_id', $this->seller->id)->count());
        $this->assertSoftDeleted('listings', ['id' => $listing2->id]);

        $adminIndexAfterSecond = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $adminIndexAfterSecond->assertOk()->assertSee('2/3 takedown');
    }

    public function test_third_takedown_triggers_non_expiring_permanent_ban_and_preserves_history(): void
    {
        $soldListing = Listing::create([
            'user_id' => $this->seller->id,
            'buyer_id' => $this->reporterOne->id,
            'category_id' => $this->category->id,
            'title' => 'Barang Terjual Sah',
            'description' => 'Transaksi selesai.',
            'price' => 150000,
            'addresses' => 'Malang',
            'status' => 'sold',
        ]);

        $boostPayment = BoostPayment::create([
            'user_id' => $this->seller->id,
            'listing_id' => $soldListing->id,
            'invoice_code' => 'BST-HIST-001',
            'amount' => 5000,
            'payment_channel' => 'qris',
            'proof_image' => 'boost_proofs/sample.jpg',
            'status' => 'verified',
            'verified_by' => $this->admin->id,
            'verified_at' => now()->subDays(3),
        ]);

        $closedAuction = Auction::create([
            'listing_id' => $soldListing->id,
            'starting_price' => 100000,
            'bid_increment' => 10000,
            'bid_cap' => 200000,
            'start_time' => now()->subDays(5),
            'end_time' => now()->subDays(3),
            'status' => 'closed',
            'winner_id' => $this->reporterOne->id,
        ]);

        $listing1 = $this->createListing($this->seller, 'Pelanggaran 1');
        $listing2 = $this->createListing($this->seller, 'Pelanggaran 2');
        $listing3 = $this->createListing($this->seller, 'Pelanggaran 3');

        $report1 = $this->createListingReport($this->reporterOne, $listing1);
        $report2 = $this->createListingReport($this->reporterOne, $listing2);
        $report3 = $this->createListingReport($this->reporterOne, $listing3);

        $this->actingAs($this->admin)->post(route('admin.reports.take_down', $report1));
        $this->actingAs($this->admin)->post(route('admin.reports.take_down', $report2));

        // Pastikan modal detail pada strike ke-2 menampilkan peringatan ban otomatis.
        $this->actingAs($this->admin)
            ->get(route('admin.reports.show', $report3))
            ->assertOk()
            ->assertSee('2/3 takedown')
            ->assertSee('otomatis diblokir secara permanen');

        $response3 = $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $report3));

        $response3->assertRedirect(route('admin.reports.index'));
        $response3->assertSessionHas('success');

        $this->seller->refresh();
        $this->assertSame('banned', $this->seller->status);
        $this->assertSame(3, $this->seller->takedown_strikes_count);
        $this->assertSame(ListingTakedownService::AUTO_BAN_REASON, $this->seller->ban_reason);
        $this->assertNotNull($this->seller->banned_at);
        $this->assertNull($this->seller->ban_expires_at);
        $this->assertSame($this->admin->id, $this->seller->banned_by);
        $this->assertNull($this->seller->deleted_at);

        // Riwayat iklan dan transaksi tetap tersimpan utuh.
        $this->assertDatabaseHas('users', ['id' => $this->seller->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('listings', ['id' => $soldListing->id, 'status' => 'sold', 'deleted_at' => null]);
        $this->assertDatabaseHas('boost_payments', ['id' => $boostPayment->id, 'status' => 'verified']);
        $this->assertDatabaseHas('auctions', ['id' => $closedAuction->id, 'status' => 'closed', 'winner_id' => $this->reporterOne->id]);
        $this->assertSoftDeleted('listings', ['id' => $listing1->id]);
        $this->assertSoftDeleted('listings', ['id' => $listing2->id]);
        $this->assertSoftDeleted('listings', ['id' => $listing3->id]);

        // Permanent ban tidak kedaluwarsa atau dicabut otomatis.
        $this->travel(2)->years();
        $this->seller->refreshBanStatus();
        $this->get('/');

        $this->seller->refresh();
        $this->assertSame('banned', $this->seller->status);
        $this->assertNull($this->seller->ban_expires_at);
    }

    public function test_permanent_ban_from_third_takedown_overrides_active_temporary_ban_and_cannot_expire(): void
    {
        $this->seller->update([
            'status' => 'suspended',
            'ban_reason' => 'Ban sementara chat',
            'banned_at' => now()->subDay(),
            'ban_expires_at' => now()->addDays(5),
            'banned_by' => $this->admin->id,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $listing = $this->createListing($this->seller, "Iklan Pelanggaran {$i}");
            $report = $this->createListingReport($this->reporterOne, $listing);
            $this->actingAs($this->admin)->post(route('admin.reports.take_down', $report));
        }

        $this->seller->refresh();
        $this->assertSame('banned', $this->seller->status);
        $this->assertNull($this->seller->ban_expires_at);

        // Bahkan setelah masa ban sementara lama terlewati, status harus tetap banned.
        $this->travel(10)->days();
        $this->seller->refreshBanStatus();
        $this->get('/');

        $this->seller->refresh();
        $this->assertSame('banned', $this->seller->status);
        $this->assertNull($this->seller->ban_expires_at);
    }

    public function test_multiple_reports_on_single_listing_count_as_one_strike(): void
    {
        $reporterThree = User::factory()->create([
            'role' => 'buyer',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        $listing = $this->createListing($this->seller, 'Iklan Banyak Laporan');

        $report1 = $this->createListingReport($this->reporterOne, $listing);
        $report2 = $this->createListingReport($this->reporterTwo, $listing);
        $report3 = $this->createListingReport($reporterThree, $listing);

        $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $report1))
            ->assertRedirect(route('admin.reports.index'));

        $this->seller->refresh();
        $this->assertSame(1, $this->seller->takedown_strikes_count);
        $this->assertSame('active', $this->seller->status);
        $this->assertSame(1, ListingTakedown::where('listing_id', $listing->id)->count());

        $this->assertSame('resolved', $report1->fresh()->status);
        $this->assertSame('resolved', $report2->fresh()->status);
        $this->assertSame('resolved', $report3->fresh()->status);
    }

    public function test_pending_ignored_reports_and_seller_self_deleted_listings_do_not_add_strikes(): void
    {
        $pendingListing = $this->createListing($this->seller, 'Iklan Masih Pending');
        $ignoredListing = $this->createListing($this->seller, 'Iklan Diabaikan');
        $selfDeletedListing = $this->createListing($this->seller, 'Iklan Dihapus Sendiri');

        $this->createListingReport($this->reporterOne, $pendingListing);
        $ignoredReport = $this->createListingReport($this->reporterTwo, $ignoredListing);

        $this->actingAs($this->admin)
            ->post(route('admin.reports.ignore', $ignoredReport))
            ->assertRedirect(route('admin.reports.index'));

        $this->actingAs($this->seller)
            ->delete(route('dashboard.listings.destroy', $selfDeletedListing))
            ->assertRedirect();

        $this->seller->refresh();
        $this->assertSame('reviewed', $ignoredReport->fresh()->status);
        $this->assertSoftDeleted('listings', ['id' => $selfDeletedListing->id]);
        $this->assertSame(0, $this->seller->takedown_strikes_count);
        $this->assertSame(0, $this->seller->takedownStrikeCount());
        $this->assertSame(0, ListingTakedown::where('user_id', $this->seller->id)->count());
        $this->assertSame('active', $this->seller->status);
    }

    public function test_repeating_takedown_on_same_report_or_same_listing_does_not_add_strike(): void
    {
        $listing = $this->createListing($this->seller, 'Iklan Uji Idempoten');
        $report = $this->createListingReport($this->reporterOne, $listing);

        $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $report))
            ->assertRedirect(route('admin.reports.index'));

        // Mengulang request takedown pada laporan yang sama.
        $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $report))
            ->assertStatus(422);

        // Jika ada laporan pending tambahan yang dibuat untuk iklan yang sudah diturunkan,
        // memprosesnya tidak boleh menambah strike baru.
        $extraPendingReport = $this->createListingReport($this->reporterTwo, $listing);

        $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $extraPendingReport))
            ->assertRedirect(route('admin.reports.index'));

        app(ListingTakedownService::class)->syncAndEnforceBan($this->seller->fresh(), $this->admin->id);

        $this->seller->refresh();
        $this->assertSame(1, $this->seller->takedown_strikes_count);
        $this->assertSame(1, ListingTakedown::where('user_id', $this->seller->id)->count());
        $this->assertSame('resolved', $extraPendingReport->fresh()->status);
        $this->assertSame('active', $this->seller->status);
    }

    public function test_valid_legacy_takedowns_count_toward_three_strikes_without_double_counting(): void
    {
        // Simulasi 2 riwayat takedown lama yang valid (tanpa baris listing_takedowns awal):
        // - Iklan lama 1 memiliki 2 laporan resolved (tetap dihitung 1 strike).
        // - Iklan lama 2 memiliki 1 laporan resolved (dihitung 1 strike).
        $legacyListing1 = $this->createListing($this->seller, 'Iklan Lama 1');
        $legacyListing1->delete();
        $this->createListingReport($this->reporterOne, $legacyListing1, [
            'status' => 'resolved',
            'resolved_by' => $this->admin->id,
            'resolved_at' => now()->subDays(10),
        ]);
        $this->createListingReport($this->reporterTwo, $legacyListing1, [
            'status' => 'resolved',
            'resolved_by' => $this->admin->id,
            'resolved_at' => now()->subDays(10),
        ]);

        $legacyListing2 = $this->createListing($this->seller, 'Iklan Lama 2');
        $legacyListing2->delete();
        $this->createListingReport($this->reporterOne, $legacyListing2, [
            'status' => 'resolved',
            'resolved_by' => $this->admin->id,
            'resolved_at' => now()->subDays(5),
        ]);

        // Laporan lama yang diabaikan & hapus mandiri tidak boleh ikut terhitung.
        $ignoredOldListing = $this->createListing($this->seller, 'Iklan Lama Diabaikan');
        $this->createListingReport($this->reporterOne, $ignoredOldListing, [
            'status' => 'reviewed',
            'resolved_by' => $this->admin->id,
            'resolved_at' => now()->subDays(4),
        ]);

        $selfDeletedOldListing = $this->createListing($this->seller, 'Iklan Lama Hapus Mandiri');
        $selfDeletedOldListing->delete();

        // Iklan ke-3 masih pending.
        $newListing3 = $this->createListing($this->seller, 'Iklan Pelanggaran Baru');
        $newReport3 = $this->createListingReport($this->reporterOne, $newListing3);

        // Halaman admin harus langsung menampilkan 2/3 takedown dari riwayat valid.
        $this->actingAs($this->admin)
            ->get(route('admin.reports.show', $newReport3))
            ->assertOk()
            ->assertSee('2/3 takedown');

        // Takedown iklan ke-3 langsung memicu permanent ban dan tidak menggandakan riwayat lama.
        $this->actingAs($this->admin)
            ->post(route('admin.reports.take_down', $newReport3))
            ->assertRedirect(route('admin.reports.index'));

        $this->seller->refresh();
        $this->assertSame(3, $this->seller->takedown_strikes_count);
        $this->assertSame(3, ListingTakedown::where('user_id', $this->seller->id)->count());
        $this->assertSame('banned', $this->seller->status);
        $this->assertNull($this->seller->ban_expires_at);
    }

    public function test_migration_backfills_legacy_takedowns_without_duplication(): void
    {
        // Rollback migration fitur ini terlebih dahulu agar dapat mensimulasikan database pra-migrasi.
        Artisan::call('migrate:rollback', ['--step' => 1]);

        $legacyUser = User::factory()->create([
            'role' => 'seller',
            'status' => 'active',
            'verification_status' => 'active',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $listing = $this->createListing($legacyUser, "Legacy Backfill {$i}");
            $listing->delete();

            // 2 laporan resolved pada tiap iklan tetap harus menjadi 1 takedown per iklan.
            $this->createListingReport($this->reporterOne, $listing, [
                'status' => 'resolved',
                'resolved_by' => $this->admin->id,
                'resolved_at' => now()->subDays(10 - $i),
            ]);
            $this->createListingReport($this->reporterTwo, $listing, [
                'status' => 'resolved',
                'resolved_by' => $this->admin->id,
                'resolved_at' => now()->subDays(10 - $i),
            ]);
        }

        Artisan::call('migrate');

        $legacyUser->refresh();
        $this->assertSame(3, $legacyUser->takedown_strikes_count);
        $this->assertSame(3, DB::table('listing_takedowns')->where('user_id', $legacyUser->id)->count());
        $this->assertSame('banned', $legacyUser->status);
        $this->assertNull($legacyUser->ban_expires_at);
    }

    public function test_auto_banned_user_cannot_login_or_access_platform_routes(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $listing = $this->createListing($this->seller, "Iklan Diblokir {$i}");
            $report = $this->createListingReport($this->reporterOne, $listing);
            $this->actingAs($this->admin)->post(route('admin.reports.take_down', $report));
        }

        $this->seller->refresh();
        $this->assertSame('banned', $this->seller->status);

        // Keluar dari sesi admin sebelum menguji percobaan login akun yang diblokir.
        $this->post('/logout');
        $this->assertGuest();

        // 1. Gagal login via JSON & Web form.
        $this->postJson('/login', [
            'email' => $this->seller->email,
            'password' => 'password123',
        ])
            ->assertStatus(403)
            ->assertJsonPath('status', 'account_banned');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $this->seller->email,
            'password' => 'password123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // 2. Sesi aktif yang tersisa diblokir oleh middleware EnsureAccountNotBanned.
        $this->actingAs($this->seller)
            ->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        $this->actingAs($this->seller)
            ->get('/katalog/pasang')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($this->seller)
            ->getJson('/api/conversations')
            ->assertStatus(403)
            ->assertJsonPath('status', 'account_banned');
        $this->assertGuest();

        $this->actingAs($this->seller)
            ->getJson('/chat/api/conversations')
            ->assertStatus(403)
            ->assertJsonPath('status', 'account_banned');
        $this->assertGuest();
    }

    public function test_chat_account_report_ban_flows_remain_unaffected_and_preserve_strikes(): void
    {
        // Beri 1 takedown strike terlebih dahulu pada penjual.
        $violatingListing = $this->createListing($this->seller, 'Iklan Strike Pertama');
        $listingReport = $this->createListingReport($this->reporterOne, $violatingListing);
        $this->actingAs($this->admin)->post(route('admin.reports.take_down', $listingReport));

        $chatListing = $this->createListing($this->seller, 'Iklan Chat Normal');
        $conversation = Conversation::create([
            'listing_id' => $chatListing->id,
            'buyer_id' => $this->reporterOne->id,
            'seller_id' => $this->seller->id,
            'last_message_at' => now(),
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->seller->id,
            'message_text' => 'Pesan tidak pantas',
            'is_read' => false,
        ]);

        // 1. Abaikan laporan chat.
        $ignoredChatReport = Report::create([
            'reporter_id' => $this->reporterOne->id,
            'reported_user_id' => $this->seller->id,
            'report_type' => 'account',
            'conversation_id' => $conversation->id,
            'reported_message_id' => $message->id,
            'reason' => 'Spam',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.account_reports.ignore', $ignoredChatReport))
            ->assertRedirect(route('admin.account_reports.index'));
        $this->assertSame('reviewed', $ignoredChatReport->fresh()->status);
        $this->assertSame('active', $this->seller->fresh()->status);

        // 2. Temporary ban lewat laporan chat tetap bekerja & pulih setelah masa berlaku habis,
        // tanpa menghilangkan 1 strike takedown iklan sebelumnya.
        $tempBanChatReport = Report::create([
            'reporter_id' => $this->reporterOne->id,
            'reported_user_id' => $this->seller->id,
            'report_type' => 'account',
            'conversation_id' => $conversation->id,
            'reported_message_id' => $message->id,
            'reason' => 'Pelecehan atau kata-kata kasar',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.account_reports.temporary_ban', $tempBanChatReport), [
                'ban_reason' => 'Kata kasar di chat',
                'ban_days' => 3,
            ])
            ->assertRedirect(route('admin.account_reports.index'));

        $this->seller->refresh();
        $this->assertSame('suspended', $this->seller->status);
        $this->assertNotNull($this->seller->ban_expires_at);
        $this->assertSame(1, $this->seller->takedown_strikes_count);

        $this->travel(4)->days();
        $this->seller->refreshBanStatus();
        $this->seller->refresh();
        $this->assertSame('active', $this->seller->status);
        $this->assertSame(1, $this->seller->takedown_strikes_count);

        // 3. Permanent ban langsung lewat laporan chat tetap bekerja tanpa menunggu 3 takedown.
        $permBanChatReport = Report::create([
            'reporter_id' => $this->reporterOne->id,
            'reported_user_id' => $this->seller->id,
            'report_type' => 'account',
            'conversation_id' => $conversation->id,
            'reported_message_id' => $message->id,
            'reason' => 'Penipuan',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.account_reports.permanent_ban', $permBanChatReport), [
                'ban_reason' => 'Penipuan terkonfirmasi lewat chat',
            ])
            ->assertRedirect(route('admin.account_reports.index'));

        $this->seller->refresh();
        $this->assertSame('banned', $this->seller->status);
        $this->assertSame('Penipuan terkonfirmasi lewat chat', $this->seller->ban_reason);
        $this->assertNull($this->seller->ban_expires_at);
        $this->assertSame('resolved', $permBanChatReport->fresh()->status);
    }

    private function createListing(User $owner, string $title): Listing
    {
        return Listing::create([
            'user_id' => $owner->id,
            'category_id' => $this->category->id,
            'title' => $title,
            'description' => 'Deskripsi iklan uji coba.',
            'price' => 100000,
            'addresses' => 'Malang',
            'status' => 'available',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createListingReport(User $reporter, Listing $listing, array $overrides = []): Report
    {
        return Report::create(array_merge([
            'reporter_id' => $reporter->id,
            'reported_listing_id' => $listing->id,
            'reported_user_id' => $listing->user_id,
            'report_type' => 'listing',
            'reason' => 'Indikasi penipuan',
            'details' => 'Laporan uji coba.',
            'status' => 'pending',
        ], $overrides));
    }
}
