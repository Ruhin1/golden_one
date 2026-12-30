@extends('admin.layouts.main')
@section('title', 'বাল্ক মেমো গ্রুপ')

@section('content')
<div class="container-fluid p-3">
    <form method="GET" class="d-flex mb-3">
        <input name="group" value="{{ $search }}" class="form-control mr-2" placeholder="গ্রুপ কোড বা ইনভয়েস নম্বর">
        <button class="btn btn-success">খুঁজুন</button>
    </form>

    <table class="table table-bordered bg-white">
        @if($groups)
            <tr><th>গ্রুপ</th><th>কাস্টমার</th><th>মেমো</th><th>মোট</th><th>বাকি</th></tr>
            @forelse($groups as $g)
                <tr>
                    <td><a href="{{ route('pos.bulk', ['group' => $g->bulk_group_id]) }}">{{ $g->bulk_group_id }}</a></td>
                    <td>{{ $g->customer?->name }}</td>
                    <td>{{ $g->memo_count }}</td>
                    <td>৳{{ number_format($g->total, 2) }}</td>
                    <td>৳{{ number_format($g->due, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">কোনো গ্রুপ নেই</td></tr>
            @endforelse
        @else
            <tr><th>ক্রম</th><th>ইনভয়েস</th><th>কাস্টমার</th><th>মোট</th><th>বাকি</th><th></th></tr>
            @forelse($sales as $sale)
                <tr>
                    <td>{{ $sale->bulk_sequence }}/{{ $sale->bulk_total }}</td>
                    <td>{{ $sale->invoice_no }}</td>
                    <td>{{ $sale->customer?->name }}</td>
                    <td>৳{{ number_format($sale->net_amount, 2) }}</td>
                    <td>৳{{ number_format($sale->due_amount, 2) }}</td>
                    <td><a href="/admin/sales/{{ $sale->id }}/invoice" target="_blank">প্রিন্ট</a></td>
                </tr>
            @empty
                <tr><td colspan="6">কিছু পাওয়া যায়নি</td></tr>
            @endforelse
        @endif
    </table>

    {{ $groups?->links() }}
</div>
@endsection