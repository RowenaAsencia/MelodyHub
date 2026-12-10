<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ProductController extends CrudController
{
    protected string $modelClass = Product::class;
    protected string $route = 'products';
    protected string $title = 'Products';
    protected string $singular = 'Product';
    protected array $search = ['name', 'sku', 'model'];
    protected array $sorts = ['name' => 'Name', 'sku' => 'SKU', 'selling_price' => 'Price', 'stock_quantity' => 'Stock', 'created_at' => 'Date added'];
    protected array $with = ['category', 'brand'];

    protected function fields(?Model $item): array
    {
        $options = fn (string $class, $current) => $class::where('is_active', true)
            ->orWhere('id', $current)->orderBy('name')->pluck('name', 'id')->all();

        $price = 'required|numeric|min:0|max:99999999';

        $fields = [
            'image' => ['label' => 'Product Image', 'type' => 'file', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'],
            'name' => ['label' => 'Product Name', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'sku' => ['label' => 'Product Code / SKU', 'type' => 'text', 'rules' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($item?->id)]],
            'category_id' => ['label' => 'Category', 'type' => 'select', 'options' => $options(Category::class, $item?->category_id), 'rules' => 'required|exists:categories,id'],
            'brand_id' => ['label' => 'Brand', 'type' => 'select', 'options' => $options(Brand::class, $item?->brand_id), 'rules' => 'required|exists:brands,id'],
            'supplier_id' => ['label' => 'Supplier', 'type' => 'select', 'options' => $options(Supplier::class, $item?->supplier_id), 'rules' => 'nullable|exists:suppliers,id'],
            'model' => ['label' => 'Model', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
            'purchase_price' => ['label' => 'Purchase Price', 'type' => 'number', 'step' => '0.01', 'rules' => $price],
            'selling_price' => ['label' => 'Selling Price', 'type' => 'number', 'step' => '0.01', 'rules' => $price],
            'stock_quantity' => ['label' => 'Stock Quantity', 'type' => 'number', 'step' => '1', 'default' => 0, 'rules' => 'required|integer|min:0|max:1000000'],
            'minimum_stock' => ['label' => 'Minimum Stock Level', 'type' => 'number', 'step' => '1', 'default' => Setting::where('key', 'low_stock_threshold')->value('value') ?? 5, 'rules' => 'required|integer|min:0|max:1000000'],
            'is_active' => $this->statusField(),
        ];

        // Stock of an existing product changes only through inventory, sales and purchases.
        if ($item) {
            unset($fields['stock_quantity']);
        }

        return $fields;
    }

    protected function columns(): array
    {
        return [
            'Image' => fn ($p) => ['image' => $p->image],
            'Name' => fn ($p) => $p->name,
            'SKU' => fn ($p) => $p->sku,
            'Category' => fn ($p) => $p->category->name,
            'Brand' => fn ($p) => $p->brand->name,
            'Price' => fn ($p) => '₱' . number_format($p->selling_price, 2),
            'Stock' => fn ($p) => $p->stock_quantity,
            'Status' => fn ($p) => $p->is_active ? 'Active' : 'Inactive',
        ];
    }

    protected function filters(): array
    {
        return [
            'category_id' => ['All categories', Category::orderBy('name')->pluck('name', 'id')->all()],
            'brand_id' => ['All brands', Brand::orderBy('name')->pluck('name', 'id')->all()],
        ] + parent::filters();
    }

    protected function related(Model $item): ?array
    {
        return ['title' => 'Current Stock', 'headers' => ['Stock Quantity'], 'rows' => collect([[$item->stock_quantity]])];
    }

    protected function afterCreate(Model $item): void
    {
        if ($item->stock_quantity > 0) {
            $item->stockMovements()->create([
                'user_id' => auth()->id(),
                'type' => 'initial',
                'quantity' => $item->stock_quantity,
                'previous_stock' => 0,
                'new_stock' => $item->stock_quantity,
                'reason' => 'Initial stock',
            ]);
        }
    }

    protected function blockDelete(Model $item): ?string
    {
        $hasHistory = $item->saleItems()->exists()
            || $item->purchaseItems()->exists()
            || $item->stockMovements()->where('type', '!=', 'initial')->exists();

        return $hasHistory ? 'This product has transaction history. Set it to Inactive instead.' : null;
    }

    protected function beforeDelete(Model $item): void
    {
        $item->stockMovements()->delete();
    }
}
