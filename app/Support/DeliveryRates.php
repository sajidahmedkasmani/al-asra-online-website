<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Str;
use UnexpectedValueException;

class DeliveryRates
{
    public const OTHER_CITY_TOKEN = '__other__';

    public static function cityRules(): array
    {
        $rules = json_decode(
            (string) Setting::get('delivery_rules', '[]'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($rules)) {
            throw new UnexpectedValueException('Delivery city rules must be a JSON array.');
        }

        return array_values(array_map(static function ($rule): array {
            if (
                !is_array($rule)
                || !is_string($rule['city'] ?? null)
                || !is_numeric($rule['fee'] ?? null)
            ) {
                throw new UnexpectedValueException('A delivery city rule is malformed.');
            }

            $city = trim($rule['city']);
            $fee = (int) $rule['fee'];

            if ($city === '' || Str::lower($city) === self::OTHER_CITY_TOKEN || $fee < 0) {
                throw new UnexpectedValueException('A delivery city rule is invalid.');
            }

            return ['city' => $city, 'fee' => $fee];
        }, $rules));
    }

    public static function otherFee(): int
    {
        return max(0, (int) Setting::get(
            'other_delivery_fee',
            Setting::get('shipping_fee', 250)
        ));
    }

    public static function feeForCity(?string $city): int
    {
        if ($city !== null) {
            $normalizedCity = Str::lower(trim($city));

            foreach (self::cityRules() as $rule) {
                if (Str::lower($rule['city']) === $normalizedCity) {
                    return $rule['fee'];
                }
            }
        }

        return self::otherFee();
    }
}
