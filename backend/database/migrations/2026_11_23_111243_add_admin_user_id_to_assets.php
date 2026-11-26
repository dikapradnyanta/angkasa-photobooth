<?php

use App\Models\AdminUser;
use App\Models\Asset;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        $adminId = (string) AdminUser::query()->first()?->_id;

        if ($adminId !== '') {
            Asset::query()->whereNull('admin_user_id')->update(['admin_user_id' => $adminId]);
        }

        Schema::connection('mongodb')->table('assets', function (Blueprint $collection) {
            $collection->index(['admin_user_id' => 1, 'type' => 1, 'is_active' => 1, 'sort_order' => 1]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('assets', function (Blueprint $collection) {
            $collection->dropIndex(['admin_user_id' => 1, 'type' => 1, 'is_active' => 1, 'sort_order' => 1]);
        });
    }
};
