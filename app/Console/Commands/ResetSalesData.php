<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetSalesData extends Command
{
    protected $signature = 'shop:reset-sales';
    protected $description = 'বিক্রি ও পেমেন্টের ডাটা মুছে কাস্টমারের বকেয়া ০ করে';

    public function handle(): int
    {
        $db = DB::connection()->getDatabaseName();

        if (!$this->confirm("'{$db}' ডাটাবেজের sales, sale_items, customer_payments মুছে যাবে। নিশ্চিত?")) {
            $this->info('বাতিল করা হলো।');
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach (['sale_items', 'sales', 'customer_payments'] as $table) {
                DB::table($table)->truncate();
                $this->line("{$table}: খালি হয়েছে");
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        DB::table('customers')->update([
            'opening_due' => 0,
            'opening_due_paid' => 0,
            'current_due' => 0,
        ]);
        $this->line('customers: বকেয়ার তিনটি কলাম ০ হয়েছে');

        $this->info('কাজ সম্পন্ন।');
        return self::SUCCESS;
    }
}