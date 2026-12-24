<?php

namespace App\Services;

use App\Models\Client;
use App\Models\PriceTemplateItem;
use Illuminate\Validation\ValidationException;

/** Gjen çmimin e transportit sipas shabllonit të kostove të klientit. */
class PricingService
{
    /** @return array{delivery_cost: string, return_cost: string} */
    public function quote(Client $client, int $sizeId, int $zoneId): array
    {
        $item = PriceTemplateItem::where('price_template_id', $client->price_template_id)
            ->where('package_size_id', $sizeId)
            ->where('zone_id', $zoneId)
            ->first();

        if (! $item) {
            throw ValidationException::withMessages([
                'package_size_id' => 'Shablloni i klientit nuk ka çmim për këtë madhësi dhe zonë.',
            ]);
        }

        return ['delivery_cost' => $item->delivery_price, 'return_cost' => $item->return_price];
    }
}
