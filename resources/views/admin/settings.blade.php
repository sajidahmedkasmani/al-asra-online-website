@extends('admin.admin_layout.master')
@section('title', 'Settings')

@section('content')
<div class="bg-white rounded-xl shadow-sm p-6 max-w-4xl">
    <h2 class="text-lg font-bold mb-4">Bank Transfer Details</h2>
    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        <div class="grid gap-4 mb-4">
            <div class="border-b pb-4">
                <h3 class="font-semibold mb-1">Delivery Charges</h3>
                <p class="text-sm text-gray-500 mb-3">Set a fee for specific cities and a fallback fee for every other city.</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium" for="other_delivery_fee">All other cities (Rs.)</label>
                        <input id="other_delivery_fee" type="number" min="0" step="1" name="other_delivery_fee"
                               value="{{ old('other_delivery_fee', $settings['other_delivery_fee'] ?? 250) }}"
                               class="w-full border rounded-lg px-3 py-2 mt-1">
                        @error('other_delivery_fee') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="free_shipping_threshold">Free shipping from (Rs.)</label>
                        <input id="free_shipping_threshold" type="number" min="0" step="1" name="free_shipping_threshold"
                               value="{{ old('free_shipping_threshold', $settings['free_shipping_threshold'] ?? 10000) }}"
                               class="w-full border rounded-lg px-3 py-2 mt-1">
                        @error('free_shipping_threshold') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-5">
                    <div class="flex items-center justify-between gap-3 mb-2">
                        <h4 class="text-sm font-semibold">City-specific rates</h4>
                        <button type="button" id="add-delivery-rule" class="border rounded-lg px-3 py-2 text-sm">Add city</button>
                    </div>
                    <div id="delivery-rules" class="grid gap-3">
                        @php($submittedDeliveryRules = old('delivery_rules', $deliveryRules))
                        @if(is_array($submittedDeliveryRules))
                            @foreach($submittedDeliveryRules as $index => $rule)
                                <div class="delivery-rule grid sm:grid-cols-[1fr_180px_auto] gap-3 items-start">
                                    <div>
                                        <input type="text" name="delivery_rules[{{ $index }}][city]" value="{{ $rule['city'] ?? '' }}" placeholder="City name" maxlength="100" class="w-full border rounded-lg px-3 py-2">
                                        @error('delivery_rules.' . $index . '.city') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <input type="number" name="delivery_rules[{{ $index }}][fee]" value="{{ $rule['fee'] ?? '' }}" min="0" max="100000" step="1" placeholder="Delivery fee (Rs.)" class="w-full border rounded-lg px-3 py-2">
                                        @error('delivery_rules.' . $index . '.fee') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <button type="button" data-remove-delivery-rule class="border rounded-lg px-3 py-2 text-sm text-red-600">Remove</button>
                                </div>
                            @endforeach
                        @endif
                    </div>
                    @error('delivery_rules') <p class="text-red-500 text-xs mt-2">{{ $message }}</p> @enderror
                </div>
                <template id="delivery-rule-template">
                    <div class="delivery-rule grid sm:grid-cols-[1fr_180px_auto] gap-3 items-start">
                        <input type="text" data-delivery-city placeholder="City name" maxlength="100" class="w-full border rounded-lg px-3 py-2">
                        <input type="number" data-delivery-fee min="0" max="100000" step="1" placeholder="Delivery fee (Rs.)" class="w-full border rounded-lg px-3 py-2">
                        <button type="button" data-remove-delivery-rule class="border rounded-lg px-3 py-2 text-sm text-red-600">Remove</button>
                    </div>
                </template>
            </div>
            <div>
                <label class="text-sm font-medium">Bank Name</label>
                <input type="text" name="bank_name" value="{{ old('bank_name', $settings['bank_name'] ?? '') }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </div>
            <div>
                <label class="text-sm font-medium">Account Title</label>
                <input type="text" name="bank_account_title" value="{{ old('bank_account_title', $settings['bank_account_title'] ?? '') }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </div>
            <div>
                <label class="text-sm font-medium">Account Number</label>
                <input type="text" name="bank_account_no" value="{{ old('bank_account_no', $settings['bank_account_no'] ?? '') }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </div>
            <div>
                <label class="text-sm font-medium">IBAN</label>
                <input type="text" name="bank_iban" value="{{ old('bank_iban', $settings['bank_iban'] ?? '') }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </div>
            <div>
                <label class="text-sm font-medium">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </div>
        </div>
        @can('settings.edit')
        <button class="bg-blue-600 text-white px-6 py-2 rounded-lg text-sm">Save Settings</button>
        @endcan
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const rules = document.getElementById('delivery-rules');
    const template = document.getElementById('delivery-rule-template');
    const addButton = document.getElementById('add-delivery-rule');
    if (!rules || !template || !addButton) return;

    const indexes = Array.from(rules.querySelectorAll('input[name]')).map(input => {
        const match = input.name.match(/^delivery_rules\[(\d+)\]/);
        return match ? Number(match[1]) : -1;
    });
    let nextIndex = Math.max(-1, ...indexes) + 1;

    addButton.addEventListener('click', () => {
        const row = template.content.cloneNode(true);
        row.querySelector('[data-delivery-city]').name = `delivery_rules[${nextIndex}][city]`;
        row.querySelector('[data-delivery-fee]').name = `delivery_rules[${nextIndex}][fee]`;
        rules.append(row);
        nextIndex += 1;
    });

    rules.addEventListener('click', event => {
        const removeButton = event.target.closest('[data-remove-delivery-rule]');
        if (removeButton) removeButton.closest('.delivery-rule').remove();
    });
})();
</script>
@endpush