<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Services\ListingTakedownService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    // Menyimpan laporan dari pengguna
    public function store(Request $request, Listing $listing)
    {
        abort_if(
            $listing->user_id === Auth::id(),
            403,
            'Anda tidak dapat melaporkan iklan sendiri.'
        );

        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                Rule::in([
                    'Indikasi penipuan',
                    'Foto tidak pantas / bukan barang asli',
                    'Harga tidak wajar',
                    'Spam / iklan ganda',
                    'Barang terlarang',
                    'Lainnya',
                ]),
            ],
            'details' => 'nullable|string|max:1000',
        ]);

        $duplicateReport = Report::where('report_type', 'listing')
            ->where('reporter_id', Auth::id())
            ->where('reported_listing_id', $listing->id)
            ->where('status', 'pending')
            ->exists();

        if ($duplicateReport) {
            return back()->with('error', 'Anda sudah melaporkan iklan ini dan laporan masih menunggu pemeriksaan.');
        }

        Report::create([
            'reporter_id' => Auth::id(),
            'reported_listing_id' => $listing->id,
            'reported_user_id' => $listing->user_id,
            'report_type' => 'listing',
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Laporan berhasil dikirim.');
    }

    public function index(ListingTakedownService $takedownService)
    {
        $reports = Report::where('report_type', 'listing')
            ->with(['reporter', 'reportedListing.user', 'reportedUser'])
            ->latest()
            ->paginate(10);

        $ownerIds = $reports->getCollection()
            ->map(fn (Report $report) => $report->reportedListing?->user_id ?? $report->reported_user_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $strikeCounts = $takedownService->getStrikeCountsForUserIds($ownerIds);
        $strikeLimit = ListingTakedownService::AUTO_BAN_STRIKE_LIMIT;

        return view('admin.reports.listings.index', compact('reports', 'strikeCounts', 'strikeLimit'));
    }

    public function show(Report $report, ListingTakedownService $takedownService)
    {
        abort_if($report->report_type !== 'listing', 404);

        $report->load(['reporter', 'reportedListing.images', 'reportedListing.user', 'reportedUser', 'resolver']);

        $sameListingReports = Report::where('report_type', 'listing')
            ->where('reported_listing_id', $report->reported_listing_id)
            ->count();

        $ownerId = $report->reportedListing?->user_id ?? $report->reported_user_id;
        $listingOwner = $report->reportedListing?->user
            ?? $report->reportedUser
            ?? ($ownerId ? User::withTrashed()->find($ownerId) : null);

        $ownerStrikeCount = $listingOwner
            ? $takedownService->getUserStrikeCount($listingOwner)
            : 0;
        $strikeLimit = ListingTakedownService::AUTO_BAN_STRIKE_LIMIT;

        return view('admin.reports.listings.show', compact(
            'report',
            'sameListingReports',
            'listingOwner',
            'ownerStrikeCount',
            'strikeLimit'
        ));
    }

    public function ignore(Report $report)
    {
        abort_if($report->report_type !== 'listing', 404);
        abort_if($report->status !== 'pending', 422, 'Laporan ini sudah ditangani.');

        $report->update([
            'status'      => 'reviewed',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        return redirect()->route('admin.reports.index')
            ->with('success', 'Laporan berhasil diabaikan.');
    }

    public function takeDown(Report $report, ListingTakedownService $takedownService)
    {
        $result = $takedownService->takeDownFromReport($report, (int) Auth::id());
        $limit = ListingTakedownService::AUTO_BAN_STRIKE_LIMIT;

        if ($result['auto_banned']) {
            $message = "Iklan berhasil diturunkan. Pemilik iklan mencapai {$result['strike_count']}/{$limit} takedown dan akunnya otomatis diblokir secara permanen.";
        } elseif ($result['already_taken_down']) {
            $message = "Iklan sudah diturunkan sebelumnya. Jumlah strike pemilik tetap {$result['strike_count']}/{$limit} takedown.";
        } else {
            $message = "Iklan berhasil diturunkan. Pemilik iklan kini memiliki {$result['strike_count']}/{$limit} takedown.";
        }

        return redirect()->route('admin.reports.index')
            ->with('success', $message);
    }
}
