<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PartnerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('partners')->insert([
            [
                'name' => 'Insurance Co A',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Telco B',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Vendor C',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
