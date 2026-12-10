<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CategoryController extends CrudController
{
    protected string $modelClass = Category::class;
    protected string $route = 'categories';
    protected string $title = 'Categories';
    protected string $singular = 'Category';
    protected array $search = ['name', 'description'];
    protected array $sorts = ['name' => 'Name', 'created_at' => 'Date added'];

    protected function fields(?Model $item): array
    {
        return [
            'name' => ['label' => 'Category Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($item?->id)]],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            'is_active' => $this->statusField(),
        ];
    }

    protected function columns(): array
    {
        return [
            'Name' => fn ($c) => $c->name,
            'Description' => fn ($c) => $c->description,
            'Status' => fn ($c) => $c->is_active ? 'Active' : 'Inactive',
        ];
    }

    protected function related(Model $item): ?array
    {
        return ['title' => 'Products in this category', 'headers' => ['Product', 'SKU', 'Stock'],
            'rows' => $item->products()->orderBy('name')->get()->map(fn ($p) => [$p->name, $p->sku, $p->stock_quantity])];
    }

    protected function blockDelete(Model $item): ?string
    {
        return $item->products()->exists() ? 'This category has products. Set it to Inactive instead.' : null;
    }
}
