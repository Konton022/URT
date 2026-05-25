<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function getProducts(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Product::query()
            ->select([
                'products.id',
                'products.name',
                'products.sku',
                'products.price',
                'products.category_id',
                'products.is_active',
                DB::raw('COALESCE(SUM(stocks.quantity), 0) as total_stock'),
                'categories.name as category_name',
                'categories.slug as category_slug',
            ])
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('stocks', 'products.id', '=', 'stocks.product_id')
            ->when($filters['category_id'] ?? null, fn($q, $value) => $q->where('products.category_id', $value))
            ->when($filters['min_price'] ?? null, fn($q, $value) => $q->where('products.price', '>=', $value))
            ->when($filters['max_price'] ?? null, fn($q, $value) => $q->where('products.price', '<=', $value))
            ->when(isset($filters['in_stock']), function ($q) use ($filters) {
                if ($filters['in_stock']) {
                    $q->having('total_stock', '>', 0);
                } else {
                    $q->having('total_stock', '=', 0);
                }
            })
            ->where('products.is_active', true)
            ->groupBy([
                'products.id',
                'products.name',
                'products.sku',
                'products.price',
                'products.category_id',
                'products.is_active',
                'categories.name',
                'categories.slug',
            ]);

        return $query->orderBy('products.id')
            ->paginate($perPage);
    }
}