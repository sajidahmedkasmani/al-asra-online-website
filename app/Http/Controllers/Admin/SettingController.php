<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\DeliveryRates;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $settings['other_delivery_fee'] = DeliveryRates::otherFee();
        $deliveryRules = DeliveryRates::cityRules();

        return view('admin.settings', compact('settings', 'deliveryRules'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'bank_name' => 'nullable|string|max:100',
            'bank_account_title' => 'nullable|string|max:100',
            'bank_account_no' => 'nullable|string|max:50',
            'bank_iban' => 'nullable|string|max:50',
            'whatsapp_number' => 'nullable|string|max:20',
            'other_delivery_fee' => 'required|integer|min:0|max:100000',
            'delivery_rules' => 'nullable|array|max:100',
            'delivery_rules.*' => 'required|array',
            'delivery_rules.*.city' => ['required', 'string', 'max:100', 'not_in:' . DeliveryRates::OTHER_CITY_TOKEN],
            'delivery_rules.*.fee' => 'required|integer|min:0|max:100000',
            'free_shipping_threshold' => 'required|integer|min:0|max:10000000',
        ]);

        $deliveryRules = array_values($data['delivery_rules'] ?? []);
        foreach ($deliveryRules as $index => $rule) {
            if (Str::lower(trim($rule['city'])) === Str::lower(DeliveryRates::OTHER_CITY_TOKEN)) {
                return back()
                    ->withErrors(["delivery_rules.{$index}.city" => 'This city name is reserved.'])
                    ->withInput();
            }
        }

        $normalizedCities = array_map(
            static fn (array $rule): string => Str::lower(trim($rule['city'])),
            $deliveryRules
        );

        if (count($normalizedCities) !== count(array_unique($normalizedCities))) {
            return back()
                ->withErrors(['delivery_rules' => 'Each city can only have one delivery rule.'])
                ->withInput();
        }

        $deliveryRules = array_map(static fn (array $rule): array => [
            'city' => trim($rule['city']),
            'fee' => (int) $rule['fee'],
        ], $deliveryRules);

        $data['delivery_rules'] = json_encode($deliveryRules, JSON_THROW_ON_ERROR);
        $data['shipping_fee'] = $data['other_delivery_fee'];
        Setting::setMany($data);

        return back()->with('success', 'Settings saved.');
    }
}