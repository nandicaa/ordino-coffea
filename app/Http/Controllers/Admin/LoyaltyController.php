<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Stamp;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pengaturan stamp card digital dan laporan voucher hadiah. */
class LoyaltyController extends Controller
{
    public function index(LoyaltyService $loyalty)
    {
        $monthStart = now()->startOfMonth();
        $stats = [
            'issued' => Voucher::count(),
            'used' => Voucher::where('status', 'dipakai')->count(),
            'active' => Voucher::usable()->count(),
            'expired' => Voucher::where('status', 'aktif')->where('expires_at', '<=', now())->count(),
            'discount' => (int) Order::whereNotNull('voucher_id')->where('payment_status', 'lunas')->sum('discount'),
            'stamps_month' => Stamp::where('created_at', '>=', $monthStart)->count(),
            'members' => Stamp::distinct('customer_id')->count('customer_id'),
            'near' => Stamp::whereNull('voucher_id')->select('customer_id', DB::raw('count(*) as n'))->groupBy('customer_id')
                ->having('n', '>=', max(1, $loyalty->target() - 2))->get()->count(),
        ];
        $top = Stamp::select('customer_id', DB::raw('count(*) as n'))->groupBy('customer_id')->orderByDesc('n')->limit(5)->with('customer')->get();
        $vouchers = Voucher::with(['customer', 'usedOrder'])->latest()->limit(20)->get();

        return view('admin.loyalty', compact('stats', 'top', 'vouchers') + ['loyalty' => $loyalty]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'stamp_min_spend' => 'required|integer|min:0|max:100000000',
            'stamp_target' => 'required|integer|min:1|max:50',
            'stamp_reward' => 'required|in:free_drink,discount',
            'stamp_reward_value' => 'required_if:stamp_reward,discount|nullable|integer|min:0|max:10000000',
            'stamp_voucher_days' => 'required|integer|min:1|max:365',
        ], ['stamp_reward_value.required_if' => 'Isi nominal potongan untuk hadiah potongan harga.']);
        $d['stamp_reward_value'] = (string) ($d['stamp_reward_value'] ?? Setting::get('stamp_reward_value'));
        $d['stamp_enabled'] = $r->boolean('stamp_enabled') ? '1' : '0';
        Setting::put(array_map('strval', $d));
        return back()->with('flash', 'Aturan stempel disimpan. Berlaku untuk pesanan berikutnya.');
    }
}
