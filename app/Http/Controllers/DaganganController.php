<?php

namespace App\Http\Controllers;

use App\Models\AuctionBid;
use App\Models\Category;
use App\Models\User;
use App\Models\WantedAd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DaganganController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $mode = $user->getActiveMode();

        // Hitung jumlah dari sumber yang sama persis dengan DashboardController (hanya aktif, non-arsip)
        $myListingsCount = $user->listings()->where('status', '!=', 'archived')->count();

        $myListings = $user->listings()
            ->where('status', '!=', 'archived')
            ->with(['category', 'images', 'buyer', 'latestBoostPayment', 'auction.latestPayment'])
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $archivedListings = $user->listings()
            ->where('status', 'archived')
            ->with(['category', 'images', 'auction.highestBid.user'])
            ->latest('updated_at')
            ->get();
        $archivedListingsCount = $archivedListings->count();

        $myAuctions = $user->listings()
            ->where('status', '!=', 'archived')
            ->whereHas('auction', function ($q) {
                $q->whereIn('status', ['active', 'pending_approval', 'pending_payment']);
            })
            ->with(['auction.highestBid.user', 'auction.bids', 'images', 'category'])
            ->latest()
            ->get();
        $myAuctionsCount = $myAuctions->count();

        $archivedAuctions = $user->listings()
            ->whereHas('auction', function ($q) {
                $q->where('status', 'closed');
            })
            ->with(['auction.highestBid.user', 'auction.winner', 'auction.bids', 'images', 'category'])
            ->latest('updated_at')
            ->get();
        $archivedAuctionsCount = $archivedAuctions->count();

        $categories = Category::orderBy('name')->get();

        $wantedOpportunities = WantedAd::active()
            ->where('user_id', '!=', $user->id)
            ->with(['user', 'category'])
            ->latest()
            ->take(12)
            ->get();

        $myActiveListings = $user->listings()
            ->where('status', 'available')
            ->orderBy('title')
            ->get();

        $buyers = User::whereHas('buyerConversations', function ($query) use ($user) {
            $query->where('seller_id', $user->id);
        })
            ->where('id', '!=', $user->id)
            ->orderBy('name')
            ->get();

        // Data pendukung jika dibuka saat Mode Pembeli
        $myBids = AuctionBid::with(['auction.listing.images', 'auction.highestBid'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(12)
            ->get();

        $myBidsCount = AuctionBid::where('user_id', $user->id)
            ->distinct('auction_id')
            ->count('auction_id');

        $myWantedAds = $user->wantedAds()
            ->with('category')
            ->latest()
            ->get();
        $myWantedAdsCount = $myWantedAds->count();

        $purchasedListings = $user->purchasedListings()
            ->with(['user', 'category', 'images'])
            ->latest()
            ->take(6)
            ->get();

        $wonAuctions = $user->wonAuctions()
            ->with(['listing.category', 'listing.images', 'highestBid'])
            ->latest()
            ->take(6)
            ->get();

        $activeTab = $request->query('tab', $mode === 'seller' ? 'dagangan' : 'lelang');

        return view('dagangan.index', compact(
            'user',
            'mode',
            'activeTab',
            'myListingsCount',
            'myListings',
            'archivedListings',
            'archivedListingsCount',
            'myAuctionsCount',
            'myAuctions',
            'archivedAuctions',
            'archivedAuctionsCount',
            'categories',
            'wantedOpportunities',
            'myActiveListings',
            'buyers',
            'myBids',
            'myBidsCount',
            'myWantedAds',
            'myWantedAdsCount',
            'purchasedListings',
            'wonAuctions'
        ));
    }
}