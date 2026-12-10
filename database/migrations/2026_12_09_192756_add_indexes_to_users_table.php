<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Filtering indexes (Role aur Status ke liye)
            $table->index('role');
            $table->index('is_active');

            // Search indexes (Name aur Email ke liye)
            // Note: Humne first_name aur last_name ke liye alag indexes lagaye hain
            // Agar aap full name search karte hain toh composite index (first_name, last_name) bhi laga sakte hain.
            $table->index('first_name');
            $table->index('last_name');
            $table->index('email'); // Pehle se unique hai but index ensure karte hain
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['first_name']);
            $table->dropIndex(['last_name']);
            // $table->dropIndex(['email']); // Agar email unique hai toh ye drop error de sakta hai
        });
    }
};