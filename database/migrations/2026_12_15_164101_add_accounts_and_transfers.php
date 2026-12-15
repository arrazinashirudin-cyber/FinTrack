<?php

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createAccountsTable();
        $this->createTransfersTable();
        $this->addTransactionColumns();
        $this->backfillDefaultCashAccounts();
        $this->requireTransactionAccount();
        $this->addTransactionAccountForeignKey();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'account_id') && Schema::hasForeignKey('transactions', 'transactions_account_owner_foreign')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dropForeign('transactions_account_owner_foreign');
            });
        }

        if (Schema::hasColumn('transactions', 'account_id') || Schema::hasColumn('transactions', 'title')) {
            Schema::table('transactions', function (Blueprint $table): void {
                if (Schema::hasColumn('transactions', 'account_id')) {
                    $table->dropColumn('account_id');
                }

                if (Schema::hasColumn('transactions', 'title')) {
                    $table->dropColumn('title');
                }
            });
        }

        Schema::dropIfExists('transfers');
        Schema::dropIfExists('accounts');
    }

    private function createAccountsTable(): void
    {
        if (Schema::hasTable('accounts')) {
            return;
        }

        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('type', ['cash', 'bank', 'ewallet', 'other']);
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->date('opening_balance_date');
            $table->timestamp('archived_at')->nullable();
            $table->unique(['id', 'user_id']);
            $table->index(['user_id', 'archived_at']);
            $table->timestamps();
        });
    }

    private function createTransfersTable(): void
    {
        if (Schema::hasTable('transfers')) {
            return;
        }

        Schema::create('transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('from_account_id');
            $table->unsignedBigInteger('to_account_id');
            $table->decimal('amount', 15, 2);
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->date('transfer_date');
            $table->foreign(['from_account_id', 'user_id'], 'transfers_from_account_owner_foreign')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete();
            $table->foreign(['to_account_id', 'user_id'], 'transfers_to_account_owner_foreign')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete();
            $table->index(['user_id', 'transfer_date', 'id']);
            $table->timestamps();
        });
    }

    private function addTransactionColumns(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            if (! Schema::hasColumn('transactions', 'account_id')) {
                $table->unsignedBigInteger('account_id')->nullable()->after('user_id');
            }

            if (! Schema::hasColumn('transactions', 'title')) {
                $table->string('title', 120)->nullable()->after('amount');
            }
        });
    }

    private function backfillDefaultCashAccounts(): void
    {
        User::query()->orderBy('id')->each(function (User $user): void {
            $account = UserObserver::ensureDefaultCashAccount($user);

            DB::table('transactions')
                ->where('user_id', $user->id)
                ->whereNull('account_id')
                ->update(['account_id' => $account->id]);
        });
    }

    private function requireTransactionAccount(): void
    {
        if (! Schema::hasColumn('transactions', 'account_id')) {
            return;
        }

        $column = collect(Schema::getColumns('transactions'))->firstWhere('name', 'account_id');

        if (! is_array($column) || $column['nullable'] !== true) {
            return;
        }

        if (DB::table('transactions')->whereNull('account_id')->exists()) {
            throw new RuntimeException('Transaksi tanpa akun masih ada, jadi account_id belum boleh diwajibkan.');
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->unsignedBigInteger('account_id')->nullable(false)->change();
        });
    }

    private function addTransactionAccountForeignKey(): void
    {
        if (Schema::hasForeignKey('transactions', 'transactions_account_owner_foreign')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreign(['account_id', 'user_id'], 'transactions_account_owner_foreign')
                ->references(['id', 'user_id'])
                ->on('accounts')
                ->restrictOnDelete();
            $table->index(['account_id', 'transaction_date']);
        });
    }
};
