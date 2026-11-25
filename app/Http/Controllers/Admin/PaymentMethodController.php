<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller
{
    public function __construct(private PaymentManager $payments)
    {
    }

    public function index()
    {
        return view('payment-methods.index', [
            'methods' => PaymentMethod::orderBy('sort_order')->orderBy('id')->get(),
            'drivers' => $this->payments->drivers(),
        ]);
    }

    public function create()
    {
        return $this->form(new PaymentMethod(['is_active' => true, 'sort_order' => 0]));
    }

    public function edit(int $id)
    {
        return $this->form(PaymentMethod::findOrFail($id));
    }

    public function store(Request $request): RedirectResponse
    {
        PaymentMethod::create($this->validated($request, null));

        return redirect()->to(route_path('payment-methods.index'))->with('success', 'เพิ่มวิธีชำระเงินแล้ว หน้าบ้านจะแสดงทันที');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $method = PaymentMethod::findOrFail($id);
        $method->update($this->validated($request, $method));

        return redirect()->to(route_path('payment-methods.index'))->with('success', 'บันทึกแล้ว');
    }

    public function destroy(int $id): RedirectResponse
    {
        PaymentMethod::findOrFail($id)->delete();

        return redirect()->to(route_path('payment-methods.index'))->with('success', 'ลบแล้ว');
    }

    public function toggle(int $id): RedirectResponse
    {
        $method = PaymentMethod::findOrFail($id);
        $method->update(['is_active' => !$method->is_active]);

        return back()->with('success', $method->is_active ? 'เปิดใช้งานแล้ว' : 'ปิดใช้งานแล้ว');
    }

    private function form(PaymentMethod $method)
    {
        return view('payment-methods.form', ['method' => $method, 'drivers' => $this->payments->drivers()]);
    }

    /** Validates the common fields plus only the settings belonging to the chosen driver. */
    private function validated(Request $request, ?PaymentMethod $existing): array
    {
        $base = $request->validate([
            'driver' => ['required', Rule::in($this->payments->keys())],
            'name' => ['required', 'max:100'],
            'description' => ['nullable', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], $this->messages(), ['driver' => 'ประเภท', 'name' => 'ชื่อที่แสดง', 'description' => 'คำอธิบาย', 'sort_order' => 'ลำดับ']);

        $driver = $this->payments->driver($base['driver']);
        $old = ($existing && $existing->driver === $driver->key()) ? ($existing->config ?? []) : [];

        $rules = [];
        $labels = [];
        foreach ($driver->fields() as $name => $field) {
            $key = "config.{$driver->key()}.{$name}";
            $rules[$key] = $field['rules'] ?? ['nullable'];
            $labels[$key] = $field['label'];

            // A secret that is already saved may be left blank to keep it.
            if (!empty($field['secret']) && !empty($old[$name])) {
                $rules[$key] = ['nullable', 'string', 'max:500'];
            }
        }
        $validated = $request->validate($rules, $this->messages(), $labels);

        $config = [];
        foreach ($driver->fields() as $name => $field) {
            $value = data_get($validated, "config.{$driver->key()}.{$name}");
            if (($value === null || $value === '') && !empty($field['secret'])) {
                $value = $old[$name] ?? null;
            }
            $config[$name] = ($value === '') ? null : $value;
        }

        return [
            'driver' => $driver->key(),
            'name' => $base['name'],
            'description' => ($base['description'] ?? '') === '' ? null : $base['description'],
            'sort_order' => (int) ($base['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'config' => $config,
        ];
    }

    private function messages(): array
    {
        return [
            'required' => 'กรุณากรอก :attribute',
            'max' => ':attribute ต้องไม่เกิน :max ตัวอักษร',
            'regex' => ':attribute รูปแบบไม่ถูกต้อง',
            'in' => ':attribute ไม่ถูกต้อง',
            'integer' => ':attribute ต้องเป็นจำนวนเต็ม',
        ];
    }
}
