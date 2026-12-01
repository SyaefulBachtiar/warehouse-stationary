<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
        });

        $users = DB::table('users')->orderBy('id')->get(['id', 'email', 'name']);
        $usedUsernames = [];

        foreach ($users as $user) {
            $emailPrefix = Str::before((string) $user->email, '@');
            $base = Str::lower(Str::slug($emailPrefix !== '' ? $emailPrefix : (string) $user->name, '_'));

            if ($base === '') {
                $base = 'user_'.$user->id;
            }

            $candidate = $base;
            $suffix = 1;

            while (in_array($candidate, $usedUsernames, true)) {
                $candidate = "{$base}_{$suffix}";
                $suffix++;
            }

            $usedUsernames[] = $candidate;

            DB::table('users')
                ->where('id', $user->id)
                ->update(['username' => $candidate]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
