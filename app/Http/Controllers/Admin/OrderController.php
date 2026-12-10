<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(function ($orders) use ($search) {
                $orders->where('order_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return view('admin.orders.create', compact('products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['required', 'string', 'max:100'],
            'sales_channel' => ['required', Rule::in(['whatsapp', 'phone', 'in_person', 'other'])],
            'payment_method' => ['required', Rule::in(['cash', 'cod', 'bank_transfer', 'easypaisa', 'jazzcash'])],
            'shipping' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ]);

        $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $order = DB::transaction(function () use ($data, $products) {
            $subtotalPaisa = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = $products->get((int) $item['product_id']);
                if (!$product) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'A selected product is no longer available.',
                    ]);
                }

                $unitPricePaisa = (int) round((float) $item['unit_price'] * 100);
                $lineTotalPaisa = $unitPricePaisa * (int) $item['quantity'];
                $subtotalPaisa += $lineTotalPaisa;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $unitPricePaisa / 100,
                    'unit_price_paisa' => $unitPricePaisa,
                    'line_total_paisa' => $lineTotalPaisa,
                    'quantity' => (int) $item['quantity'],
                ];
            }

            $shippingPaisa = (int) round((float) ($data['shipping'] ?? 0) * 100);
            $order = Order::create([
                'order_number' => 'MAN-' . now()->format('ymd') . '-' . Str::upper(Str::random(8)),
                'customer_name' => $data['customer_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'sales_channel' => $data['sales_channel'],
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
                'total' => ($subtotalPaisa + $shippingPaisa) / 100,
                'subtotal_paisa' => $subtotalPaisa,
                'shipping_paisa' => $shippingPaisa,
                'status' => 'completed',
            ]);

            $order->items()->createMany($lines);

            return $order;
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Manual sale recorded.');
    }

    public function show(Order $order)
    {
        $order->load('items');
        return view('admin.orders.view_order', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,shipped,completed,cancelled',
        ]);
        $order->update(['status' => $request->status]);
        return back()->with('success', 'Status updated.');
    }
}