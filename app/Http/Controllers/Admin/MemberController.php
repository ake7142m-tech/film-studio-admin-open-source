<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Member;
use App\Services\CoinLedger;
use App\Support\ThaiBanks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MemberController extends CrudController
{
    protected function model(): string { return Member::class; }
    protected function prefix(): string { return 'members'; }
    protected function title(): string { return 'สมาชิก'; }
    protected function searchable(): array { return ['name', 'lastname', 'username', 'email', 'phone', 'bank_account']; }

    protected function columns(): array
    {
        return [
            ['key' => 'id', 'label' => '#'],
            ['key' => 'name', 'label' => 'ชื่อ'],
            ['key' => 'username', 'label' => 'Username'],
            ['key' => 'email', 'label' => 'อีเมล'],
            ['key' => 'bank_account', 'label' => 'เลขบัญชีสมาชิก'],
            ['key' => 'bank_code', 'label' => 'ธนาคาร', 'type' => 'bank'],
            ['key' => 'coins', 'label' => 'เครดิต', 'type' => 'coins'],
            ['key' => 'is_banned', 'label' => 'สถานะ', 'type' => 'banned'],
        ];
    }

    protected function filters(): array
    {
        return ['status' => ['label' => 'ทุกสถานะ', 'options' => ['active' => 'ปกติ', 'banned' => 'ระงับ']]];
    }

    protected function scope($query, Request $request)
    {
        return match ($request->query('status')) {
            'active' => $query->where('is_banned', false),
            'banned' => $query->where('is_banned', true),
            default => $query,
        };
    }

    protected function rowActions(): array
    {
        return [
            ['label' => 'เครดิต / ประวัติ', 'icon' => 'bi-coin', 'class' => 'btn-outline-warning', 'route' => 'members.coins'],
            ['label' => 'ระงับบัญชี', 'icon' => 'bi-slash-circle', 'class' => 'btn-outline-danger', 'route' => 'members.ban',
                'method' => 'post', 'confirm' => 'ระงับบัญชีนี้?', 'when' => fn ($member) => !$member->is_banned],
            ['label' => 'ปลดระงับ', 'icon' => 'bi-check-circle', 'class' => 'btn-outline-success', 'route' => 'members.ban',
                'method' => 'post', 'confirm' => 'ปลดระงับบัญชีนี้?', 'when' => fn ($member) => $member->is_banned],
        ];
    }

    protected function fields(?int $id = null): array
    {
        $fields = [
            'name' => ['label' => 'ชื่อ', 'type' => 'text', 'rules' => ['required', 'max:80']],
            'lastname' => ['label' => 'นามสกุล', 'type' => 'text', 'rules' => ['nullable', 'max:80']],
            'birthday' => ['label' => 'วันเกิด', 'type' => 'date', 'rules' => ['nullable', 'date']],
            'bank_account' => ['label' => 'เลขบัญชีสมาชิก', 'type' => 'text',
                'rules' => ['nullable', 'string', 'max:50', 'required_with:bank_code']],
            'bank_code' => ['label' => 'ชื่อธนาคาร', 'type' => 'bank_select', 'options' => ThaiBanks::all(),
                'rules' => ['nullable', 'string', 'required_with:bank_account', Rule::in(array_keys(ThaiBanks::all()))]],
            'email' => ['label' => 'อีเมล', 'type' => 'email',
                'rules' => ['nullable', 'email', 'max:160', Rule::unique('members', 'email')->ignore($id)]],
            'phone' => ['label' => 'เบอร์โทร', 'type' => 'text', 'rules' => ['nullable', 'max:30']],
            'username' => ['label' => 'Username', 'type' => 'text',
                'rules' => ['required', 'max:100', Rule::unique('members', 'username')->ignore($id)]],
            'password' => ['label' => 'รหัสผ่าน', 'type' => 'password',
                'help' => $id ? 'เว้นว่างไว้ถ้าไม่ต้องการเปลี่ยนรหัสผ่าน' : null,
                'rules' => $id ? ['nullable', 'min:8'] : ['required', 'min:8']],
        ];

        if (!$id) {
            $fields['current_credit'] = ['label' => 'ยอดเครดิตปัจจุบัน', 'type' => 'number', 'virtual' => true,
                'default' => 0, 'help' => 'ยอดนี้จะบันทึกเป็นยอดเริ่มต้น และเพิ่มรายการประวัติเครดิตให้อัตโนมัติ',
                'rules' => ['nullable', 'integer', 'min:0', 'max:1000000']];
        }

        return $fields;
    }

    protected function created(Model $row, Request $request): void
    {
        $initial = (int) $request->input('current_credit', 0);
        if ($initial > 0) {
            app(CoinLedger::class)->adjust($row, $initial, 'ยอดเริ่มต้น', 'initial', Auth::guard('admin')->id());
        }
    }

    public function coins(int $id)
    {
        $member = Member::findOrFail($id);

        return view('members.coins', [
            'member' => $member,
            'transactions' => $member->coinTransactions()->with('admin')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function adjust(Request $request, int $id, CoinLedger $ledger): RedirectResponse
    {
        $member = Member::findOrFail($id);
        $data = $request->validate([
            'mode' => ['required', Rule::in(['add', 'sub'])],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['amount' => 'จำนวนเครดิต', 'note' => 'หมายเหตุ']);

        $signed = $data['mode'] === 'add' ? (int) $data['amount'] : -(int) $data['amount'];
        try {
            $tx = $ledger->adjust($member, $signed, $data['note'] ?? 'โดยแอดมิน', 'admin_adjust', Auth::guard('admin')->id());
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', 'ไม่สามารถปรับเครดิตได้: ' . $e->getMessage());
        }

        return redirect()->to(route_path('members.coins', $member->id))
            ->with('success', 'ปรับยอดสำเร็จ เหลือ ' . number_format($tx->balance_after) . ' เครดิต');
    }

    public function toggleBan(int $id): RedirectResponse
    {
        $member = Member::findOrFail($id);
        $member->is_banned = !$member->is_banned;
        $member->save();

        return back()->with('success', $member->is_banned ? 'ระงับบัญชีแล้ว' : 'ปลดระงับบัญชีแล้ว');
    }
}
