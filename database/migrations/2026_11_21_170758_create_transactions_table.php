<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('category_id');

            $table->decimal('amount', 15, 2);

            $table->text('description')->nullable();

            $table->date('transaction_date');

            $table->foreign(
                ['category_id', 'user_id'],
                'transactions_category_owner_foreign'
            )
                ->references(['id', 'user_id'])
                ->on('categories')
                ->restrictOnDelete();

            $table->index(['user_id', 'transaction_date', 'id']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
