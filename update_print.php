<?php
// ব্যবহার: php update_print.php <PosController.php> <sales_index.blade.php> <invoice.blade.php>
if ($argc !== 4) exit("৩টি ফাইলের পাথ দিন: কন্ট্রোলার, sales_index, invoice\n");

$paths = array_slice($argv, 1);
$old = [];
foreach ($paths as $p) {
    if (!is_file($p)) exit("ফাইল পাওয়া যায়নি: $p\n");
    $old[] = file_get_contents($p);
}
[$ctl, $idx, $inv] = array_map(fn ($c) => str_replace("\r\n", "\n", $c), $old);
if (str_contains($ctl, 'showBulkInvoice')) exit("আগেই আপডেট করা হয়েছে।\n");

function fail($what) { exit("থেমে গেছি, কোনো ফাইল বদলায়নি। পাওয়া যায়নি:\n$what\n"); }

// $from থাকলে সেই অংশের পরের প্রথম মিলটি বদলাবে
function edit(&$code, $find, $new, $mode = 'replace', $from = null) {
    $start = $from ? strpos($code, $from) : 0;
    if ($start === false) fail($from);
    $pos = strpos($code, $find, $start);
    if ($pos === false) fail($find);
    if ($mode === 'before') $new = $new . "\n" . $find;
    if ($mode === 'after')  $new = $find . "\n" . $new;
    $code = substr_replace($code, $new, $pos, strlen($find));
}

/* ================= কন্ট্রোলার ================= */
$in = 'function salesIndex(';
edit($ctl, '$q->where(\'invoice_no\', \'like\', "%{$search}%")', <<<'CODE'
$q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('bulk_group_id', 'like', "%{$search}%")
CODE, 'replace', $in);

edit($ctl, '$startDate = $request->filled(\'start_date\')', <<<'CODE'
if ($request->filled('bulk_group')) {
            $query->where('bulk_group_id', $request->bulk_group);
        }
        if ($request->memo_type === 'bulk') {
            $query->whereNotNull('bulk_group_id');
        } elseif ($request->memo_type === 'single') {
            $query->whereNull('bulk_group_id');
        }

        $startDate = $request->filled('start_date')
CODE, 'replace', $in);

edit($ctl, "\$request->get('due_filter', 'due');", "\$request->get('due_filter', \$request->filled('bulk_group') ? 'all' : 'due');", 'replace', $in);

edit($ctl, 'public function showInvoice(', <<<'CODE'
public function showBulkInvoice($group)
    {
        $sales = Sale::with(['customer', 'user', 'items.product'])
            ->where('bulk_group_id', $group)
            ->orderBy('bulk_sequence')
            ->get();

        abort_if($sales->isEmpty(), 404);

        return view('admin.pos.invoice', [
            'sales'    => $sales,
            'sale'     => $sales->first(),
            'settings' => Setting::first(),
            'isEmbed'  => request()->boolean('embed'),
        ]);
    }

    public function showInvoice(
CODE);

/* ================= ইনভয়েস ================= */
$inv = str_replace('#invoice-capture-area {', '.invoice-page {', $inv);
edit($inv, '.no-print-bar { display: none !important; }', <<<'CODE'
            .invoice-page:not(:last-of-type) { break-after: page; page-break-after: always; }
CODE, 'after');
edit($inv, '<div id="invoice-capture-area">', <<<'CODE'
@foreach(($sales ?? [$sale]) as $sale)
    <div @if($loop->first) id="invoice-capture-area" @endif class="invoice-page">
CODE);
edit($inv, '@if($sale->user)', <<<'CODE'
@if($sale->bulk_group_id)
                    <p><span class="label">মেমো:</span> {{ $sale->bulk_sequence }}/{{ $sale->bulk_total }}</p>
                @endif
CODE, 'before');
$inv = preg_replace('/@if\(!\$isEmbed\)\s*<script>/', "@endforeach\n\n    \$0", $inv, 1, $n);
if (!$n) fail('ইনভয়েসের শেষের script অংশ');

/* ================= বিক্রির ইতিহাস ================= */
$tag = <<<'CODE'
@if($sale->bulk_group_id)
                                <div class="mt-1 d-flex flex-wrap gap-1">
                                    <a href="{{ route('pos.sales.index', ['bulk_group' => $sale->bulk_group_id]) }}" class="badge bg-light text-dark border text-decoration-none">📦 বাল্ক {{ $sale->bulk_sequence }}/{{ $sale->bulk_total }} · সব দেখুন</a>
                                    <button type="button" class="badge bg-success border-0" @click="printBulk('{{ $sale->bulk_group_id }}')">🖨️ সব প্রিন্ট</button>
                                </div>
                                @endif
CODE;
foreach (['font-monospace fs-6">{{ $sale->invoice_no }}</span>', 'border font-monospace">{{ $sale->invoice_no }}</span>'] as $a) {
    edit($idx, $a, $tag, 'after');
}

edit($idx, '<input type="hidden" name="due_filter" value="{{ $dueFilter }}">', <<<'CODE'
                <input type="hidden" name="memo_type" value="{{ request('memo_type') }}">
CODE, 'after');

edit($idx, '<div class="card border-0 shadow-sm d-none d-lg-block">', <<<'CODE'
<div class="d-flex flex-wrap gap-2 mb-3">
        @foreach(['' => 'সব ধরনের মেমো', 'single' => 'সিঙ্গেল মেমো', 'bulk' => 'বাল্ক মেমো'] as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['memo_type' => $key ?: null, 'bulk_group' => null, 'page' => 1]) }}"
               class="btn btn-sm due-toggle-btn {{ request('memo_type', '') === $key && !request('bulk_group') ? 'btn-dark' : 'btn-outline-dark' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if(request('bulk_group'))
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
            <strong class="me-auto">📦 গ্রুপ: {{ request('bulk_group') }}</strong>
            <button type="button" class="btn btn-success btn-sm fw-bold" @click="printBulk(@js(request('bulk_group')))">🖨️ সব মেমো প্রিন্ট / PDF</button>
            <button type="button" class="btn btn-outline-success btn-sm fw-bold" :disabled="isGeneratingShare" @click="shareBulk(@js(request('bulk_group')))"
                    x-text="isGeneratingShare ? 'তৈরি হচ্ছে...' : 'PDF শেয়ার'"></button>
        </div>
    @endif

