<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        // Demo inventory covers required categories, locations, item statuses, images, and stock movement proof.
        $categories = collect(['Electronics', 'Laboratory', 'Sports', 'Office', 'Classroom'])
            ->mapWithKeys(fn (string $name) => [$name => Category::updateOrCreate(
                ['code' => Str::slug($name, '_')],
                ['name' => $name, 'status' => Category::STATUS_ACTIVE, 'description' => "{$name} inventory category."]
            )]);

        $locations = collect([
            ['Admin Office', 'Main Building', 'AO-101'],
            ['ICT Lab', 'Technology Building', 'ICT-201'],
            ['Science Lab', 'Science Building', 'SCI-301'],
            ['Library Storage', 'Library', 'LIB-010'],
            ['Sports Room', 'Gymnasium', 'GYM-001'],
        ])->mapWithKeys(fn (array $location) => [$location[0] => Location::updateOrCreate(
            ['name' => $location[0]],
            ['building' => $location[1], 'room' => $location[2], 'status' => Location::STATUS_ACTIVE]
        )]);

        $staff = User::where('email', 'staff@edustock.local')->first();
        $items = [
            ['EL-001', 'LCD Projector A', 'Electronics', 'ICT Lab', 3, 5, 2],
            ['EL-002', 'Laptop Cart Unit 1', 'Electronics', 'ICT Lab', 10, 12, 3],
            ['EL-003', 'Wireless Router', 'Electronics', 'ICT Lab', 2, 4, 2],
            ['EL-004', 'Tablet Set', 'Electronics', 'Library Storage', 18, 20, 5],
            ['LAB-001', 'Microscope Standard', 'Laboratory', 'Science Lab', 8, 10, 3],
            ['LAB-002', 'Beaker Set', 'Laboratory', 'Science Lab', 30, 40, 10],
            ['LAB-003', 'Digital Scale', 'Laboratory', 'Science Lab', 3, 5, 2],
            ['LAB-004', 'Safety Goggles Pack', 'Laboratory', 'Science Lab', 25, 30, 10],
            ['SP-001', 'Basketball', 'Sports', 'Sports Room', 12, 15, 4],
            ['SP-002', 'Volleyball', 'Sports', 'Sports Room', 7, 10, 3],
            ['SP-003', 'Badminton Racket', 'Sports', 'Sports Room', 16, 20, 5],
            ['SP-004', 'First Aid Sports Kit', 'Sports', 'Sports Room', 1, 2, 1],
            ['OF-001', 'Printer', 'Office', 'Admin Office', 2, 3, 1],
            ['OF-002', 'Document Camera', 'Office', 'Admin Office', 1, 2, 1],
            ['OF-003', 'Extension Cord', 'Office', 'Admin Office', 20, 25, 5],
            ['OF-004', 'Portable Speaker', 'Office', 'Admin Office', 4, 6, 2],
            ['CR-001', 'Whiteboard Marker Box', 'Classroom', 'Library Storage', 40, 50, 15],
            ['CR-002', 'Classroom Fan', 'Classroom', 'Library Storage', 6, 8, 2],
            ['CR-003', 'HDMI Cable', 'Classroom', 'ICT Lab', 14, 20, 5],
            ['CR-004', 'Teacher Microphone', 'Classroom', 'ICT Lab', 5, 8, 2],
        ];

        foreach ($items as [$assetCode, $name, $categoryName, $locationName, $available, $total, $threshold]) {
            $item = Item::updateOrCreate(
                ['asset_code' => $assetCode],
                [
                    'category_id' => $categories[$categoryName]->id,
                    'location_id' => $locations[$locationName]->id,
                    'name' => $name,
                    'description' => "Demo item for {$categoryName} category.",
                    'quantity_available' => $available,
                    'quantity_total' => $total,
                    'low_stock_threshold' => $threshold,
                    'condition_status' => Item::CONDITION_GOOD,
                    'availability_status' => $available <= $threshold ? Item::AVAILABILITY_LOW_STOCK : Item::AVAILABILITY_AVAILABLE,
                    'row_version' => 1,
                ]
            );

            ItemImage::updateOrCreate(
                ['item_id' => $item->id, 'image_path' => 'items/demo/'.Str::slug($assetCode).'.jpg'],
                ['is_primary' => true]
            );

            StockMovement::create([
                'item_id' => $item->id,
                'user_id' => $staff?->id,
                'movement_type' => StockMovement::TYPE_IN,
                'quantity_before' => 0,
                'quantity_changed' => $total,
                'quantity_after' => $total,
                'remarks' => 'Seeded opening stock for demo inventory.',
            ]);
        }
    }
}
