<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

class CustomerController extends CrudController
{
    protected string $modelClass = Customer::class;
    protected string $route = 'customers';
    protected string $title = 'Customers';
    protected string $singular = 'Customer';
    protected array $search = ['full_name', 'contact_number', 'email'];
    protected array $sorts = ['full_name' => 'Name', 'created_at' => 'Date added'];

    protected function fields(?Model $item): array
    {
        return [
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
            'email' => ['label' => 'Email Address', 'type' => 'email', 'rules' => 'nullable|email|max:150'],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'rules' => 'nullable|string|max:500'],
        ];
    }

    protected function columns(): array
    {
        return [
            'Name' => fn ($c) => $c->full_name,
            'Contact' => fn ($c) => $c->contact_number,
            'Email' => fn ($c) => $c->email,
        ];
    }

    protected function filters(): array
    {
        return [];
    }

    protected function related(Model $item): ?array
    {
        return ['title' => 'Purchase History', 'headers' => ['Transaction', 'Date', 'Total'],
            'rows' => $item->sales()->latest('sold_at')->get()->map(fn ($s) => [$s->transaction_number, $s->sold_at->format('M d, Y'), '₱' . number_format($s->total, 2)])];
    }

    protected function blockDelete(Model $item): ?string
    {
        return $item->sales()->exists() ? 'This customer has purchase history and cannot be deleted.' : null;
    }
}
