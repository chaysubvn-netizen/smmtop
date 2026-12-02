```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'activity_logs',
        'deposits',
        'cashflows',
        'tickets',
        'ticket_replies',
        'affiliate_withdrawals',
        'child_panels',
        'banks',
        'categories',
        'services',
        'platforms',
        'product_orders',
        'blocked_ips',
        'telegram_logs',
        'zalo_logs',
        'refills',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {

            if (!Schema::hasTable($tableName)) {
                continue;
            }

            // Kiểm tra và thêm site_id nếu chưa tồn tại
            if (!Schema::hasColumn($tableName, 'site_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('site_id')
                        ->nullable()
                        ->after('id');
                });
            }

            // Kiểm tra và thêm index nếu chưa tồn tại
            $indexes = collect(Schema::getIndexes($tableName));

            $hasIndex = $indexes->contains(function ($index) {
                return $index['columns'] === ['site_id'];
            });

            if (!$hasIndex) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->index('site_id');
                });
            }

            // Kiểm tra và thêm foreign key nếu chưa tồn tại
            $foreignKeys = collect(Schema::getForeignKeys($tableName));

            $hasForeign = $foreignKeys->contains(function ($foreign) {
                return $foreign['columns'] === ['site_id']
                    && $foreign['foreign_table'] === 'sites';
            });

            if (
                Schema::hasTable('sites')
                && !$hasForeign
            ) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('site_id')
                        ->references('id')
                        ->on('sites')
                        ->onDelete('cascade');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {

            if (
                !Schema::hasTable($tableName)
                || !Schema::hasColumn($tableName, 'site_id')
            ) {
                continue;
            }

            // Xóa foreign key nếu tồn tại
            $foreignKeys = collect(Schema::getForeignKeys($tableName));

            foreach ($foreignKeys as $foreign) {
                if (
                    $foreign['columns'] === ['site_id']
                    && $foreign['foreign_table'] === 'sites'
                ) {
                    Schema::table($tableName, function (Blueprint $table) {
                        $table->dropForeign(['site_id']);
                    });

                    break;
                }
            }

            // Xóa index riêng của site_id nếu tồn tại
            $indexes = collect(Schema::getIndexes($tableName));

            $hasIndex = $indexes->contains(function ($index) {
                return $index['columns'] === ['site_id']
                    && !$index['primary'];
            });

            if ($hasIndex) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropIndex(['site_id']);
                });
            }

            // Xóa cột site_id
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('site_id');
            });
        }
    }
};
