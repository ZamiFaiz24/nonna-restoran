<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Display the cart for the active table session.
     */
    public function index(Request $request): View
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

                return [
                    'slug' => $slug,
                    'name' => $menu->name,
                    'price' => $price,
                    'qty' => $qty,
                    'note' => (string) ($entry['note'] ?? ''),
                    'image' => $menu->image,
                    'line_total' => $price * $qty,
                ];
            })
            ->filter()
            ->values();

        $subtotal = (int) $items->sum('line_total');
        $tax = (int) round($subtotal * 0.10);
        $service = (int) round($subtotal * 0.05);
        $total = $subtotal + $tax + $service;

        return view('pages.cart', [
            'items' => $items,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service' => $service,
            'total' => $total,
        ]);
    }

    /**
     * Add an available menu item to the cart.
     */
    public function add(Request $request, string $slug): RedirectResponse
    {
        $validated = $request->validate([
            'qty' => ['nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $menu = Menu::query()
            ->where('slug', $slug)
            ->where('is_available', true)
            ->first();

        if ($menu === null) {
            return back()->with('error', 'Menu tidak tersedia.');
        }

        $key = $this->sessionKey($request);
        $cart = (array) $request->session()->get($key, []);
        $qty = (int) ($validated['qty'] ?? 1);
        $note = trim((string) ($validated['note'] ?? ''));

        if (isset($cart[$slug])) {
            $cart[$slug]['qty'] = (int) $cart[$slug]['qty'] + $qty;

            if ($note !== '') {
                $cart[$slug]['note'] = $note;
            }
        } else {
            $cart[$slug] = [
                'slug' => $slug,
                'qty' => $qty,
                'note' => $note,
            ];
        }

        $request->session()->put($key, $cart);

        return back()->with('success', $menu->name.' ditambahkan ke keranjang.');
    }

    /**
     * Update the quantity of a cart item.
     */
    public function update(Request $request, string $slug): RedirectResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $key = $this->sessionKey($request);
        $cart = (array) $request->session()->get($key, []);

        if (! isset($cart[$slug])) {
            return back()->with('error', 'Item tidak ada di keranjang.');
        }

        $qty = (int) $validated['qty'];

        if ($qty < 1) {
            unset($cart[$slug]);
            $request->session()->put($key, $cart);

            return back()->with('success', 'Item dihapus dari keranjang.');
        }

        $cart[$slug]['qty'] = $qty;

        if (array_key_exists('note', $validated)) {
            $cart[$slug]['note'] = trim((string) ($validated['note'] ?? ''));
        }

        $request->session()->put($key, $cart);

        return back()->with('success', 'Keranjang diperbarui.');
    }

    /**
     * Remove an item from the cart.
     */
    public function remove(Request $request, string $slug): RedirectResponse
    {
        $key = $this->sessionKey($request);
        $cart = (array) $request->session()->get($key, []);

        unset($cart[$slug]);

        $request->session()->put($key, $cart);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    /**
     * Resolve the cart session key for the active table.
     */
    private function sessionKey(Request $request): string
    {
        return 'cart.'.$request->session()->get('table_id');
    }
}
