<?php

namespace App\Console\Commands;

use App\Models\PnlAllocation;
use App\Models\PoolAccount;
use App\Models\PoolSnapshot;
use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Verifies PnL distribution using the SAME rules as PnlDistributor::distributeDelta():
 *   - per FUND ACCOUNT (not per user),
 *   - share = capital / the fund account's plan pool_amount (capped at 100%),
 *   - capital counted only from deposits whose value_date <= the snapshot date,
 *   - only active users.
 * "Should be" is rebuilt snapshot-by-snapshot, so profit booked before a client's
 * deposit started counting is correctly NOT expected for that client.
 */
class CheckDistribution extends Command
{
    protected $signature = 'pool:check {--date= : Only check snapshots of this day (Y-m-d); default = all-time}';

    protected $description = 'Verify PnL distribution per fund account against the distributor rules (join date, plan pool amount, ledger).';

    public function handle(): int
    {
        $onlyDate = $this->option('date') ? Carbon::parse($this->option('date'))->toDateString() : null;
        $this->info($onlyDate ? "PnL distribution check for {$onlyDate}" : 'PnL distribution check (all-time)');
        $problems = 0;

        foreach (PoolAccount::orderBy('account_ref')->get() as $pool) {
            $snapshots = PoolSnapshot::where('pool_account_id', $pool->id)
                ->when($onlyDate, fn ($q) => $q->whereDate('snapshot_date', $onlyDate))
                ->orderBy('snapshot_date')->get();

            $this->line('');
            $this->line("── Pool {$pool->account_ref}  ·  CubeX realized booked: " . $this->fmt((float) $pool->distributed_pnl)
                . '  ·  in snapshots checked: ' . $this->fmt((float) $snapshots->sum('pnl')));

            foreach ($snapshots as $s) {
                $this->line('   snapshot ' . $s->snapshot_date->toDateString() . '  pnl ' . $this->fmt((float) $s->pnl));
            }

            // Approved deposits into this pool, per fund account, with that account's plan.
            $deposits = DB::table('deposits')
                ->join('fund_accounts', 'fund_accounts.id', '=', 'deposits.fund_account_id')
                ->join('users', 'users.id', '=', 'fund_accounts.user_id')
                ->leftJoin('account_types', 'account_types.id', '=', 'fund_accounts.account_type_id')
                ->where('deposits.pool_account_id', $pool->id)
                ->where('deposits.status', 'approved')
                ->select('deposits.fund_account_id as faid', 'users.name', 'users.status as ustatus',
                    'account_types.pool_amount', 'deposits.amount', 'deposits.value_date', 'deposits.approved_at')
                ->get()
                ->groupBy('faid');

            if ($deposits->isEmpty()) {
                $this->line('   (no clients invested in this pool)');
                continue;
            }

            $this->line(sprintf('   %-20s %10s %9s %11s %19s %11s %11s %s',
                'Client', 'Capital', 'Plan', 'Counts from', 'Should be', 'Allocated', 'Ledger', ''));

            foreach ($deposits as $faid => $deps) {
                $first = $deps->first();
                $poolAmount = (float) $first->pool_amount;
                $active = $first->ustatus === 'active';

                // A deposit approved AFTER that day's snapshot was first synced may have
                // caught only part of the day's closed trades, so build a range:
                //   low  = only capital approved before the snapshot existed,
                //   high = all capital with value_date <= that day.
                $low = 0.0;
                $high = 0.0;
                foreach ($snapshots as $s) {
                    $date = $s->snapshot_date->toDateString();
                    $counted = $deps->filter(fn ($d) => $d->value_date && substr((string) $d->value_date, 0, 10) <= $date);
                    $early = $counted->filter(fn ($d) => ! $d->approved_at || Carbon::parse($d->approved_at)->lte($s->created_at));
                    if (! $active || $poolAmount <= 0) {
                        continue;
                    }
                    $high += (float) $s->pnl * min(1.0, (float) $counted->sum('amount') / $poolAmount);
                    $low += (float) $s->pnl * min(1.0, (float) $early->sum('amount') / $poolAmount);
                }
                [$low, $high] = [round(min($low, $high), 2), round(max($low, $high), 2)];
                $should = $low === $high ? $this->fmt($high) : $this->fmt($low) . '..' . $this->fmt($high);

                $allocIds = PnlAllocation::where('fund_account_id', $faid)
                    ->whereIn('pool_snapshot_id', $snapshots->pluck('id'))->pluck('id');
                $allocated = round((float) PnlAllocation::whereIn('id', $allocIds)->sum('net_pnl'), 2);
                $ledger = round((float) Transaction::where('type', 'profit')->whereIn('pnl_allocation_id', $allocIds)->sum('amount'), 2);

                // Each intraday delta is rounded to the cent, so allow a few cents of drift.
                $flag = '  ok';
                if (abs($allocated - $ledger) >= 0.02) {
                    $flag = '  <-- LEDGER ≠ ALLOCATION';
                } elseif ($allocated < $low - 0.05 || $allocated > $high + 0.05) {
                    $flag = '  <-- CHECK';
                }
                if ($flag !== '  ok') {
                    $problems++;
                }

                $this->line(sprintf('   %-20s %10s %9s %11s %19s %11s %11s%s',
                    substr($first->name, 0, 20) . ($active ? '' : ' (inactive)'),
                    number_format((float) $deps->sum('amount'), 2),
                    number_format($poolAmount, 0),
                    substr((string) $deps->min('value_date'), 0, 10) ?: '-',
                    $should,
                    $this->fmt($allocated),
                    $this->fmt($ledger),
                    $flag,
                ));
            }
        }

        $this->line('');
        $this->info($problems ? "{$problems} fund account(s) need a look." : 'All fund accounts match.');
        $this->line('Should be = Σ snapshot pnl × (capital counted by that date ÷ plan pool amount); a range when a deposit was approved mid-day.');
        $this->line('Allocated = pnl_allocations. Ledger = profit transactions (must equal Allocated).');

        return self::SUCCESS;
    }

    private function fmt(float $n): string
    {
        return ($n < 0 ? '-' : '+') . '$' . number_format(abs($n), 2);
    }
}
