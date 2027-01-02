<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVendorPaymentRequest;
use App\Models\Acquisition;
use App\Models\ChartOfAccount;
use App\Models\VendorPayment;
use App\Services\VendorPaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class VendorPaymentController extends Controller
{
    private const SOURCE_LABELS = [
        Acquisition::SOURCE_CASH  => 'Tunai / Bank',
        Acquisition::SOURCE_GRANT => 'Hibah',
        Acquisition::SOURCE_GIFT  => 'Sumbangan',
    ];

    public function __construct(
        private readonly VendorPaymentService $vendorPaymentService
    ) {}

    public function index(Request $request): View
    {
        $invoiceNo = trim((string) $request->query('invoice_no', ''));
        $eligible = collect();
        $notice = null;

        if ($invoiceNo !== '') {
            $matches = Acquisition::withSum('payments as total_paid', 'amount')
                ->where('invoice_no', 'like', '%' . $invoiceNo . '%')
                ->orderByDesc('acquisition_id')
                ->limit(50)
                ->get();

            $eligible = $matches->filter(fn (Acquisition $acq) => $acq->source_type === Acquisition::SOURCE_CREDIT
                && $acq->payment_status !== Acquisition::PAYMENT_PAID);

            if ($matches->isNotEmpty() && $eligible->isEmpty()) {
                $blocked = $matches->first(fn (Acquisition $acq) => $acq->source_type !== Acquisition::SOURCE_CREDIT);

                $notice = $blocked
                    ? 'Faktur ' . $blocked->invoice_no . ' bersumber ' .
                        (self::SOURCE_LABELS[$blocked->source_type] ?? $blocked->source_type) .
                        ' sehingga tidak dapat dibayar melalui modul Pembayaran Pemasok.'
                    : 'Faktur ' . $matches->first()->invoice_no . ' sudah lunas.';
            }
        }

        $payments = VendorPayment::with([
            'acquisition:acquisition_id,invoice_no,vendor_name,total_amount,payment_status',
            'journal:journal_id,no_ref,transaction_date',
            'paymentAccount:account_id,account_code,account_name',
        ])
            ->latest('payment_id')
            ->paginate(15)
            ->withQueryString();

        $totalPaid = (float) VendorPayment::sum('amount');
        $totalCount = VendorPayment::count();

        return view('vendor-payments.index', compact(
            'invoiceNo',
            'eligible',
            'notice',
            'payments',
            'totalPaid',
            'totalCount'
        ));
    }

    public function create(Acquisition $acquisition): View|RedirectResponse
    {
        abort_if((int) $acquisition->tenant_id !== (int) auth()->user()->tenant_id, 404);

        $acquisition->load('journal');
        $acquisition->loadSum('payments as total_paid', 'amount');
        $totalPaid = round((float) ($acquisition->total_paid ?? 0), 2);
        $remaining = round((float) $acquisition->total_amount - $totalPaid, 2);

        if ($acquisition->source_type !== Acquisition::SOURCE_CREDIT) {
            return redirect()
                ->route('vendor-payments.index', ['invoice_no' => $acquisition->invoice_no])
                ->with('error', 'Hanya faktur perolehan kredit yang dapat dibayar melalui modul ini.');
        }

        if ($acquisition->payment_status === Acquisition::PAYMENT_PAID || $remaining <= 0) {
            return redirect()
                ->route('vendor-payments.index', ['invoice_no' => $acquisition->invoice_no])
                ->with('error', 'Faktur ini sudah lunas.');
        }

        $cashAccount = ChartOfAccount::where('account_code', config('accounting.accounts.cash'))->firstOrFail();
        $debtAccount = ChartOfAccount::where('account_code', config('accounting.accounts.accounts_payable'))->firstOrFail();

        return view('vendor-payments.create', compact(
            'acquisition',
            'totalPaid',
            'remaining',
            'cashAccount',
            'debtAccount'
        ));
    }

    public function store(StoreVendorPaymentRequest $request): RedirectResponse
    {
        try {
            $payment = $this->vendorPaymentService->record($request->validated());

            return redirect()
                ->route('vendor-payments.show', $payment)
                ->with('success', 'Pembayaran pemasok berhasil dicatat dan jurnal PAY telah diposting.');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['payment_date' => $e->getMessage()]);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['system' => 'Gagal mencatat pembayaran: ' . $e->getMessage()]);
        }
    }

    public function show(VendorPayment $vendorPayment): View
    {
        abort_if((int) $vendorPayment->tenant_id !== (int) auth()->user()->tenant_id, 404);

        $vendorPayment->load([
            'acquisition.journal',
            'paymentAccount',
            'journal.details.account',
        ]);

        $vendorPayment->acquisition->loadSum('payments as total_paid', 'amount');

        $totalPaid = round((float) ($vendorPayment->acquisition->total_paid ?? 0), 2);
        $remaining = round((float) $vendorPayment->acquisition->total_amount - $totalPaid, 2);

        return view('vendor-payments.show', compact('vendorPayment', 'totalPaid', 'remaining'));
    }
}
