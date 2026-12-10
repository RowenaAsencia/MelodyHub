<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Shared list, add, view, edit and delete logic for the management modules. */
abstract class CrudController extends Controller
{
    protected string $modelClass;
    protected string $route;
    protected string $title;
    protected string $singular;
    protected array $search = [];
    protected array $sorts = [];
    protected array $with = [];

    abstract protected function fields(?Model $item): array;

    abstract protected function columns(): array;

    protected function filters(): array
    {
        return ['is_active' => ['All status', [1 => 'Active', 0 => 'Inactive']]];
    }

    protected function related(Model $item): ?array
    {
        return null;
    }

    protected function blockDelete(Model $item): ?string
    {
        return null;
    }

    protected function beforeDelete(Model $item): void
    {
    }

    protected function afterCreate(Model $item): void
    {
    }

    protected function statusField(): array
    {
        return ['label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'default' => 1, 'rules' => 'required|boolean'];
    }

    public function index(Request $request)
    {
        $query = $this->modelClass::query()->with($this->with);

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                foreach ($this->search as $column) {
                    $q->orWhere($column, 'like', $term);
                }
            });
        }

        foreach (array_keys($this->filters()) as $column) {
            if ($request->filled($column)) {
                $query->where($column, $request->query($column));
            }
        }

        $sort = $request->query('sort');
        $sort = is_string($sort) && isset($this->sorts[$sort]) ? $sort : array_key_first($this->sorts);
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return view('crud.index', $this->shared() + [
            'items' => $query->orderBy($sort, $direction)->paginate(10)->withQueryString(),
            'columns' => $this->columns(),
            'filters' => $this->filters(),
            'sorts' => $this->sorts,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create()
    {
        return view('crud.form', $this->shared() + ['item' => null, 'fields' => $this->fields(null)]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);

        DB::transaction(function () use ($data) {
            $this->afterCreate($this->modelClass::create($data));
        });

        return redirect()->route($this->route . '.index')->with('success', "{$this->singular} added successfully.");
    }

    public function show(string $id)
    {
        $item = $this->modelClass::findOrFail($id);

        return view('crud.show', $this->shared() + [
            'item' => $item,
            'fields' => $this->fields($item),
            'related' => $this->related($item),
        ]);
    }

    public function edit(string $id)
    {
        $item = $this->modelClass::findOrFail($id);

        return view('crud.form', $this->shared() + ['item' => $item, 'fields' => $this->fields($item)]);
    }

    public function update(Request $request, string $id)
    {
        $item = $this->modelClass::findOrFail($id);
        $old = $item->getAttributes();
        $data = $this->validated($request, $item);
        $item->update($data);

        foreach ($this->fields($item) as $name => $field) {
            if ($field['type'] === 'file' && isset($data[$name]) && ! empty($old[$name])) {
                Storage::disk('public')->delete($old[$name]);
            }
        }

        return redirect()->route($this->route . '.index')->with('success', "{$this->singular} updated successfully.");
    }

    public function destroy(string $id)
    {
        $item = $this->modelClass::findOrFail($id);

        if ($message = $this->blockDelete($item)) {
            return back()->with('error', $message);
        }

        $files = [];
        foreach ($this->fields($item) as $name => $field) {
            if ($field['type'] === 'file' && $item->$name) {
                $files[] = $item->$name;
            }
        }

        DB::transaction(function () use ($item) {
            $this->beforeDelete($item);
            $item->delete();
        });
        Storage::disk('public')->delete($files);

        return redirect()->route($this->route . '.index')->with('success', "{$this->singular} deleted successfully.");
    }

    private function validated(Request $request, ?Model $item): array
    {
        $fields = $this->fields($item);
        $data = $request->validate(array_map(fn ($field) => $field['rules'], $fields));

        foreach ($fields as $name => $field) {
            if ($field['type'] !== 'file') {
                continue;
            }
            if ($request->hasFile($name)) {
                $data[$name] = $request->file($name)->store($this->route, 'public');
            } else {
                unset($data[$name]);
            }
        }

        return $data;
    }

    private function shared(): array
    {
        return ['route' => $this->route, 'title' => $this->title, 'singular' => $this->singular];
    }
}
