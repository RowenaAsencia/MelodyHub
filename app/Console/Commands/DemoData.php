<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoData extends Command
{
    protected $signature = 'melodyhub:demo {--remove : Delete the demo data}';

    protected $description = 'Add (or remove) sample products, customers and sales so the dashboard has data';

    // name, sku, category, brand, purchase, selling, stock left at the end
    private const PRODUCTS = [
        ['Yamaha F310 Acoustic Guitar', 'DEMO-GTR-001', 'String Instruments', 'Yamaha', 3200, 4800, 14],
        ['Fender Squier Stratocaster', 'DEMO-GTR-002', 'String Instruments', 'Fender', 9500, 13500, 8],
        ['Ibanez GRG121 Electric Guitar', 'DEMO-GTR-003', 'String Instruments', 'Ibanez', 7000, 9800, 3],
        ['Casio CT-S300 Keyboard', 'DEMO-KEY-001', 'Keyboard Instruments', 'Casio', 5200, 7200, 12],
        ['Roland FP-10 Digital Piano', 'DEMO-KEY-002', 'Keyboard Instruments', 'Roland', 21000, 28500, 0],
        ['Pearl Export Drum Set', 'DEMO-DRM-001', 'Percussion Instruments', 'Pearl', 24000, 33000, 2],
        ['Yamaha YRS-23 Recorder', 'DEMO-WWD-001', 'Woodwind Instruments', 'Yamaha', 350, 600, 40],
        ['Korg CA-50 Chromatic Tuner', 'DEMO-ACC-001', 'Musical Accessories', 'Korg', 600, 950, 25],
        ['Guitar Strings Set', 'DEMO-ACC-002', 'Musical Accessories', 'Fender', 180, 320, 60],
        ['Guitar Strap', 'DEMO-ACC-003', 'Musical Accessories', 'Fender', 150, 280, 30],
    ];

    public function handle(): int
    {
        return $this->option('remove') ? $this->remove() : $this->add();
    }

    private function add(): int
    {
        if (Product::where('sku', 'like', 'DEMO-%')->exists()) {
            $this->error('Demo data already exists. Run "php artisan melodyhub:demo --remove" first.');

            return self::FAILURE;
        }

        $user = User::where('role', 'admin')->first() ?? User::first();
        if (! $user) {
            $this->error('Create an admin account first.');

            return self::FAILURE;
        }

        mt_srand(2026);
        $start = now()->subDays(95);

        DB::transaction(function () use ($user, $start) {
            $supplier = Supplier::create(['name' => 'Demo Music Wholesale', 'contact_person' => 'Juan Dela Cruz', 'contact_number' => '09171234567', 'email' => 'supplier@demo.local', 'address' => 'Cebu City']);

            $customers = [];
            foreach (['Maria Santos', 'Jose Reyes', 'Ana Cruz', 'Mark Garcia', 'Liza Flores'] as $i => $name) {
                $customers[] = Customer::create(['full_name' => $name, 'contact_number' => '0918000000' . $i, 'email' => 'customer' . $i . '@demo.local', 'address' => 'Cebu City']);
            }

            // 1) plan the sales
            $plans = [];
            for ($n = 0; $n < 70; $n++) {
                $at = now()->subDays((int) floor(90 * (mt_rand(0, 1000) / 1000) ** 2))->setTime(mt_rand(9, 18), mt_rand(0, 59));
                $lines = [];
                foreach ((array) array_rand(self::PRODUCTS, mt_rand(1, 3)) as $index) {
                    $accessory = self::PRODUCTS[$index][2] === 'Musical Accessories';
                    $lines[$index] = mt_rand(1, $accessory ? 4 : 2);
                }
                $plans[] = ['at' => $at, 'lines' => $lines];
            }
            usort($plans, fn ($a, $b) => $a['at'] <=> $b['at']);

            $sold = array_fill(0, count(self::PRODUCTS), 0);
            foreach ($plans as $plan) {
                foreach ($plan['lines'] as $index => $quantity) {
                    $sold[$index] += $quantity;
                }
            }

            // 2) products: starting stock = everything sold + stock left at the end
            $products = [];
            $stock = [];
            foreach (self::PRODUCTS as $index => [$name, $sku, $category, $brand, $buy, $sell, $left]) {
                $products[$index] = Product::create([
                    'name' => $name, 'sku' => $sku,
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'brand_id' => Brand::firstOrCreate(['name' => $brand])->id,
                    'supplier_id' => $supplier->id,
                    'description' => 'Demo product',
                    'purchase_price' => $buy, 'selling_price' => $sell,
                    'stock_quantity' => $left, 'minimum_stock' => 5, 'is_active' => true,
                ]);
                $stock[$index] = $sold[$index] + $left;
                $this->movement($products[$index], $user, 'initial', $stock[$index], 0, $stock[$index], 'Initial stock', $start);
            }

            // 3) the sales, oldest first, with stock movements
            foreach ($plans as $number => $plan) {
                $subtotal = 0;
                foreach ($plan['lines'] as $index => $quantity) {
                    $subtotal += self::PRODUCTS[$index][5] * $quantity;
                }
                $discount = mt_rand(1, 4) === 1 ? min(200, (int) floor($subtotal / 10)) : 0;
                $total = $subtotal - $discount;
                $method = ['Cash', 'Cash', 'GCash', 'Bank Transfer'][mt_rand(0, 3)];
                $paid = $method === 'Cash' ? (int) (ceil($total / 500) * 500) : $total;
                $customer = mt_rand(1, 10) <= 4 ? $customers[array_rand($customers)] : null;
                $at = $plan['at'];
                $transaction = sprintf('DEMO-%s-%03d', $at->format('Ymd'), $number + 1);

                $sale = new Sale([
                    'transaction_number' => $transaction,
                    'customer_id' => $customer?->id,
                    'customer_name' => $customer?->full_name ?? 'Walk-in Customer',
                    'user_id' => $user->id,
                    'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total,
                    'payment_method' => $method, 'amount_paid' => $paid, 'change_amount' => $paid - $total,
                    'payment_status' => 'paid', 'sold_at' => $at,
                ]);
                $sale->created_at = $at;
                $sale->updated_at = $at;
                $sale->save();

                foreach ($plan['lines'] as $index => $quantity) {
                    $price = self::PRODUCTS[$index][5];
                    $item = new SaleItem([
                        'sale_id' => $sale->id, 'product_id' => $products[$index]->id,
                        'product_name' => self::PRODUCTS[$index][0], 'quantity' => $quantity,
                        'unit_price' => $price, 'line_total' => $price * $quantity,
                    ]);
                    $item->created_at = $at;
                    $item->updated_at = $at;
                    $item->save();

                    $this->movement($products[$index], $user, 'sale', -$quantity, $stock[$index], $stock[$index] - $quantity, "Sale $transaction", $at);
                    $stock[$index] -= $quantity;
                }
            }
        });

        $this->info('Demo data added: 10 products, 5 customers, 1 supplier, 70 sales.');
        $this->line('To remove it later: php artisan melodyhub:demo --remove');

        return self::SUCCESS;
    }

    private function movement(Product $product, User $user, string $type, int $quantity, int $previous, int $new, string $reason, $at): void
    {
        $movement = new StockMovement([
            'product_id' => $product->id, 'user_id' => $user->id, 'type' => $type,
            'quantity' => $quantity, 'previous_stock' => $previous, 'new_stock' => $new, 'reason' => $reason,
        ]);
        $movement->created_at = $at;
        $movement->updated_at = $at;
        $movement->save();
    }

    private function remove(): int
    {
        $productIds = Product::where('sku', 'like', 'DEMO-%')->pluck('id');
        $saleIds = Sale::where('transaction_number', 'like', 'DEMO-%')->pluck('id');

        $used = SaleItem::whereIn('product_id', $productIds)->whereNotIn('sale_id', $saleIds)->exists()
            || PurchaseItem::whereIn('product_id', $productIds)->exists();

        if ($used) {
            $this->error('A demo product is used in a real sale or purchase, so it cannot be removed. Set it to Inactive instead.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($productIds, $saleIds) {
            SaleItem::whereIn('sale_id', $saleIds)->delete();
            Sale::whereIn('id', $saleIds)->delete();
            StockMovement::whereIn('product_id', $productIds)->delete();
            Product::whereIn('id', $productIds)->delete();
            Customer::where('email', 'like', '%@demo.local')->delete();
            Supplier::where('email', 'supplier@demo.local')->whereDoesntHave('purchases')->delete();
        });

        $this->info('Demo data removed.');

        return self::SUCCESS;
    }
}