CODE, 'before');

edit($idx, 'confirmDelete(saleId, invoiceNo) {', <<<'CODE'
async printBulk(group) {
                if (!this.isNativeApp) {
                    window.open(`/admin/sales/bulk/${encodeURIComponent(group)}/invoice`, '_blank');
                    return;
                }
                this.selectedSaleId = group;
                this.selectedInvoiceNo = group;
                await this.printA4Invoice();
            },

            async shareBulk(group) {
                this.selectedSaleId = group;
                this.selectedInvoiceNo = group;
                await this.shareOnWhatsApp();
            },

            confirmDelete(saleId, invoiceNo) {
CODE);

edit($idx, 'iframe.src = `/admin/sales/${saleId}/invoice?embed=1`;', <<<'CODE'
iframe.src = String(saleId).startsWith('BLK-')
                            ? `/admin/sales/bulk/${saleId}/invoice?embed=1`
                            : `/admin/sales/${saleId}/invoice?embed=1`;
CODE);

// PDF-এ প্রতিটি মেমো আলাদা পাতায়
$pdf = <<<'CODE'
const { jsPDF } = window.jspdf;
                    const pdf = new jsPDF('p', 'pt', 'a4');
                    const pages = iframe.contentDocument.querySelectorAll('.invoice-page');
                    const pageWidth = pdf.internal.pageSize.getWidth();
                    const maxHeight = pdf.internal.pageSize.getHeight();

                    for (let i = 0; i < pages.length; i++) {
                        const canvas = await html2canvas(pages[i], { scale: pages.length > 1 ? 1.5 : 2, useCORS: true, backgroundColor: '#ffffff' });
                        let width = pageWidth;
                        let height = (canvas.height * width) / canvas.width;
                        if (height > maxHeight) {
                            width = width * maxHeight / height;
                            height = maxHeight;
                        }
                        if (i > 0) pdf.addPage();
                        pdf.addImage(canvas.toDataURL('image/jpeg', 0.95), 'JPEG', (pageWidth - width) / 2, 0, width, height);
                    }

CODE;
$idx = preg_replace_callback('/const target = iframe\.contentDocument.*?pdf\.addImage\([^\n]*\n/s', fn () => $pdf, $idx, 1, $n);
if (!$n) fail('PDF তৈরির অংশ');

foreach ([$ctl, $idx, $inv] as $i => $code) {
    file_put_contents($paths[$i] . '.backup', $old[$i]);
    file_put_contents($paths[$i], $code);
}
echo "সফল! ৩টি ফাইল আপডেট হয়েছে (ব্যাকআপ: .backup)।\n";
