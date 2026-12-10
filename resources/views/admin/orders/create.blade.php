@extends('admin.admin_layout.master')
@section('title', 'Record Manual Sale')

@section('content')
@php
    $oldItems = old('items', [['product_id' => '', 'quantity' => 1, 'unit_price' => '']]);
    $channels = [
        'whatsapp' => 'WhatsApp',
        'phone' => 'Phone',
        'in_person' => 'In person',
        'other' => 'Other',
    ];
    $payments = [
        'cash' => 'Cash',
        'cod' => 'Cash on delivery',
        'bank_transfer' => 'Bank transfer',
        'easypaisa' => 'Easypaisa',
        'jazzcash' => 'JazzCash',
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-xs text-brand-600 hover:underline">← All orders</a>
            <h2 class="text-xl font-semibold mt-2">Record a manual sale</h2>
            <p class="text-sm text-gray-500 mt-1">Add sales made through WhatsApp, phone, or in person to your order records.</p>
        </div>
        <span class="hidden sm:inline-flex rounded-xl bg-emerald-50 text-emerald-700 px-3 py-2 text-xs font-medium">Completed sales count toward revenue</span>
    </div>

    @if($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
            Please check the highlighted fields and try again.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.orders.store') }}" class="space-y-5">
        @csrf

        <section class="bg-white rounded-3xl soft p-5 md:p-6">
            <h3 class="font-semibold mb-4">Customer and sale details</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <label class="text-sm font-medium">Customer name
                    <input name="customer_name" value="{{ old('customer_name') }}" required maxlength="100" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">
                    @error('customer_name')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">Phone
                    <input name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">
                    @error('phone')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">Email <span class="font-normal text-gray-400">(optional)</span>
                    <input name="email" type="email" value="{{ old('email') }}" maxlength="255" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">
                    @error('email')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">Sale channel
                    <select name="sales_channel" required class="mt-1.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">
                        <option value="">Choose channel</option>
                        @foreach($channels as $value => $label)
                            <option value="{{ $value }}" @selected(old('sales_channel', 'whatsapp') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('sales_channel')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">Payment method
                    <select name="payment_method" required class="mt-1.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">
                        @foreach($payments as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium">City
                    <input name="city" value="{{ old('city') }}" required maxlength="100" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">
                    @error('city')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium sm:col-span-2">Address or pickup details
                    <textarea name="address" rows="2" required maxlength="2000" placeholder="Enter delivery address or pickup details" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">{{ old('address') }}</textarea>
                    @error('address')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium sm:col-span-2">Order notes <span class="font-normal text-gray-400">(optional)</span>
                    <textarea name="notes" rows="2" maxlength="5000" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm focus:outline-none focus:border-brand-500">{{ old('notes') }}</textarea>
                    @error('notes')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="bg-white rounded-3xl soft p-5 md:p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-semibold">Products</h3>
                    <p class="text-xs text-gray-500 mt-1">Enter the actual sale price for each item.</p>
                </div>
                <button type="button" id="add-order-item" class="rounded-xl bg-brand-50 text-brand-700 px-3.5 py-2.5 text-sm font-medium hover:bg-brand-100">+ Add product</button>
            </div>

            @error('items')<p class="text-xs text-rose-600 mb-3">{{ $message }}</p>@enderror
            @if($products->isEmpty())
                <p class="rounded-xl bg-amber-50 text-amber-800 px-4 py-3 text-sm">There are no active products to add to this sale.</p>
            @endif

            <div id="order-items" class="space-y-3">
                @foreach($oldItems as $index => $item)
                    @php
                        $selectedProduct = $products->firstWhere('id', (int) ($item['product_id'] ?? 0));
                        $unitPrice = old('items.' . $index . '.unit_price', $selectedProduct?->display_price ?? '');
                    @endphp
                    <div class="order-item grid sm:grid-cols-[minmax(0,2fr)_100px_140px_auto] gap-3 items-start rounded-2xl border border-gray-200 p-3">
                        <label class="text-xs font-medium text-gray-600">Product
                            <select name="items[{{ $index }}][product_id]" required class="product-select mt-1 w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm">
                                <option value="">Choose product</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" data-price="{{ number_format($product->display_price, 2, '.', '') }}" @selected((string) old('items.' . $index . '.product_id') === (string) $product->id)>{{ $product->name }} — Rs. {{ number_format($product->display_price, 2) }}</option>
                                @endforeach
                            </select>
                            @error('items.' . $index . '.product_id')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                        </label>
                        <label class="text-xs font-medium text-gray-600">Quantity
                            <input name="items[{{ $index }}][quantity]" type="number" min="1" max="999" value="{{ old('items.' . $index . '.quantity', $item['quantity'] ?? 1) }}" required class="quantity-input mt-1 w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                            @error('items.' . $index . '.quantity')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                        </label>
                        <label class="text-xs font-medium text-gray-600">Unit price (Rs.)
                            <input name="items[{{ $index }}][unit_price]" type="number" min="0" max="999999999.99" step="0.01" value="{{ $unitPrice }}" required class="price-input mt-1 w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                            @error('items.' . $index . '.unit_price')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
                        </label>
                        <button type="button" class="remove-order-item mt-5 rounded-xl px-3 py-2.5 text-xs text-rose-600 hover:bg-rose-50">Remove</button>
                    </div>
                @endforeach
            </div>

            <template id="order-item-template">
                <div class="order-item grid sm:grid-cols-[minmax(0,2fr)_100px_140px_auto] gap-3 items-start rounded-2xl border border-gray-200 p-3">
                    <label class="text-xs font-medium text-gray-600">Product
                        <select name="items[__INDEX__][product_id]" required class="product-select mt-1 w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" data-price="{{ number_format($product->display_price, 2, '.', '') }}">{{ $product->name }} — Rs. {{ number_format($product->display_price, 2) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-medium text-gray-600">Quantity
                        <input name="items[__INDEX__][quantity]" type="number" min="1" max="999" value="1" required class="quantity-input mt-1 w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs font-medium text-gray-600">Unit price (Rs.)
                        <input name="items[__INDEX__][unit_price]" type="number" min="0" max="999999999.99" step="0.01" required class="price-input mt-1 w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    </label>
                    <button type="button" class="remove-order-item mt-5 rounded-xl px-3 py-2.5 text-xs text-rose-600 hover:bg-rose-50">Remove</button>
                </div>
            </template>

            @error('items.*.product_id')<p class="text-xs text-rose-600 mt-2">{{ $message }}</p>@enderror
            <label class="block text-sm font-medium mt-4 max-w-xs">Shipping (Rs.)
                <input id="shipping-input" name="shipping" type="number" min="0" max="999999999.99" step="0.01" value="{{ old('shipping', 0) }}" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3.5 py-3 text-sm">
                @error('shipping')<span class="block text-xs text-rose-600 mt-1">{{ $message }}</span>@enderror
            </label>
            <div class="mt-5 border-t border-dashed border-gray-200 pt-4 flex items-center justify-between">
                <span class="text-sm text-gray-500">Order total</span>
                <strong id="order-total" class="text-xl text-brand-700">Rs. 0.00</strong>
            </div>
        </section>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('admin.orders.index') }}" class="rounded-xl bg-white border border-gray-200 px-5 py-3 text-center text-sm text-gray-600 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="btn-bloom rounded-xl px-6 py-3 text-sm font-semibold">Save completed sale</button>
        </div>
    </form>
</div>

<script>
    (() => {
        const rows = document.getElementById('order-items');
        const template = document.getElementById('order-item-template');
        const total = document.getElementById('order-total');
        const shipping = document.getElementById('shipping-input');
        let nextIndex = rows.querySelectorAll('.order-item').length;

        const updateTotal = () => {
            const subtotal = [...rows.querySelectorAll('.order-item')].reduce((sum, row) => {
                const quantity = Number(row.querySelector('.quantity-input').value) || 0;
                const price = Number(row.querySelector('.price-input').value) || 0;
                return sum + quantity * price;
            }, 0);
            total.textContent = `Rs. ${(subtotal + (Number(shipping.value) || 0)).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        };

        document.getElementById('add-order-item').addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', nextIndex++);
            rows.insertAdjacentHTML('beforeend', html);
            updateTotal();
        });

        rows.addEventListener('change', (event) => {
            if (event.target.matches('.product-select')) {
                const price = event.target.selectedOptions[0].dataset.price;
                if (price !== undefined) {
                    event.target.closest('.order-item').querySelector('.price-input').value = price;
                }
            }
            updateTotal();
        });

        rows.addEventListener('input', updateTotal);
        rows.addEventListener('click', (event) => {
            if (event.target.matches('.remove-order-item')) {
                const currentRows = rows.querySelectorAll('.order-item');
                if (currentRows.length > 1) {
                    event.target.closest('.order-item').remove();
                    updateTotal();
                }
            }
        });
        shipping.addEventListener('input', updateTotal);
        updateTotal();
    })();
</script>
@endsection
