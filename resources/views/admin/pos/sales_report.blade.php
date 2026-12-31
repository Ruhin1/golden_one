@extends('admin.layouts.main')

@section('title', 'বিক্রয় রিপোর্ট')

@section('content')
<style>
    .rep-card { border: 0; border-radius: 12px; box-shadow: 0 1px 6px rgba(0,0,0,.08); }
    .rep-num { font-size: 1.35rem; font-weight: 800; }
    @media (max-width: 767px) {
        .rep-table thead { display: none; }
        .rep-table tr { display: block; border-bottom: 6px solid #f1f3f5; }
        .rep-table td { display: flex; justify-content: space-between; text-align: right; gap: 10px; }
        .rep-table td::before { content: attr(data-label); font-weight: 700; color: #6b7280; }
    }
</style>

@php
    $periods = ['today' => 'আজ', 'yesterday' => 'গতকাল', 'week' => 'এই সপ্তাহ', 'month' => 'এই মাস',
                'last_month' => 'গত মাস', 'year' => 'এই বছর', 'custom' => 'কাস্টম'];
    $types = ['all' => 'সব বিক্রয়', 'paid' => 'নগদ / পরিশোধিত', 'partial' => 'আংশিক', 'due' => 'সম্পূর্ণ বকেয়া'];
    $money = fn ($v) => '৳' . number_format((float) $v, 2);
@endphp

<div class="container-fluid py-3">
    <h4 class="fw-bold mb-1">📊 বিক্রয় রিপোর্ট</h4>
    <p class="text-muted small">{{ $from->format('d M, Y') }} থেকে {{ $to->format('d M, Y') }}</p>

    {{-- ফিল্টার --}}
    <div class="card rep-card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($periods as $key => $label)
                    <a href="{{ request()->fullUrlWithQuery(['period' => $key, 'page' => null]) }}"
                       class="btn btn-sm rounded-pill {{ $period === $key ? 'btn-success' : 'btn-outline-success' }}">{{ $label }}</a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('pos.sales.report') }}" class="row g-2">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="hidden" name="tab" value="{{ $tab }}">

                @if($period === 'custom')
                    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
                    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
                @endif

                <div class="col-12 col-md-2">
                    <input type="text" id="customerFilter" class="form-control" placeholder="নাম/মোবাইল লিখে খুঁজুন">
                </div>
                <div class="col-12 col-md-3">
                    <select name="customer_id" id="customerSelect" class="form-select">
                        <option value="">সকল কাস্টমার</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-8 col-md-2">
                    <select name="type" class="form-select">
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-4 col-md-1"><button class="btn btn-dark w-100">দেখুন</button></div>
            </form>
        </div>
    </div>

    @if($selectedCustomer)
        <div class="alert alert-warning">
            <strong>{{ $selectedCustomer->name }}</strong> — বর্তমান মোট বাকি: <strong>{{ $money($selectedCustomer->current_due) }}</strong>
        </div>
    @endif

    {{-- সারাংশ --}}
    <div class="row g-2 mb-3">
        @foreach([
            ['সর্বমোট বিক্রয়', $money($summary->net), 'text-primary'],
            ['মেমো সংখ্যা', number_format($summary->count), 'text-dark'],
            ['পরিশোধ হয়েছে', $money($summary->paid), 'text-success'],
            ['বকেয়া', $money($summary->due), 'text-danger'],
            ['ছাড়', $money($summary->discount), 'text-warning'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md">
                <div class="card rep-card h-100"><div class="card-body p-3">
                    <div class="small text-muted fw-bold">{{ $label }}</div>
                    <div class="rep-num {{ $color }}">{{ $value }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <p class="small">
        আগের সমান সময়ের তুলনায়:
        @if($change === null)
            <span class="text-muted">তুলনা করার মতো বিক্রি নেই</span>
        @else
            <strong class="{{ $change >= 0 ? 'text-success' : 'text-danger' }}">{{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }}%</strong>
        @endif
    </p>

    {{-- আদায়ের হিসাব --}}
    <div class="card rep-card mb-3">
        <div class="card-body">
            <h6 class="fw-bold">💰 এই সময়ে হাতে আসা টাকা</h6>
            <div class="d-flex justify-content-between"><span>বিক্রির সময় জমা</span><span>{{ $money($paidAtSale) }}</span></div>
            <div class="d-flex justify-content-between"><span>বকেয়া পেমেন্ট থেকে আদায়</span><span>{{ $money($duePayments) }}</span></div>
            <div class="d-flex justify-content-between border-top mt-2 pt-2 fw-bold text-success"><span>মোট আদায়</span><span>{{ $money($paidAtSale + $duePayments) }}</span></div>
            <small class="text-muted">এই হিসাবে "বিক্রয়ের ধরন" ফিল্টার প্রযোজ্য নয়।</small>
        </div>
    </div>

    {{-- তালিকা --}}
    <ul class="nav nav-tabs">
        @foreach(['memo' => 'মেমো', 'customer' => 'কাস্টমার অনুযায়ী'] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active fw-bold' : '' }}" href="{{ request()->fullUrlWithQuery(['tab' => $key, 'page' => null]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="card rep-card">
        <table class="table table-hover align-middle mb-0 rep-table">
            <thead class="table-light">
                <tr>
                    @if($tab === 'memo') <th>তারিখ</th><th>ইনভয়েস</th> @endif
                    <th>কাস্টমার</th>
                    @if($tab === 'customer') <th>মেমো</th> @endif
                    <th class="text-end">বিক্রয়</th><th class="text-end">জমা</th><th class="text-end">বাকি</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @if($tab === 'memo')
                            <td data-label="তারিখ">{{ $row->sale_date->format('d M, Y h:i A') }}</td>
                            <td data-label="ইনভয়েস">{{ $row->invoice_no }}</td>
                        @endif
                        <td data-label="কাস্টমার">{{ $row->customer->name ?? 'কাস্টমার নেই' }}</td>
                        @if($tab === 'customer') <td data-label="মেমো">{{ $row->count }}</td> @endif
                        <td data-label="বিক্রয়" class="text-end">{{ $money($tab === 'memo' ? $row->net_amount : $row->net) }}</td>
                        <td data-label="জমা" class="text-end text-success">{{ $money($tab === 'memo' ? $row->paid_amount : $row->paid) }}</td>
                        <td data-label="বাকি" class="text-end text-danger">{{ $money($tab === 'memo' ? $row->due_amount : $row->due) }}</td>
                        <td data-label="অ্যাকশন" class="text-end">
                            @if($tab === 'memo')
                                <a href="{{ route('pos.sales.invoice', $row->id) }}" target="_blank" class="btn btn-sm btn-outline-dark">🖨️ প্রিন্ট</a>
                            @elseif($row->customer)
                                <a href="{{ request()->fullUrlWithQuery(['customer_id' => $row->customer_id, 'tab' => 'memo', 'page' => null]) }}" class="btn btn-sm btn-outline-primary">মেমো দেখুন</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">এই ফিল্টারে কোনো বিক্রয় নেই</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $rows->links() }}</div>
</div>

<script>
    (function () {
        const input = document.getElementById('customerFilter');
        const select = document.getElementById('customerSelect');
        const all = Array.from(select.options);

        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            const found = all.filter((o, i) => i === 0 || o.text.toLowerCase().includes(q));
            select.replaceChildren(...found);
            select.selectedIndex = q && found.length > 1 ? 1 : 0;
        });
    })();
</script>
@endsection