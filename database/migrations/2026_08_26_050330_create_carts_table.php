<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                      ->constrained('users')
                      ->cascadeOnDelete();

                $table->foreignId('product_id')
                      ->constrained('products')
                      ->cascadeOnDelete();

                $table->unsignedInteger('quantity')->default(1);

                $table->unique(['user_id', 'product_id']);
                $table->timestamps();
            });

            return;
        }

        /*
         * The carts table already exists in the local database, created
         * outside this migration. Reconcile the missing pieces instead of
         * dropping the table, so existing cart rows are never destroyed.
         */
        $this->addUniqueCartPairIndex();
        $this->addProductForeignKey();
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }

    private function addUniqueCartPairIndex(): void
    {
        $hasIndex = collect(Schema::getIndexes('carts'))->contains(
            fn (array $index) => ! empty($index['unique'])
                && $index['columns'] === ['user_id', 'product_id']
        );

        if ($hasIndex) {
            return;
        }

        $duplicates = DB::table('carts')
            ->select('user_id', 'product_id')
            ->groupBy('user_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException(
                'carts contains duplicate user/product rows. Resolve them before adding the unique index.'
            );
        }

        Schema::table('carts', function (Blueprint $table) {
            $table->unique(['user_id', 'product_id']);
        });
    }

    private function addProductForeignKey(): void
    {
        $hasForeignKey = collect(Schema::getForeignKeys('carts'))->contains(
            fn (array $foreignKey) => $foreignKey['columns'] === ['product_id']
                && $foreignKey['foreign_table'] === 'products'
        );

        if ($hasForeignKey) {
            return;
        }

        $orphans = DB::table('carts')
            ->leftJoin('products', 'products.id', '=', 'carts.product_id')
            ->whereNull('products.id')
            ->count();

        if ($orphans > 0) {
            throw new RuntimeException(
                'carts references products that no longer exist. Resolve them before adding the foreign key.'
            );
        }

        Schema::table('carts', function (Blueprint $table) {
            $table->foreign('product_id')
                  ->references('id')
                  ->on('products')
                  ->cascadeOnDelete();
        });
    }
};
