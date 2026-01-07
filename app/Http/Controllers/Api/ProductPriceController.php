<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductPriceRequest;
use App\Http\Resources\ProductPriceResource;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductPriceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/products/{product}/prices",
     *     tags={"Product Prices"},
     *     summary="Listar precios de un producto",
     *     description="Obtiene todos los precios registrados para un producto en diferentes divisas",
     *     @OA\Parameter(
     *         name="product",
     *         in="path",
     *         description="ID del producto",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de precios obtenida exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Precios del producto obtenidos exitosamente"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ProductPrice")
     *             ),
     *             @OA\Property(
     *                 property="product",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Laptop Dell XPS 15")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Producto no encontrado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error del servidor",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     * 
     * Display a listing of prices for a specific product.
     */
    public function index(string $productId): JsonResponse
    {
        try {
            $product = Product::findOrFail($productId);
            $prices = ProductPrice::with('currency')
                ->where('product_id', $productId)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Precios del producto obtenidos exitosamente',
                'data' => ProductPriceResource::collection($prices),
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                ]
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error al obtener precios del producto: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los precios del producto',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/products/{product}/prices",
     *     tags={"Product Prices"},
     *     summary="Crear precio para un producto",
     *     description="Registra un nuevo precio para un producto en una divisa específica. No se permiten precios duplicados para la misma divisa.",
     *     @OA\Parameter(
     *         name="product",
     *         in="path",
     *         description="ID del producto",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"currency_id", "price"},
     *             @OA\Property(property="currency_id", type="integer", example=2, description="ID de la divisa"),
     *             @OA\Property(property="price", type="number", format="float", example=2299.08, description="Precio en la divisa especificada")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Precio creado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Precio del producto creado exitosamente"),
     *             @OA\Property(property="data", ref="#/components/schemas/ProductPrice")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Producto no encontrado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Errores de validación (ej. precio duplicado para la misma divisa)",
     *         @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error del servidor",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     * 
     * Store a newly created price for a product in storage.
     */
    public function store(StoreProductPriceRequest $request, string $productId): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Verificar que el producto existe
            $product = Product::findOrFail($productId);

            // Crear el precio
            $productPrice = ProductPrice::create([
                'product_id' => $productId,
                'currency_id' => $request->currency_id,
                'price' => $request->price,
            ]);

            $productPrice->load('currency');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Precio del producto creado exitosamente',
                'data' => new ProductPriceResource($productPrice)
            ], 201);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear precio del producto: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el precio del producto',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
