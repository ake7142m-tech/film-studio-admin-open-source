<?php

namespace App\Http\Controllers;

use App\Support\ManusObjectStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;

/**
 * One generic CRUD flow shared by every module.
 * A module only declares its model, route prefix, fields and list columns.
 *
 * Field definition:
 *   'name' => ['label' => 'ชื่อ', 'type' => 'text|email|number|textarea|date|select|password|image',
 *              'rules' => [...], 'options' => [value => label]  (select only)]
 */
abstract class CrudController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Route name prefix, e.g. "products" => products.index / products.create ... */
    abstract protected function prefix(): string;

    abstract protected function title(): string;

    /** @return array<string, array<string, mixed>> */
    abstract protected function fields(?int $id = null): array;

    /** @return list<array{key:string,label:string,type?:string}> */
    abstract protected function columns(): array;

    /** Columns searched by the ?q= box. */
    protected function searchable(): array
    {
        return [];
    }

    /** Relations eager-loaded on the list page. */
    protected function with(): array
    {
        return [];
    }

    /** Extra per-row buttons: [['label','icon','class','route','method'=>get|post,'confirm'=>?string,'when'=>?Closure($row)]] */
    protected function rowActions(): array
    {
        return [];
    }

    /** Dropdown filters on the list page: ['status' => ['label' => 'ทุกสถานะ', 'options' => [value => label]]] */
    protected function filters(): array
    {
        return [];
    }

    /** Apply the filters / extra constraints to the list query. */
    protected function scope($query, Request $request)
    {
        return $query;
    }

    /** Called right after a row is created (e.g. to write an initial ledger entry). */
    protected function created(Model $row, Request $request): void
    {
    }

    protected function perPage(): int
    {
        return 15;
    }

    /** Return an error message to block deletion, or null to allow it. */
    protected function deleteBlockedReason(Model $row): ?string
    {
        return null;
    }

    // ---------------------------------------------------------------- pages

    public function index(Request $request): View
    {
        $model = $this->model();
        $q = trim((string) $request->query('q', ''));

        $rows = $model::query()
            ->with($this->with())
            ->when(true, fn ($query) => $this->scope($query, $request))
            ->when($q !== '' && $this->searchable(), function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(function ($w) use ($like) {
                    foreach ($this->searchable() as $column) {
                        $w->orWhere($column, 'like', $like);
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate($this->perPage())
            ->withQueryString();

        return view('crud.index', [
            'title' => $this->title(),
            'prefix' => $this->prefix(),
            'columns' => $this->columns(),
            'rows' => $rows,
            'q' => $q,
            'searchable' => (bool) $this->searchable(),
            'filters' => $this->filters(),
            'actions' => $this->rowActions(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new ($this->model())());
    }

    public function edit(int $id): View
    {
        return $this->form($this->model()::findOrFail($id));
    }

    // -------------------------------------------------------------- actions

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $row = $this->model()::create($data);
        $this->created($row, $request);

        return redirect()->to(route_path($this->prefix() . '.index'))->with('success', 'บันทึกข้อมูลเรียบร้อย');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row = $this->model()::findOrFail($id);
        $data = $this->validated($request, $row);

        $row->update($data);

        return redirect()->to(route_path($this->prefix() . '.index'))->with('success', 'แก้ไขข้อมูลเรียบร้อย');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = $this->model()::findOrFail($id);

        if ($reason = $this->deleteBlockedReason($row)) {
            return redirect()->to(route_path($this->prefix() . '.index'))->with('error', $reason);
        }

        $row->delete();

        return redirect()->to(route_path($this->prefix() . '.index'))->with('success', 'ลบข้อมูลเรียบร้อย');
    }

    // -------------------------------------------------------------- helpers

    private function form(Model $row): View
    {
        $id = $row->exists ? (int) $row->getKey() : null;

        return view('crud.form', [
            'title' => $this->title(),
            'prefix' => $this->prefix(),
            'fields' => $this->fields($id),
            'row' => $row,
        ]);
    }

    /** Validate, store uploads, hash nothing by hand (models cast passwords). */
    protected function validated(Request $request, ?Model $row): array
    {
        $id = $row?->exists ? (int) $row->getKey() : null;
        $fields = $this->fields($id);

        $rules = [];
        $labels = [];
        foreach ($fields as $name => $field) {
            $rules[$name] = $field['rules'] ?? ['nullable'];
            $labels[$name] = $field['label'];
            if (($field['type'] ?? '') === 'image') {
                $rules[$name] = ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'];
            }
        }

        $validated = $request->validate($rules, $this->messages(), $labels);

        $data = [];
        foreach ($fields as $name => $field) {
            $type = $field['type'] ?? 'text';

            if (!empty($field['virtual'])) {
                continue; // validated only; handled by a hook, not a model column
            }

            if ($type === 'image') {
                if ($request->hasFile($name)) {
                    try {
                        $data[$name] = app(ManusObjectStorage::class)->putImage(
                            $request->file($name), 'uploads/'.$this->prefix(),
                        );
                    } catch (\RuntimeException $error) {
                        throw ValidationException::withMessages([$name => $error->getMessage()]);
                    }
                }
                continue;
            }

            if ($type === 'password') {
                if (!empty($validated[$name])) {
                    $data[$name] = $validated[$name]; // hashed by the model cast
                }
                continue;
            }

            if ($type === 'json') {
                $data[$name] = empty($validated[$name])
                    ? null
                    : json_decode($validated[$name], true, 512, JSON_THROW_ON_ERROR);
                continue;
            }

            // Empty optional inputs become NULL rather than ''.
            $data[$name] = ($validated[$name] ?? null) === '' ? null : ($validated[$name] ?? null);
        }

        return $data;
    }

    protected function messages(): array
    {
        return [
            'required' => 'กรุณากรอก :attribute',
            'min' => ':attribute ต้องมีอย่างน้อย :min ตัวอักษร',
            'max' => ':attribute ต้องไม่เกิน :max',
            'email' => ':attribute ไม่ใช่รูปแบบอีเมลที่ถูกต้อง',
            'unique' => ':attribute นี้ถูกใช้งานแล้ว',
            'numeric' => ':attribute ต้องเป็นตัวเลข',
            'integer' => ':attribute ต้องเป็นจำนวนเต็ม',
            'date' => ':attribute ต้องเป็นวันที่ที่ถูกต้อง',
            'in' => ':attribute ไม่ถูกต้อง',
            'exists' => ':attribute ไม่ถูกต้อง',
            'image' => ':attribute ต้องเป็นไฟล์รูปภาพ',
            'mimes' => ':attribute รองรับเฉพาะ :values',
        ];
    }
}
