<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\PaymentMethod;
use App\Models\Views\WalletSummary;
use App\Models\WalletTopup;
use App\Services\TransactionExpiry;
use App\Services\WalletService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Dompet: saldo, riwayat mutasi (buku besar), dan isi saldo via VA/QRIS/e-wallet (simulasi).
 */
class WalletController extends Controller
{
    public function __construct(
        private WalletService $wallet,
        private TransactionExpiry $expiry,
    ) {}

    public function index(Request $request): View
    {
        $this->expiry->run();
        $user = $request->user()->refresh();

        if ($this->isSafeReturnPath($request->query('kembali'))) {
            $request->session()->put('wallet.return_to', $request->query('kembali'));
        }

        return view('wallet.index', [
            'user' => $user,
            'methods' => PaymentMethod::query()->active()->get(),
            'pendingTopups' => $user->walletTopups()->pending()->with('paymentMethod')->latest('id')->get(),
            'transactions' => $user->walletTransactions()->with(['booking', 'topup'])->latest('id')->paginate(15),
            'summary' => WalletSummary::query()->find($user->id),
            'suggestedAmount' => (int) $request->query('nominal', 100000),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.WalletService::MIN_TOPUP, 'max:'.WalletService::MAX_TOPUP],
            'method' => ['required', Rule::exists('payment_methods', 'code')->where('is_active', true)],
        ]);

        try {
            $topup = $this->wallet->createTopup($request->user(), (int) $data['amount'], $data['method']);
        } catch (BusinessRuleException $exception) {
            return back()->withInput()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('wallet.topup.show', $topup->reference);
    }

    public function show(Request $request, string $reference): View|RedirectResponse
    {
        $this->expiry->run();
        $topup = $this->findOwned($request, $reference)->load('paymentMethod');

        return view('wallet.topup', ['topup' => $topup]);
    }

    /** Simulasi callback "pembayaran diterima" dari bank / payment gateway. */
    public function pay(Request $request, string $reference): RedirectResponse
    {
        $topup = $this->findOwned($request, $reference);

        try {
            $this->wallet->confirmTopup($request->user(), $topup);
        } catch (BusinessRuleException $exception) {
            return back()->withErrors(['topup' => $exception->getMessage()]);
        }

        $message = __('messages.wallet_flash_topup_success', ['amount' => Format::rupiah($topup->amount)]);
        $returnTo = $request->session()->pull('wallet.return_to');

        return $this->isSafeReturnPath($returnTo)
            ? redirect($returnTo)->with('success', $message.' '.__('messages.wallet_flash_continue_payment'))
            : redirect()->route('wallet.index')->with('success', $message);
    }

    public function cancel(Request $request, string $reference): RedirectResponse
    {
        $topup = $this->findOwned($request, $reference);

        if (! $this->wallet->cancelTopup($request->user(), $topup)) {
            return redirect()->route('wallet.index')->withErrors(['topup' => __('messages.wallet_err_cannot_cancel', ['ref' => $topup->reference])]);
        }

        return redirect()->route('wallet.index')->with('success', __('messages.wallet_flash_cancelled', ['ref' => $topup->reference]));
    }

    private function findOwned(Request $request, string $reference): WalletTopup
    {
        return $request->user()->walletTopups()->where('reference', strtoupper($reference))->firstOrFail();
    }

    /** Hanya izinkan kembali ke halaman pembayaran pesanan di situs ini. */
    private function isSafeReturnPath(mixed $path): bool
    {
        return is_string($path) && preg_match('#^/pesanan/[A-Z0-9]{6}/pembayaran$#', $path) === 1;
    }
}
