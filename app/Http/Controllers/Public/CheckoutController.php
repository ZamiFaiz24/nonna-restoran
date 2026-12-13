<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderCalculator;
use App\Services\OrderNumberGenerator;
use App\Services\TableSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    /**
     * Show the checkout form for the active table session.
     */
    public function index(Request $request, OrderCalculator $calculator): View|RedirectResponse
    {
        [$items, $totals] = $this->cartData($request, $calculator);

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart')
                ->with('error', 'Keranjang masih kosong. Tambahkan menu terlebih dahulu.');
        }

        return view('pages.checkout', [
            'items' => $items,
            'subtotal' => (int) $totals['subtotal'],
            'tax' => (int) $totals['tax'],
            'service' => (int) $totals['service'],
            'total' => (int) $totals['total'],
        ]);
    }

    /**
     * Create an order and its item snapshots from the current cart.
     */
    public function store(
        Request $request,
        OrderCalculator $calculator,
        OrderNumberGenerator $orderNumberGenerator,
        TableSessionService $tableSessions
    ): RedirectResponse {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        [$items, $totals] = $this->cartData($request, $calculator);

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart')
                ->with('error', 'Keranjang masih kosong. Tambahkan menu terlebih dahulu.');
        }

        $tableId = (int) $request->session()->get('table_id');

        try {
            $order = DB::transaction(function () use ($items, $totals, $validated, $tableId, $orderNumberGenerator, $tableSessions): Order {
                $tableSession = $tableSessions->openForOrdering($tableId);

                $order = Order::query()->create([
                    'number' => $orderNumberGenerator->generate(),
                    'table_id' => $tableId,
                    'table_session_id' => $tableSession->id,
                    'customer_name' => $validated['customer_name'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'subtotal' => (int) $totals['subtotal'],
                    'tax' => (int) $totals['tax'],
                    'service' => (int) $totals['service'],
                    'total' => (int) $totals['total'],
                    'access_token' => (string) Str::uuid(),
                ]);

                foreach ($items as $item) {
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'menu_id' => $item['menu_id'],
                        'menu_name' => $item['name'],
                        'unit_price' => $item['unit_price'],
                        'quantity' => $item['qty'],
                        'subtotal' => $item['line_total'],
                        'notes' => $item['note'] !== '' ? $item['note'] : null,
                        'status' => 'pending',
                    ]);
                }

                return $order;
            });
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('cart')
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget($this->sessionKey($request));

        return redirect()
            ->route('order.show', ['number' => $order->number])
            ->with('success', 'Pesanan berhasil dikirim.');
    }

    /**
     * Read the session cart and build priced line items plus totals.
     *
     * @return array{0: Collection<int, array<string, mixed>>, 1: array<string, int|float>}
     */
    private function cartData(Request $request, OrderCalculator $calculator): array
    {
        $cart = collect($request->session()->get($this->sessionKey($request), []));

        $menus = Menu::query()
            ->whereIn('slug', $cart->keys()->all())
            ->get()
            ->keyBy('slug');

        $items = $cart
            ->map(function (array $entry, string $slug) use ($menus): ?array {
                $menu = $menus->get($slug);

                if ($menu === null) {
                    return null;
                }

                $qty = (int) ($entry['qty'] ?? 0);

                if ($qty < 1) {
                    return null;
                }

                $price = (int) $menu->price;
                $lineTotal = $price * $qty;
                $note = (string) ($entry['note'] ?? '');

                return [
                    'menu_id' => $menu->id,
                    'slug' => $slug,
                    'name' => $menu->name,
                    'price' => $price,
                    'unit_price' => $price,
                    'qty' => $qty,
                    'quantity' => $qty,
                    'note' => $note,
                    'image' => $menu->image,
                    'line_total' => $lineTotal,
                    'subtotal' => $lineTotal,
                ];
            })
            ->filter()
            ->values();

        $calculatorItems = $items
            ->map(fn (array $item): array => [
                'price' => $item['price'],
                'unit_price' => $item['unit_price'],
                'qty' => $item['qty'],
                'quantity' => $item['quantity'],
                'line_total' => $item['line_total'],
                'subtotal' => $item['subtotal'],
                'total' => $item['line_total'],
            ])
            ->all();

        return [$items, $calculator->calculate($calculatorItems)];
    }

    /**
     * Resolve the cart session key for the active table.
     */
    private function sessionKey(Request $request): string
    {
        return 'cart.'.$request->session()->get('table_id');
    }
}
