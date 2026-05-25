<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $products = $this->productService->getProducts(
            $request->validated(),
            $request->get('per_page', 20)
        );

        return response()->json($products);
    }
}