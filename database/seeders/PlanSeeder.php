<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** The paid plans on offer (D-032). Basic is free and has no row; the retired plans live only in older databases. */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['basic-plus' => 149000, 'premium' => 349000] as $key => $price) {
            Plan::updateOrCreate(['namapaket' => $key], [
                'hargabulanan' => $price, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true,
            ]);
        }
    }
}
