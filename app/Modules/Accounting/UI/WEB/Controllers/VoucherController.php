<?php

declare(strict_types=1);

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Modules\Accounting\Actions\PostVoucherAction;
use App\Modules\Accounting\Actions\ReverseVoucherAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\PostVoucherDto;
use App\Modules\Accounting\Dtos\ReverseVoucherDto;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Requests\PostVoucherRequest;
use App\Modules\Accounting\Requests\ReverseVoucherRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoucherController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->accountingRepository->getVoucherIndexData($request->all());

        return view('accounting.vouchers.index', $data);
    }

    public function create(Request $request): View
    {
        $type = $request->get('type', 'payment');
        $options = $this->accountingRepository->getVoucherCreationOptions();

        return view('accounting.vouchers.create', array_merge(['type' => $type], $options));
    }

    public function store(PostVoucherRequest $request, PostVoucherAction $action): JsonResponse|RedirectResponse
    {
        $dto = PostVoucherDto::fromRequest($request);

        try {
            $voucher = $action->run($dto);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => "Voucher #{$voucher->voucher_number} posted successfully.",
                    'data' => $voucher,
                ], 201);
            }

            return redirect()->route('vouchers.show', $voucher)
                ->with('success', "Voucher #{$voucher->voucher_number} posted successfully.");
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(int|string $id): View
    {
        $voucher = $this->accountingRepository->findVoucherById($id);
        if (! $voucher) {
            abort(404, 'Voucher not found');
        }

        $currency = Setting::getValue('currency', 'BDT');

        return view('accounting.vouchers.show', compact('voucher', 'currency'));
    }

    public function post(int|string $id, PostVoucherAction $action, Request $request): JsonResponse|RedirectResponse
    {
        $voucher = $this->accountingRepository->findVoucherById($id);
        if (! $voucher) {
            abort(404, 'Voucher not found');
        }

        $this->authorize('post', $voucher);

        try {
            $posted = $action->postDraft($voucher);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => "Voucher #{$posted->voucher_number} posted successfully.",
                    'data' => $posted,
                ], 200);
            }

            return redirect()->route('vouchers.show', $posted)
                ->with('success', "Voucher #{$posted->voucher_number} posted successfully.");
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reverse(
        ReverseVoucherRequest $request,
        Voucher $voucher,
        ReverseVoucherAction $action
    ): JsonResponse|RedirectResponse {
        $this->authorize('reverse', $voucher);

        $dto = ReverseVoucherDto::fromRequest($request);

        try {
            $reversalVoucher = $action->run($voucher, $dto);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => "Voucher reversed successfully. Reversal voucher #{$reversalVoucher->voucher_number} created.",
                    'data' => $reversalVoucher,
                ], 201);
            }

            return redirect()->route('vouchers.show', $reversalVoucher)
                ->with('success', "Voucher reversed successfully. Reversal voucher #{$reversalVoucher->voucher_number} created.");
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancel(
        Request $request,
        Voucher $voucher,
        ReverseVoucherAction $action
    ): JsonResponse|RedirectResponse {
        $this->authorize('cancel', $voucher);

        $reason = (string) ($request->input('reason') ?? 'Voucher cancelled/reversed via voucher detail action');
        $dto = new ReverseVoucherDto(reason: $reason);

        try {
            $reversalVoucher = $action->run($voucher, $dto);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => "Voucher cancelled/reversed successfully. Reversal voucher #{$reversalVoucher->voucher_number} created.",
                    'data' => $reversalVoucher,
                ], 200);
            }

            return redirect()->route('vouchers.show', $reversalVoucher)
                ->with('success', "Voucher cancelled/reversed successfully. Reversal voucher #{$reversalVoucher->voucher_number} created.");
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
