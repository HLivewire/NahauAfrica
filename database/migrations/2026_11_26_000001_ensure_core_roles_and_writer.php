<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = [
            'super-admin' => 'Super Admin',
            'admin' => 'Administrator',
            'editor' => 'Editor-in-Chief',
            'section-editor' => 'Section editor',
            'translator' => 'Translator',
            'author' => 'Author',
            'writer' => 'Writer',
            'contributor' => 'Contributor',
        ];

        foreach ($roles as $slug => $name) {
            if (! DB::table('roles')->where('slug', $slug)->exists()) {
                DB::table('roles')->insert([
                    'name' => $name,
                    'slug' => $slug,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Ensure user 1 (super-admin) is linked in users_roles
        $adminRole = DB::table('roles')->where('slug', 'super-admin')->first();
        if ($adminRole && DB::table('users')->where('id', 1)->exists()) {
            if (! DB::table('users_roles')->where('user_id', 1)->where('role_id', $adminRole->id)->exists()) {
                DB::table('users_roles')->insert([
                    'user_id' => 1,
                    'role_id' => $adminRole->id,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('roles')->whereIn('slug', ['writer'])->delete();
    }
};
