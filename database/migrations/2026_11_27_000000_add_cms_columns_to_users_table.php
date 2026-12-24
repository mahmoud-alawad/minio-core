<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Account columns the admin panel expects on the users table
|--------------------------------------------------------------------------
|
| A fresh Laravel application only has the default users columns. Each one
| is added only when it is missing, so applications that already created
| them (or declared them in their own migration) are left untouched.
|
*/

return new class extends Migration
{
    private function users(): string
    {
        return (new (config('auth.providers.users.model')))->getTable();
    }

    public function up(): void
    {
        $table = $this->users();

        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = [
            'phone_verified_at' => fn (Blueprint $t) => $t->timestamp('phone_verified_at')->nullable(),
            'phone' => fn (Blueprint $t) => $t->string('phone', 50)->nullable(),
            'address' => fn (Blueprint $t) => $t->text('address')->nullable(),
            'locale' => fn (Blueprint $t) => $t->string('locale', 10)->nullable(),
            'timezone' => fn (Blueprint $t) => $t->string('timezone', 100)->nullable(),
            'notes' => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'blocked_at' => fn (Blueprint $t) => $t->timestamp('blocked_at')->nullable(),
            'last_login_at' => fn (Blueprint $t) => $t->timestamp('last_login_at')->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $definition($t));
            }
        }
    }

    public function down(): void
    {
        // The columns may predate this package, so they are never dropped.
    }
};
