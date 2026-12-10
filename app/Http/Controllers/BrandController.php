<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class BrandController extends CrudController
{
    protected string $modelClass = Brand::class;
    protected string $route = 'brands';
    protected string $title = 'Brands';
    protected string $singular = 'Brand';
    protected array $search = ['name', 'description'];
    protected array $sorts = ['name' => 'Name', 'created_at' => 'Date added'];

    protected function fields(?Model $item): array
    {
        return [
            'name' => ['label' => 'Brand Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:100', Rule::unique('brands')->ignore($item?->id)]],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            'logo' => ['label' => 'Brand Logo (optional)', 'type' => 'file', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'],
            'is_active' => $this->statusField(),
        ];
    }

    protected function columns(): array
    {
        return [
            'Logo' => fn ($b) => ['image' => $b->logo],
            'Name' => fn ($b) => $b->name,
            'Status' => fn ($b) => $b->is_active ? 'Active' : 'Inactive',
        ];
    }

    protected function related(Model $item): ?array
    {
        return ['title' => 'Products of this brand', 'headers' => ['Product', 'SKU', 'Stock'],
            'rows' => $item->products()->orderBy('name')->get()->map(fn ($p) => [$p->name, $p->sku, $p->stock_quantity])];
    }

    protected function blockDelete(Model $item): ?string
    {
        return $item->products()->exists() ? 'This brand has products. Set it to Inactive instead.' : null;
    }
}
