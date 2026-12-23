<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>สมาชิก · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/qrcode@1.5.4/build/qrcode.min.js"></script>
</head>
<body class="bg-dark text-light min-vh-100">
<main class="container py-5" style="max-width: 900px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="{{ route('catalog.index') }}" class="text-decoration-none text-danger fw-bold">FILM STUDIO PLAY</a>
        <form method="post" action="{{ route('member.logout') }}">@csrf<button class="btn btn-outline-light btn-sm">ออกจากระบบ</button></form>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    @php($active = $member->canWatch())
    <section class="card bg-black border-secondary mb-4">
        <div class="card-body p-4">
            <span class="badge {{ $active ? 'text-bg-success' : 'text-bg-warning' }}">{{ $active ? 'รับชมได้' : 'สิทธิ์รับชมหมดอายุ' }}</span>
            <h1 class="h3 mt-3">สวัสดี {{ $member->name }}</h1>
            @if($member->trial_ends_at && $member->trial_ends_at->isFuture())
                <p class="mb-1">ทดลองใช้ฟรีถึง {{ $member->trial_ends_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
            @elseif($member->subscription_expires_at && $member->subscription_expires_at->isFuture())
                <p class="mb-1">สมาชิกใช้งานถึง {{ $member->subscription_expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
            @else
                <p class="mb-1">ต่ออายุสมาชิกได้ในราคา <strong>39 บาท / เดือน</strong> หลังชำระและส่งหลักฐาน แอดมินจะตรวจสอบก่อนเปิดสิทธิ์</p>
            @endif
            @if($active)
                <a class="btn btn-danger mt-3" href="{{ route('member.continue') }}">ดูประวัติ / ดูต่อ</a>
                <a class="btn btn-outline-light mt-3" href="{{ route('member.favorites') }}">รายการโปรด</a>
            @endif
        </div>
    </section>

    <section class="card bg-black border-secondary mb-4">
        <div class="card-body p-4">
            <h2 class="h5">ต่อสมาชิก 39 บาท / 1 เดือน</h2>
            <p class="text-secondary">โอนหรือสแกนจ่ายผ่านช่องทางที่แสดง แล้วแนบหลักฐานการชำระเงิน</p>
            @forelse($methods as $method)
                <div class="border border-secondary rounded p-3 mb-3">
                    <strong>{{ $method['name'] }}</strong>
                    @if($method['description'])<p class="small text-secondary mb-2">{{ $method['description'] }}</p>@endif
                    <dl class="row small mt-2 mb-0">
                        @foreach(($method['instructions'] ?? []) as $key => $value)
                            @if(is_scalar($value) && !in_array($key, ['type', 'amount', 'reference', 'qr_payload'], true))
                                <dt class="col-sm-4 text-secondary">{{ str($key)->replace('_', ' ')->title() }}</dt><dd class="col-sm-8 text-break">{{ $value }}</dd>
                            @endif
                        @endforeach
                    </dl>
                    @if(($method['instructions']['type'] ?? null) === 'qr')
                        <div class="mt-3 text-center">
                            <canvas class="payment-qr" data-payload="{{ $method['instructions']['qr_payload'] }}" aria-label="PromptPay QR 39 บาท"></canvas>
                            <p class="small text-secondary mb-1">สแกนเพื่อชำระ 39 บาท</p>
                            <button type="button" class="btn btn-outline-light btn-sm copy-promptpay" data-payload="{{ $method['instructions']['qr_payload'] }}">คัดลอกรหัส PromptPay</button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="alert alert-warning">ยังไม่มีช่องทางชำระเงินที่เปิดใช้งาน กรุณาติดต่อผู้ดูแล</div>
            @endforelse
            @if($methods->isNotEmpty())
            <form method="post" action="{{ route('membership.payments.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="payment_method_id">ช่องทางชำระเงิน</label>
                    <select class="form-select" name="payment_method_id" id="payment_method_id" required>
                        @foreach($methods as $method)<option value="{{ $method['id'] }}">{{ $method['name'] }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="proof">แนบสลิป (JPG, PNG, WEBP ไม่เกิน 5 MB)</label>
                    <input class="form-control" id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" required>
                </div>
                <button class="btn btn-danger">ส่งหลักฐานให้ตรวจสอบ</button>
            </form>
            @endif
        </div>
    </section>

    <section class="card bg-black border-secondary">
        <div class="card-body p-4">
            <h2 class="h5">ประวัติการชำระเงิน</h2>
            <div class="table-responsive"><table class="table table-dark table-sm align-middle">
                <thead><tr><th>วันที่</th><th>อ้างอิง</th><th>ยอด</th><th>สถานะ</th></tr></thead>
                <tbody>
                @forelse($payments as $payment)
                    <tr><td>{{ $payment->created_at->format('d/m/Y H:i') }}</td><td>{{ $payment->reference }}</td><td>{{ number_format((float) $payment->amount, 2) }}</td><td>{{ ['pending' => 'รอตรวจสอบ', 'approved' => 'อนุมัติแล้ว', 'rejected' => 'ปฏิเสธ', 'refunded' => 'คืนเงินแล้ว'][$payment->status] ?? $payment->status }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-secondary">ยังไม่มีประวัติ</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </section>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
document.querySelectorAll('.payment-qr').forEach((canvas) => {
    if (window.QRCode?.toCanvas) {
        QRCode.toCanvas(canvas, canvas.dataset.payload, { width: 220, margin: 2, errorCorrectionLevel: 'M' }, (error) => {
            if (error) canvas.insertAdjacentText('afterend', 'ไม่สามารถสร้าง QR ได้ กรุณาใช้รหัส PromptPay');
        });
    } else {
        canvas.insertAdjacentText('afterend', 'โหลดตัวสร้าง QR ไม่สำเร็จ กรุณาคัดลอกรหัส PromptPay');
    }
});
document.querySelectorAll('.copy-promptpay').forEach((button) => button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.payload);
        button.textContent = 'คัดลอกแล้ว';
    } catch (error) {
        alert('คัดลอกรหัส PromptPay ไม่สำเร็จ');
    }
}));
});
</script>
</body>
</html>
