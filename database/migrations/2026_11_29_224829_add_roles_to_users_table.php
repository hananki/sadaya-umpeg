<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('roles')->nullable()->after('role');
        });

        DB::table('users')->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                $roles = [];
                if (! empty($user->role)) {
                    $roles[] = $user->role;
                }
                if (! empty($user->is_admin) && ! in_array('admin', $roles, true)) {
                    $roles[] = 'admin';
                }
                if (empty($roles)) {
                    $roles[] = 'user';
                }

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['roles' => json_encode(array_values(array_unique($roles)))]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('roles');
        });
    }
};
