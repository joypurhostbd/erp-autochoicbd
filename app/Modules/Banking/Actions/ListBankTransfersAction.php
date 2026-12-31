<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class ListBankTransfersAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(Request $request): array
    {
        $perPage = (int) $request->get('per_page', 25);
        $transfers = $this->bankingRepository->searchBankTransfers($request->all(), $perPage);
        $banks = $this->bankingRepository->listBanks(true);

        return [
            'transfers' => $transfers,
            'banks' => $banks,
        ];
    }

    public function rules(): array
    {
        return [
            'from_bank_id' => ['nullable', 'integer'],
            'to_bank_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('banking::transfers.index', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data['transfers']);
    }
}
