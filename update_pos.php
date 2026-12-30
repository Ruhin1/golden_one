<?php
// ব্যবহার: php update_pos.php resources/views/.../pos.blade.php

$file = $argv[1] ?? null;
if (!$file || !is_file($file)) exit("ফাইলের সঠিক পাথ দিন।\n");

$original = file_get_contents($file);
$code = str_replace("\r\n", "\n", $original);
if (str_contains($code, 'memoCount')) exit("ফাইলে আগেই memoCount আছে। মূল (আপডেটের আগের) ফাইল দিন।\n");

function edit(&$code, $find, $new, $mode = 'replace') {
    if (substr_count($code, $find) !== 1) {
        exit("থেমে গেছি, ফাইল অপরিবর্তিত আছে। এই অংশ ঠিক একবার পাওয়া যায়নি:\n$find\n");
    }
    if ($mode === 'before') $new = $new . "\n" . $find;
    if ($mode === 'after')  $new = $find . "\n" . $new;
    $code = str_replace($find, $new, $code);
}

// ১. মেমো সংখ্যার বক্স
edit($code, '<div class="grid grid-cols-2 gap-2 pt-2">', <<<'CODE'
<div class="rounded-xl p-2 border border-gray-200">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-gray-700">মেমো সংখ্যা <small class="text-gray-400">(১–২৪)</small></span>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="setMemoCount(memoCount - 1)" :disabled="memoCount <= 1" class="w-9 h-9 bg-gray-200 rounded-lg font-bold disabled:opacity-40">−</button>
                            <input type="number" x-ref="memoInput" min="1" max="24" inputmode="numeric" :value="memoCount"
                                   @change="setMemoCount($event.target.value)" @click="$event.target.select()"
                                   class="w-14 h-9 border rounded-lg text-center font-bold pos-mono">
                            <button type="button" @click="setMemoCount(memoCount + 1)" :disabled="memoCount >= 24" class="w-9 h-9 bg-gray-200 rounded-lg font-bold disabled:opacity-40">+</button>
                        </div>
                    </div>
                    <div x-show="memoCount > 1" x-cloak class="mt-2 text-xs font-bold pos-mono" style="color:var(--pos-accent)">
                        <span x-text="memoCount"></span>টি মেমোর মোট: ৳<span x-text="(grandTotal * memoCount).toFixed(2)"></span>
                        | জমা: ৳<span x-text="((Number(paidAmount) || 0) * memoCount).toFixed(2)"></span>
                        | বাকি: ৳<span x-text="(dueAmount * memoCount).toFixed(2)"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-2">
CODE);

// ২. সাকসেস মোডালে গ্রুপ লিংক
edit($code, '<p class="text-xs font-bold text-gray-400 uppercase tracking-wide">', <<<'CODE'
<template x-if="bulkGroup">
                <a :href="'{{ route('pos.bulk') }}?group=' + bulkGroup" target="_blank" class="block p-2 rounded-lg text-sm font-bold" style="background:var(--pos-accent-light); color:var(--pos-accent)">
                    গ্রুপ: <span x-text="bulkGroup"></span> — সব মেমো দেখুন
                </a>
            </template>

CODE, 'before');

// ৩. স্টকের হিসাব
edit($code, ':disabled="remainingStock(product) < ut.grams"', ':disabled="remainingStock(product) < ut.grams * memoCount"');
edit($code, 'return product.stock_in_grams - this.cartWeightForProduct(product.id);', 'return product.stock_in_grams - this.cartWeightForProduct(product.id) * this.memoCount;');
edit($code, 'if (this.remainingStock(product) < grams) {', 'if (this.remainingStock(product) < grams * this.memoCount) {');
edit($code, 'if (this.remainingStock(product) < this.gramsForUnit(item.unit_type)) {', 'if (this.remainingStock(product) < this.gramsForUnit(item.unit_type) * this.memoCount) {');
edit($code, 'Math.floor((product.stock_in_grams - otherGrams) / unitGrams)', 'Math.floor((product.stock_in_grams / this.memoCount - otherGrams) / unitGrams)');

// ৪. state ও init
edit($code, 'completedSale: null,', <<<'CODE'
            memoCount: 1,
            bulkGroup: null,
CODE, 'after');
edit($code, 'this.getallpaymentserivceprovidersnames();', <<<'CODE'
                this.$watch('cart.length', length => { if (length === 0) this.memoCount = 1; });
CODE, 'after');

// ৫. নতুন মেথড
edit($code, 'addToCart(product, unitType) {', <<<'CODE'
get maxMemoByStock() {
                return this.cart.reduce((max, item) => {
                    const product = this.products.find(p => p.id === item.product.id) || item.product;
                    const weight = this.cartWeightForProduct(product.id);
                    return weight > 0 ? Math.min(max, Math.floor(product.stock_in_grams / weight)) : max;
                }, 24);
            },

            setMemoCount(value) {
                let count = parseInt(value, 10);
                if (!Number.isFinite(count) || count < 1) count = 1;
                count = Math.min(count, 24);

                const max = Math.max(1, this.maxMemoByStock);
                if (count > max) {
                    count = max;
                    Swal.fire({ icon: 'warning', title: 'পর্যাপ্ত স্টক নেই', text: `এই স্টকে সর্বোচ্চ ${max}টি মেমো করা যাবে।` });
                }

                this.memoCount = count;
                this.$refs.memoInput.value = count;
            },

            addToCart(product, unitType) {
CODE);

// ৬. বিক্রি সম্পন্ন করা
edit($code, 'payment_service: this.selectedPaymentService,', <<<'CODE'
                    memo_count: this.memoCount,
CODE, 'after');
edit($code, 'this.isSubmitting = true;', <<<'CODE'
if (this.memoCount > 1) {
                    const answer = await Swal.fire({
                        icon: 'question',
                        title: `${this.memoCount}টি মেমো তৈরি হবে`,
                        text: `মোট বিল ৳${(this.grandTotal * this.memoCount).toFixed(2)}`,
                        showCancelButton: true,
                        confirmButtonText: 'হ্যাঁ, তৈরি করুন',
                        cancelButtonText: 'বাতিল'
                    });
                    if (!answer.isConfirmed) return;
                }

                this.isSubmitting = true;
CODE);
edit($code, 'this.completedSale = result.sale;', <<<'CODE'
                        this.cart.forEach(item => {
                            const product = this.products.find(p => p.id === item.product.id);
                            if (product) product.stock_in_grams -= this.gramsForUnit(item.unit_type) * item.quantity * result.memo_count;
                        });
                        this.bulkGroup = result.bulk_group;
                        this.memoCount = 1;
CODE, 'after');

file_put_contents($file . '.backup', $original);
file_put_contents($file, $code);
echo "সফল! ফাইল আপডেট হয়েছে। ব্যাকআপ: $file.backup\n";
