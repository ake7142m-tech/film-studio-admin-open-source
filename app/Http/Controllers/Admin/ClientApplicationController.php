<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientApiKey;
use App\Models\ClientApplication;
use App\Services\ClientApiKeyIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientApplicationController extends Controller
{
    public function index(): View
    {
        return view('api-clients.index', [
            'clients' => ClientApplication::withCount('usageLogs')
                ->with(['apiKeys' => fn ($query) => $query->latest('id')])
                ->latest('id')
                ->get(),
            'issuedKey' => session()->pull('issued_api_key'),
            'issuedClientName' => session()->pull('issued_api_key_client'),
        ]);
    }

    public function create(): View
    {
        return view('api-clients.create');
    }

    public function store(Request $request, ClientApiKeyIssuer $issuer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'website_url' => ['nullable', 'url', 'max:2048'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'required' => 'กรุณากรอก :attribute',
            'url' => ':attribute ต้องเป็น URL ที่ถูกต้อง',
            'integer' => ':attribute ต้องเป็นจำนวนเต็ม',
        ], [
            'name' => 'ชื่อเว็บไซต์ลูกค้า',
            'website_url' => 'เว็บไซต์',
            'rate_limit_per_minute' => 'โควตาต่อนาที',
        ]);

        $issued = DB::transaction(function () use ($data, $issuer): array {
            $client = ClientApplication::create($data);
            return [$client, $issuer->issue($client)];
        });

        return redirect()->to(route_path('api-clients.index'))->with([
            'success' => 'สร้างเว็บไซต์ลูกค้าและ API key แล้ว กรุณาคัดลอก key จากกล่องแจ้งเตือนทันที',
            'issued_api_key' => $issued[1]['plaintext'],
            'issued_api_key_client' => $issued[0]->name,
        ]);
    }

    public function rotate(int $id, ClientApiKeyIssuer $issuer): RedirectResponse
    {
        $client = ClientApplication::findOrFail($id);
        $issued = DB::transaction(function () use ($client, $issuer): array {
            $client->apiKeys()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            return $issuer->issue($client, 'Rotated');
        });

        return redirect()->to(route_path('api-clients.index'))->with([
            'success' => 'หมุน API key แล้ว key เดิมถูกยกเลิกทันที กรุณาคัดลอก key ใหม่จากกล่องแจ้งเตือน',
            'issued_api_key' => $issued['plaintext'],
            'issued_api_key_client' => $client->name,
        ]);
    }

    public function revokeKey(int $id): RedirectResponse
    {
        $key = ClientApiKey::findOrFail($id);
        $key->update(['revoked_at' => $key->revoked_at ?: now()]);

        return redirect()->to(route_path('api-clients.index'))->with('success', 'ยกเลิก API key แล้ว');
    }

    public function toggle(int $id): RedirectResponse
    {
        $client = ClientApplication::findOrFail($id);
        $client->update(['is_active' => !$client->is_active]);

        return redirect()->to(route_path('api-clients.index'))->with('success', $client->is_active ? 'เปิดใช้งาน client แล้ว' : 'ปิดใช้งาน client แล้ว');
    }
}
