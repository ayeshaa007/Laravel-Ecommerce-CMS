<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->supportsForeignKeyAlteration()) {
            return;
        }

        // Historical records keep their parent rows alive. Products,
        // categories, and users must be archived instead of hard-deleted.
        $this->replaceDeleteRule('orders', 'user_id', 'users', 'restrict');
        $this->replaceDeleteRule('order_items', 'product_id', 'products', 'restrict');
        $this->replaceDeleteRule('products', 'category_id', 'categories', 'restrict');
    }

    public function down(): void
    {
        if (! $this->supportsForeignKeyAlteration()) {
            return;
        }

        $this->replaceDeleteRule('orders', 'user_id', 'users', 'cascade');
        $this->replaceDeleteRule('order_items', 'product_id', 'products', 'cascade');
        $this->replaceDeleteRule('products', 'category_id', 'categories', 'cascade');
    }

    private function supportsForeignKeyAlteration(): bool
    {
        // SQLite cannot drop foreign keys in place. The test schema keeps the
        // original cascade rules; MySQL enforces the historical protections.
        return DB::getDriverName() !== 'sqlite';
    }

    private function replaceDeleteRule(string $table, string $column, string $references, string $rule): void
    {
        $current = $this->deleteRule($table, $column);

        $alreadyApplied = match ($rule) {
            'restrict' => in_array($current, ['RESTRICT', 'NO ACTION'], true),
            'cascade' => $current === 'CASCADE',
            default => false,
        };

        if ($alreadyApplied) {
            return;
        }

        if ($current !== null) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->dropForeign([$column]);
            });
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $references, $rule) {
            $foreign = $blueprint->foreign($column)->references('id')->on($references);

            $rule === 'restrict' ? $foreign->restrictOnDelete() : $foreign->cascadeOnDelete();
        });
    }

    private function deleteRule(string $table, string $column): ?string
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if ($foreignKey['columns'] === [$column]) {
                return strtoupper((string) ($foreignKey['on_delete'] ?? ''));
            }
        }

        return null;
    }
};
