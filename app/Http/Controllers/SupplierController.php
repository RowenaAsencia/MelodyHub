<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

class SupplierController extends CrudController
{
    protected string $modelClass = Supplier::class;
    protected string $route = 'suppliers';
    protected string $title = 'Suppliers';
    protected string $singular = 'Supplier';
    protected array $search = ['name', 'contact_person', 'contact_number', 'email'];
    protected array $sorts = ['name' => 'Name', 'created_at' => 'Date added'];

    protected function fields(?Model $item): array
    {
        return [
            'name' => ['label' => 'Supplier Name', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'contact_person' => ['label' => 'Contact Person', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            'supplier_type' => ['label' => 'Supplier Type', 'type' => 'select', 'options' => ['Instrument Distributor' => 'Instrument Distributor', 'Accessories Supplier' => 'Accessories Supplier', 'Manufacturer' => 'Manufacturer', 'Wholesaler' => 'Wholesaler', 'Local Supplier' => 'Local Supplier'], 'rules' => 'nullable|in:Instrument Distributor,Accessories Supplier,Manufacturer,Wholesaler,Local Supplier'],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
            'email' => ['label' => 'Email Address', 'type' => 'email', 'rules' => 'nullable|email|max:150'],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
            'is_active' => $this->statusField(),
        ];
    }

    protected function columns(): array
    {
        return [
            'Name' => fn ($s) => $s->name,
            'Contact Person' => fn ($s) => $s->contact_person,
            'Contact' => fn ($s) => $s->contact_number,
            'Type' => fn ($s) => $s->supplier_type,
            'Status' => fn ($s) => $s->is_active ? 'Active' : 'Inactive',
        ];
    }

    protected function related(Model $item): ?array
    {
        return ['title' => 'Supplied Products', 'headers' => ['Product', 'SKU', 'Stock'],
            'rows' => $item->products()->orderBy('name')->get()->map(fn ($p) => [$p->name, $p->sku, $p->stock_quantity])];
    }

    protected function blockDelete(Model $item): ?string
    {
        return $item->purchases()->exists() ? 'This supplier has purchase history. Set it to Inactive instead.' : null;
    }
}
