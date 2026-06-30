<?php

namespace Database\Seeders;

use App\Modules\CatalogModule\Models\PriceList;
use Illuminate\Database\Seeder;

class PriceListSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $priceLists = [
            [
                'name' => 'Standard Pricing',
                'code' => 'STANDARD',
                'type' => 'standard',
                'active' => true,
            ],
            [
                'name' => 'Gold Pricing',
                'code' => 'GOLD',
                'type' => 'premium',
                'active' => true,
            ],
            [
                'name' => 'Platinum Pricing',
                'code' => 'PLATINUM',
                'type' => 'enterprise',
                'active' => true,
            ],
        ];

        foreach ($priceLists as $priceList) {
            PriceList::firstOrCreate(
                ['code' => $priceList['code']],
                $priceList
            );
        }

        $this->command->info('Price lists created successfully.');
    }
}
