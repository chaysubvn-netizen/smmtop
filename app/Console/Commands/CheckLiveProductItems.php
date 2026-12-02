<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductItem;
use App\Services\FacebookLiveService;
use Illuminate\Console\Command;

class CheckLiveProductItems extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:check-live {--limit=50 : Số lượng tài khoản cần kiểm tra} {--product= : ID sản phẩm cụ thể}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kiểm tra trạng thái live/die của tài khoản Facebook trong kho sản phẩm';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limit = (int) $this->option('limit') ?: 50;
        $productId = $this->option('product');

        $this->info("Bắt đầu kiểm tra live tài khoản (giới hạn {$limit} accounts)...");

        $productQuery = Product::query()->where('delivery_type', 'auto');
        if ($productId) {
            $productQuery->where('id', $productId);
        }

        $products = $productQuery->get()->filter(function ($p) {
            $attrs = $p->attributes ?? [];
            return ($attrs['check_live_type'] ?? '') === 'clone_via_fb';
        });

        $productIds = $products->pluck('id')->all();

        if (empty($productIds)) {
            $this->warn('Không có sản phẩm nào cấu hình kiểu check live Clone Facebook.');
            return Command::SUCCESS;
        }

        $items = ProductItem::whereIn('product_id', $productIds)
            ->where('is_sold', false)
            ->orderByRaw('last_checked_at IS NULL DESC, last_checked_at ASC')
            ->limit($limit)
            ->get();

        if ($items->isEmpty()) {
            $this->info('Không có tài khoản nào tồn kho cần kiểm tra.');
            return Command::SUCCESS;
        }

        $liveCount = 0;
        $dieCount = 0;

        $bar = $this->output->createProgressBar($items->count());
        $bar->start();

        foreach ($items as $item) {
            $res = FacebookLiveService::checkItem($item);
            if ($res['status'] === 'live') {
                $liveCount++;
            } else {
                $dieCount++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Hoàn tất: {$items->count()} tài khoản đã kiểm tra. Live: {$liveCount}, Die: {$dieCount}.");

        return Command::SUCCESS;
    }
}

