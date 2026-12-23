<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\TransactionCategory;
use App\Models\TransactionType;
use App\Services\Reports\FinanceReportService;
use Illuminate\View\View;

class FinanceOverviewController extends Controller
{
    public function __construct(
        protected FinanceReportService $financeReportService
    ) {}

    public function index(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $accounts = Account::query()
            ->with(['accountType', 'balance'])
            ->orderByDesc('is_active')
            ->orderBy('account_name')
            ->get();

        $totalBalance = AccountBalance::query()
            ->whereHas('account', fn ($query) => $query->where('is_active', true))
            ->sum('current_balance');
        $summary = $this->financeReportService->summary($filters);
        $transactions = $this->financeReportService
            ->query($filters)
            ->paginate(15)
            ->withQueryString();
        $transactionTypes = TransactionType::query()->where('is_active', true)->orderBy('transaction_type_name')->get();
        $categories = TransactionCategory::query()->where('is_active', true)->orderBy('transaction_categories_name')->get();

        return view('finance.index', compact(
            'filters',
            'accounts',
            'totalBalance',
            'summary',
            'transactions',
            'transactionTypes',
            'categories'
        ));
    }

    public function export(ReportFilterRequest $request)
    {
        $filters = $request->filters();

        return response()->streamDownload(function () use ($filters) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Nomor', 'Tanggal', 'Tipe', 'Kategori', 'Keterangan', 'Uang Masuk', 'Uang Keluar']);

            foreach ($this->financeReportService->query($filters)->cursor() as $row) {
                fputcsv($file, [
                    $row->transaction_number,
                    $row->transaction_date,
                    $row->transaction_type_code,
                    $row->transaction_categories_name,
                    $row->description,
                    number_format((float) $row->total_money_in, 2, '.', ''),
                    number_format((float) $row->total_money_out, 2, '.', ''),
                ]);
            }

            fclose($file);
        }, "laporan-keuangan-{$filters['start_date']}-sd-{$filters['end_date']}.csv", ['Content-Type' => 'text/csv']);
    }
}
