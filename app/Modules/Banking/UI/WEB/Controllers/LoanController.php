<?php

declare(strict_types=1);

namespace App\Modules\Banking\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Banking\Actions\CreateLoanAction;
use App\Modules\Banking\Actions\GetLoanAction;
use App\Modules\Banking\Actions\ListLoansAction;
use App\Modules\Banking\Actions\RecordLoanRepaymentAction;
use App\Modules\Banking\Dtos\CreateLoanDto;
use App\Modules\Banking\Dtos\RecordLoanRepaymentDto;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\Loan;
use App\Modules\Banking\Requests\CreateLoanRequest;
use App\Modules\Banking\Requests\RecordLoanRepaymentRequest;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(
        protected ListLoansAction $listLoansAction,
        protected GetLoanAction $getLoanAction,
        protected CreateLoanAction $createLoanAction,
        protected RecordLoanRepaymentAction $recordLoanRepaymentAction,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->listLoansAction->run($request);
        $currency = Setting::getValue('currency', 'BDT');

        return view('loans.index', array_merge($data, ['currency' => $currency]));
    }

    public function create(): View
    {
        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('loans.create', compact('banks', 'warehouses', 'currency'));
    }

    public function store(CreateLoanRequest $request): RedirectResponse
    {
        try {
            $dto = CreateLoanDto::fromRequest($request);
            $loan = $this->createLoanAction->run($dto);

            return redirect()->route('loans.show', $loan->id)
                ->with('success', "Loan {$loan->loan_number} recorded and funds disbursed successfully!");
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to record loan: '.$e->getMessage());
        }
    }

    public function show(int $id): View|RedirectResponse
    {
        $loan = $this->getLoanAction->run($id);
        if (! $loan) {
            return redirect()->route('loans.index')->with('error', 'Loan not found.');
        }

        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('loans.show', compact('loan', 'banks', 'warehouses', 'currency'));
    }

    public function repay(RecordLoanRepaymentRequest $request, int $id): RedirectResponse
    {
        try {
            $dto = RecordLoanRepaymentDto::fromRequest($request, $id);
            $payment = $this->recordLoanRepaymentAction->run($dto);

            return redirect()->route('loans.show', $id)
                ->with('success', "Loan payment {$payment->payment_number} recorded and posted successfully!");
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to record repayment: '.$e->getMessage());
        }
    }

    public function destroy(int $id): RedirectResponse
    {
        $loan = Loan::findOrFail($id);
        if ($loan->payments()->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete a loan that has repayment transactions.');
        }

        $loan->delete();

        return redirect()->route('loans.index')->with('success', 'Loan record deleted successfully.');
    }
}
