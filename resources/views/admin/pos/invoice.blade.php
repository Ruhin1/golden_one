@php
    $list = isset($sales) ? $sales : collect([$sale]);
    $cur = $settings->currency_symbol ?? '৳';
    $weights = ['5kg' => '(৫ কেজি)', '1kg' => '(১ কেজি)', '500g' => '(৫০০ গ্রাম)', '250g' => '(২৫০ গ্রাম)',
                '100g' => '(১০০ গ্রাম)', '50g' => '(৫০ গ্রাম)', 'khula' => '(খোলা)'];
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice_{{ $list->count() > 1 ? $list->first()->bulk_group_id : $list->first()->invoice_no }}</title>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
<style>
    @page { size: A4 portrait; margin: 14mm; }
    * { box-sizing: border-box; }
    body { font-family: 'Hind Siliguri', sans-serif; color: #1C231F; background: #EDECE7; margin: 0; }
    .mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
    .bar { position: sticky; top: 0; background: #fff; padding: 12px; text-align: center; border-bottom: 1px solid #e5e7eb; }
    .bar button { border: 0; border-radius: 8px; padding: 10px 20px; font-weight: 700; cursor: pointer; }
    .invoice-page { max-width: 800px; margin: 24px auto; background: #fff; padding: 40px 44px; }
    .head { display: flex; justify-content: space-between; border-bottom: 3px solid #0F6F4C; padding-bottom: 16px; margin-bottom: 20px; }
    .head img { max-height: 50px; }
    .company { font-size: 20px; font-weight: 700; color: #0B5A3D; margin: 0; }
    .muted { font-size: 12px; color: #6B7280; margin: 0; line-height: 1.5; }
    .meta { text-align: right; font-size: 13px; }
    .meta p { margin: 2px 0; }
    .pill { display: inline-block; background: #0F6F4C; color: #fff; font-weight: 700; padding: 5px 16px; border-radius: 5px; }
    .boxes { display: flex; gap: 15px; margin-bottom: 20px; }
    .box { flex: 1; background: #E7F3EC; border-radius: 8px; padding: 14px 18px; font-size: 13px; }
    .box p { margin: 2px 0; }
    .box .label { font-size: 11px; font-weight: 700; color: #0B5A3D; }
    .box .name { font-size: 15px; font-weight: 700; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 20px; }
    th { background: #1C231F; color: #fff; padding: 8px 10px; text-align: left; }
    td { padding: 8px 10px; border-bottom: 1px solid #eee; }
    .num { text-align: right; }
    .totals { width: 300px; margin-left: auto; font-size: 13px; }
    .totals div { display: flex; justify-content: space-between; padding: 5px 10px; }
    .totals .grand { background: #FBF0DD; font-weight: 700; border-radius: 5px; }
    .sign { display: flex; justify-content: space-between; margin-top: 70px; font-size: 12px; }
    .sign div { border-top: 1px dashed #9CA3AF; width: 170px; text-align: center; padding-top: 6px; }
    .foot { text-align: center; margin-top: 30px; padding-top: 14px; border-top: 1px solid #eee; font-size: 11px; color: #6B7280; }
    @media print {
        body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bar { display: none; }
        .invoice-page { margin: 0 auto; padding: 0; break-after: page; page-break-after: always; }
        .invoice-page:last-of-type { break-after: auto; page-break-after: auto; }
    }
</style>
</head>
<body>

@if(!$isEmbed)
<div class="bar">
    <button style="background:#0F6F4C;color:#fff" onclick="window.print()">🖨️ প্রিন্ট করুন ({{ $list->count() }}টি মেমো)</button>
    <button onclick="window.close()">বন্ধ করুন</button>
</div>
@endif

@foreach($list as $memo)
<div class="invoice-page" @if($loop->first) id="invoice-capture-area" @endif>
    <div class="head">
        <div>
            @if(!empty($settings->logo))
                <img src="{{ asset('storage/' . $settings->logo) }}" alt="Logo">
            @endif
            <p class="company">{{ $settings->company_name ?? 'GF Food and Beverage Ltd' }}</p>
            <p class="muted">
                @if(!empty($settings->address)) {{ $settings->address }}<br> @endif
                @if(!empty($settings->phone)) ফোন: {{ $settings->phone }} @endif
                @if(!empty($settings->email)) | {{ $settings->email }} @endif
            </p>
        </div>
        <div class="meta">
            <div class="pill">ইনভয়েস</div>
            <p>নং: <strong class="mono">#{{ $memo->invoice_no }}</strong></p>
            <p>তারিখ: {{ $memo->sale_date->format('d M, Y') }}</p>
            @if($memo->user)<p>বিক্রয়কারী: {{ $memo->user->name }}</p>@endif
            @if($memo->bulk_group_id)<p>মেমো: {{ $memo->bulk_sequence }}/{{ $memo->bulk_total }}</p>@endif
        </div>
    </div>

    <div class="boxes">
        <div class="box">
            <p class="label">বিল প্রাপক</p>
            <p class="name">{{ $memo->customer->name ?? 'ক্যাশ / ওয়াক-ইন কাস্টমার' }}</p>
            @if($memo->customer?->phone)<p>মোবাইল: {{ $memo->customer->phone }}</p>@endif
            @if($memo->customer?->address)<p>{{ $memo->customer->address }}</p>@endif
        </div>
        @if($memo->payment_service)
            <div class="box" style="text-align:right">
                <p class="label">কোরিয়ার সার্ভিস</p>
                <p class="name">{{ $memo->payment_service }}</p>
            </div>
        @endif
    </div>

    <table>
        <thead>
            <tr><th>ক্র.</th><th>পণ্যের বিবরণ</th><th>পরিমাণ</th><th class="num">একক মূল্য</th><th class="num">মোট</th></tr>
        </thead>
        <tbody>
            @foreach($memo->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->product->name ?? 'N/A' }} {{ $weights[$item->unit_type] ?? '' }}</td>
                    <td class="mono">{{ $item->quantity }}</td>
                    <td class="num mono">{{ $cur }}{{ number_format($item->applied_price, 2) }}</td>
                    <td class="num mono">{{ $cur }}{{ number_format($item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>সাব-টোটাল:</span><span class="mono">{{ $cur }}{{ number_format($memo->gross_amount, 2) }}</span></div>
        <div><span>ছাড় (-):</span><span class="mono">{{ $cur }}{{ number_format($memo->discount_amount, 2) }}</span></div>
        <div class="grand"><span>ইনভয়েস সর্বমোট:</span><span class="mono">{{ $cur }}{{ number_format($memo->net_amount, 2) }}</span></div>
        <div><span>জমা:</span><span class="mono">{{ $cur }}{{ number_format($memo->paid_amount, 2) }}</span></div>
        <div><strong>এই ইনভয়েসের বকেয়া:</strong><strong class="mono">{{ $cur }}{{ number_format($memo->due_amount, 2) }}</strong></div>
    </div>

    <div class="sign">
        <div>কর্তৃপক্ষের স্বাক্ষর</div>
        <div>কাস্টমারের স্বাক্ষর</div>
    </div>
    <div class="foot">{{ $settings->invoice_footer_note ?? 'আমাদের সাথে ব্যবসা করার জন্য ধন্যবাদ!' }}</div>
</div>
@endforeach

@if(!$isEmbed)
<script>
    window.onload = () => document.fonts.ready.then(() => setTimeout(() => window.print(), 500));
</script>
@endif
</body>
</html>
