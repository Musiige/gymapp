<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AllowanceEntry;
use App\Models\Expense;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    private function adminOnly(): void
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);
    }

    private function parseMonth(?string $month): Carbon
    {
        try {
            $d = $month ? Carbon::createFromFormat('!Y-m', $month) : now();
        } catch (\Throwable $e) {
            $d = now();
        }

        if (!$d || $d->greaterThan(now())) {
            $d = now();
        }

        return $d->copy()->startOfMonth();
    }

    private function rules(): array
    {
        return [
            'date'           => ['required', 'date', 'before_or_equal:today'],
            'category'       => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'description'    => ['nullable', 'required_if:category,other', 'string', 'max:150'],
            'amount'         => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
        ];
    }

    public function index(Request $request)
    {
        $this->adminOnly();

        $monthDate = $this->parseMonth($request->get('month'));
        $start = $monthDate->copy()->startOfMonth();
        $end   = $monthDate->copy()->endOfMonth();

        $expenses = Expense::with('recorder')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        // Allowance payments the gym made to trainers count as spending too.
        $allowancePayments = AllowanceEntry::with('trainer')
            ->where('type', 'payment')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $manualTotal    = (float) $expenses->sum('amount');
        $allowanceTotal = (float) $allowancePayments->sum('amount');
        $totalExpenses  = $manualTotal + $allowanceTotal;

        // Same definition of "revenue" the dashboard uses: money actually collected.
        $revenue = (float) Payment::where('status', '!=', 'unpaid')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount_paid');

        $net = $revenue - $totalExpenses;

        $byCategory = $expenses->groupBy('category')
            ->map(fn ($rows) => (float) $rows->sum('amount'));
        // One line per trainer instead of a single merged "Trainer Allowances"
        foreach ($allowancePayments->groupBy('trainer_id') as $trainerId => $rows) {
            $byCategory->put('allowance:' . $trainerId, (float) $rows->sum('amount'));
        }
        $trainerNames = $allowancePayments->pluck('trainer.name', 'trainer_id');
        $byCategory = $byCategory->sortDesc();

        // One timeline of recorded expenses + allowance payments, newest first
        $items = collect();
        foreach ($expenses as $e) {
            $items->push([
                'kind' => 'expense', 'date' => $e->date->format('Y-m-d'),
                'sort' => $e->id, 'amount' => (float) $e->amount, 'expense' => $e,
            ]);
        }
        foreach ($allowancePayments as $a) {
            $items->push([
                'kind' => 'allowance', 'date' => Carbon::parse($a->date)->format('Y-m-d'),
                'sort' => $a->id, 'amount' => (float) $a->amount, 'entry' => $a,
            ]);
        }
        $grouped = $items
            ->sort(fn ($x, $y) => [$y['date'], $y['sort']] <=> [$x['date'], $x['sort']])
            ->groupBy('date');
        $entryCount = $items->count();

        $month    = $monthDate->format('Y-m');
        $prev     = $monthDate->copy()->subMonth()->format('Y-m');
        $next     = $monthDate->copy()->addMonth()->startOfMonth()->lte(now())
            ? $monthDate->copy()->addMonth()->format('Y-m')
            : null;
        $monthLabel = $monthDate->format('F Y');

        return view('admin.expenses', compact(
            'grouped', 'entryCount', 'totalExpenses', 'allowanceTotal', 'revenue', 'net',
            'byCategory', 'month', 'prev', 'next', 'monthLabel' ,'trainerNames'
        ));
    }

    public function store(Request $request)
    {
        $this->adminOnly();

        $data = $request->validate($this->rules());

        Expense::create([
            'date'           => $data['date'],
            'category'       => $data['category'],
            'description'    => $data['description'] ?? null,
            'amount'         => $data['amount'],
            'payment_method' => $data['payment_method'],
            'recorded_by'    => Auth::id(),
        ]);

        return redirect()
            ->route('admin.expenses', ['month' => Carbon::parse($data['date'])->format('Y-m')])
            ->with('success', 'Expense recorded.');
    }

    public function update(Request $request, $id)
    {
        $this->adminOnly();

        $expense = Expense::findOrFail($id);
        $data = $request->validate($this->rules());

        $expense->update([
            'date'           => $data['date'],
            'category'       => $data['category'],
            'description'    => $data['description'] ?? null,
            'amount'         => $data['amount'],
            'payment_method' => $data['payment_method'],
        ]);

        return redirect()
            ->route('admin.expenses', ['month' => Carbon::parse($data['date'])->format('Y-m')])
            ->with('success', 'Expense updated.');
    }

    public function destroy($id)
    {
        $this->adminOnly();

        $expense = Expense::findOrFail($id);
        $month = $expense->date->format('Y-m');
        $expense->delete();

        return redirect()
            ->route('admin.expenses', ['month' => $month])
            ->with('success', 'Expense deleted.');
    }
}
