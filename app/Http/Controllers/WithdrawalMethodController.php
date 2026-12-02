<?php

namespace App\Http\Controllers;

use App\Models\WithdrawalMethod;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WithdrawalMethodController extends Controller
{
    public function index(Request $request)
    {
        return view('client.payout.index', [
            'methods' => $request->user()->withdrawalMethods,
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'type' => ['required', 'in:crypto,bank,upi'],
            'network' => ['nullable', 'string', 'max:40'],
            'currency' => ['nullable', 'string', 'max:20'],
            'wallet' => ['nullable', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:60'],
            'upi_id' => ['nullable', 'string', 'max:140'],
            'account_name' => ['nullable', 'string', 'max:140'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'bank_name' => ['nullable', 'string', 'max:140'],
            'ifsc' => ['nullable', 'string', 'max:40'],
        ]);

        // No third-party withdrawals: a bank payout name must match the client's own name.
        if ($v['type'] === 'bank') {
            if (! self::namesMatch($v['account_name'] ?? '', $request->user()->name)) {
                throw ValidationException::withMessages([
                    'account_name' => 'The bank account name must match your own registered name (' . $request->user()->name . '). Third-party withdrawals are not allowed.',
                ]);
            }
        }

        $details = match ($v['type']) {
            'crypto' => ['network' => $v['network'] ?? null, 'currency' => $v['currency'] ?? 'USDT', 'wallet' => $v['wallet'] ?? null],
            'upi' => ['provider' => $v['provider'] ?? null, 'upi_id' => $v['upi_id'] ?? null],
            default => ['account_name' => $v['account_name'] ?? null, 'account_number' => $v['account_number'] ?? null, 'bank_name' => $v['bank_name'] ?? null, 'ifsc' => $v['ifsc'] ?? null],
        };

        $request->user()->withdrawalMethods()->create([
            'type' => $v['type'],
            'details' => $details,
        ]);

        return back()->with('status', 'Payout method added.');
    }

    /**
     * Same-person name check, tolerant of word order, spacing, dots and initials
     * ("R. Manigandan" == "Manigandan R" == "MANIGANDAN"), but still rejects a different person.
     */
    public static function namesMatch(string $a, string $b): bool
    {
        $words = fn ($s) => array_values(array_filter(preg_split('/[^a-z]+/', strtolower($s))));
        $wa = $words($a);
        $wb = $words($b);
        if (! $wa || ! $wb) {
            return false;
        }

        // Exact / contained once spaces are removed (e.g. "Mani Gandan" vs "Manigandan").
        $ja = implode('', $wa);
        $jb = implode('', $wb);
        if ($ja === $jb || (min(strlen($ja), strlen($jb)) >= 3 && (str_contains($ja, $jb) || str_contains($jb, $ja)))) {
            return true;
        }

        // Same letters in any word order.
        $sa = $wa; sort($sa);
        $sb = $wb; sort($sb);
        if (implode('', $sa) === implode('', $sb)) {
            return true;
        }

        // Full words (2+ letters, initials/titles aside) of the shorter name all appear in the longer one.
        $titles = ['mr', 'mrs', 'ms', 'miss', 'dr', 'shri', 'sri', 'smt'];
        $full = fn ($w) => array_values(array_diff(array_filter($w, fn ($x) => strlen($x) >= 2), $titles));
        $fa = $full($wa);
        $fb = $full($wb);
        if (! $fa || ! $fb) {
            return false;
        }
        [$small, $big] = count($fa) <= count($fb) ? [$fa, $fb] : [$fb, $fa];

        return ! array_diff($small, $big);
    }

    public function destroy(Request $request, WithdrawalMethod $payout)
    {
        abort_unless($payout->user_id === $request->user()->id, 403);
        $payout->delete();

        return back()->with('status', 'Payout method removed.');
    }
}
