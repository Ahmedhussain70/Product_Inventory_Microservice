<?php



namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Requests\StockAdjustmentRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ProductCollection;
use App\Traits\ApiResponse;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Product Inventory Microservice API",
 *     description="A production-ready RESTful API for managing product inventory. Supports full CRUD, stock adjustments, soft deletes, low-stock monitoring, and Redis caching.",
 *     @OA\Contact(
 *         email="api@inventory.local",
 *         name="API Support"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url="/api/v1",
 *     description="Version 1 API Server"
 * )
 *
 * @OA\Tag(name="Products", description="Product CRUD operations")
 * @OA\Tag(name="Stock",    description="Stock adjustment operations")
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 *
 * @OA\Schema(
 *     schema="ProductStatusEnum",
 *     type="string",
 *     enum={"active","inactive","discontinued"},
 *     example="active"
 * )
 *
 * @OA\Schema(
 *     schema="ProductStatus",
 *     type="object",
 *     @OA\Property(property="value", type="string",  example="active"),
 *     @OA\Property(property="label", type="string",  example="Active"),
 *     @OA\Property(property="color", type="string",  example="green")
 * )
 *
 * @OA\Schema(
 *     schema="ProductFlags",
 *     type="object",
 *     @OA\Property(property="is_low_stock",    type="boolean", example=false),
 *     @OA\Property(property="is_out_of_stock", type="boolean", example=false),
 *     @OA\Property(property="is_available",    type="boolean", example=true)
 * )
 *
 * @OA\Schema(
 *     schema="Product",
 *     type="object",
 *     required={"id","sku","name","price","stock_quantity","status"},
 *     @OA\Property(property="id",                   type="string", format="uuid",    example="018f4c3e-9a1d-7b00-8e3d-d4f1b2c3a4e5"),
 *     @OA\Property(property="sku",                  type="string",                   example="PROD-001"),
 *     @OA\Property(property="name",                 type="string",                   example="Wireless Keyboard"),
 *     @OA\Property(property="description",          type="string", nullable=true,    example="Compact wireless keyboard"),
 *     @OA\Property(property="price",                type="number", format="float",   example=49.99),
 *     @OA\Property(property="stock_quantity",       type="integer",                  example=120),
 *     @OA\Property(property="low_stock_threshold",  type="integer",                  example=10),
 *     @OA\Property(property="status",               ref="#/components/schemas/ProductStatus"),
 *     @OA\Property(property="flags",                ref="#/components/schemas/ProductFlags"),
 *     @OA\Property(property="created_at",           type="string", format="date-time"),
 *     @OA\Property(property="updated_at",           type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="PaginationMeta",
 *     type="object",
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="per_page",     type="integer", example=15),
 *     @OA\Property(property="total",        type="integer", example=100),
 *     @OA\Property(property="last_page",    type="integer", example=7),
 *     @OA\Property(
 *         property="links",
 *         type="object",
 *         @OA\Property(property="first", type="string", nullable=true),
 *         @OA\Property(property="last",  type="string", nullable=true),
 *         @OA\Property(property="prev",  type="string", nullable=true),
 *         @OA\Property(property="next",  type="string", nullable=true)
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ApiError",
 *     type="object",
 *     @OA\Property(property="success", type="boolean",        example=false),
 *     @OA\Property(property="message", type="string",         example="Validation failed"),
 *     @OA\Property(property="errors",  type="object",         nullable=true),
 *     @OA\Property(property="data",    type="object",         nullable=true),
 *     @OA\Property(property="meta",    type="object",         nullable=true)
 * )
 */
class ProductController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ProductService $productService)
    {
    }

    // ─────────────────────────────────────────────────────────────────────────
    // LIST
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/products",
     *     tags={"Products"},
     *     summary="List all products",
     *     description="Returns a paginated, filterable, searchable list of products.",
     *     operationId="listProducts",
     *     @OA\Parameter(name="search",   in="query", required=false, description="Search term (name or SKU)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="status",   in="query", required=false, description="Filter by status",          @OA\Schema(ref="#/components/schemas/ProductStatusEnum")),
     *     @OA\Parameter(name="sort_by",  in="query", required=false, description="Field to sort by",          @OA\Schema(type="string", enum={"name","price","stock_quantity","created_at"}, default="created_at")),
     *     @OA\Parameter(name="sort_dir", in="query", required=false, description="Sort direction",            @OA\Schema(type="string", enum={"asc","desc"}, default="desc")),
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Items per page (max 100)",  @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *     @OA\Parameter(name="page",     in="query", required=false, description="Page number",              @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Products retrieved successfully."),
     *             @OA\Property(property="data",    type="array",   @OA\Items(ref="#/components/schemas/Product")),
     *             @OA\Property(property="meta",    ref="#/components/schemas/PaginationMeta")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation Error", @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->listProducts($request->only(['search', 'status', 'sort_by', 'sort_dir', 'per_page', 'page']));

        return $this->successResponse(
            new ProductCollection($products),
            'Products retrieved successfully.',
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/products/{id}",
     *     tags={"Products"},
     *     summary="Get a single product",
     *     description="Retrieve a product by its UUID. Returns 404 if the product does not exist or has been soft-deleted.",
     *     operationId="getProduct",
     *     @OA\Parameter(name="id", in="path", required=true, description="Product UUID", @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Product retrieved successfully."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Product"),
     *             @OA\Property(property="meta",    type="object", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=404, description="Not Found",       @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function show(string $id): JsonResponse
    {
        $product = $this->productService->getProductById($id);

        return $this->successResponse(
            new ProductResource($product),
            'Product retrieved successfully.',
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Post(
     *     path="/products",
     *     tags={"Products"},
     *     summary="Create a new product",
     *     description="Creates a new product. SKU must be globally unique.",
     *     operationId="createProduct",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"sku","name","price","stock_quantity"},
     *             @OA\Property(property="sku",                  type="string",  example="PROD-001",          description="Unique product SKU"),
     *             @OA\Property(property="name",                 type="string",  example="Wireless Keyboard",  description="Product name"),
     *             @OA\Property(property="description",          type="string",  example="A compact keyboard", description="Optional description"),
     *             @OA\Property(property="price",                type="number",  format="float", example=49.99, description="Price (must be > 0)"),
     *             @OA\Property(property="stock_quantity",       type="integer", example=100,                  description="Initial stock (>= 0)"),
     *             @OA\Property(property="low_stock_threshold",  type="integer", example=10,                   description="Low-stock alert threshold (default: 10)"),
     *             @OA\Property(property="status",               ref="#/components/schemas/ProductStatusEnum", description="Default: active")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Created",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Product created successfully."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Product"),
     *             @OA\Property(property="meta",    type="object",  nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation Error", @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->createProduct($request->validated());

        return $this->createdResponse(
            new ProductResource($product),
            'Product created successfully.',
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Put(
     *     path="/products/{id}",
     *     tags={"Products"},
     *     summary="Update an existing product",
     *     description="Performs a full or partial update of a product. All fields are optional — only supplied fields are updated.",
     *     operationId="updateProduct",
     *     @OA\Parameter(name="id", in="path", required=true, description="Product UUID", @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="sku",                  type="string",  example="PROD-001-UPDATED"),
     *             @OA\Property(property="name",                 type="string",  example="Updated Name"),
     *             @OA\Property(property="description",          type="string",  example="Updated description"),
     *             @OA\Property(property="price",                type="number",  format="float", example=59.99),
     *             @OA\Property(property="low_stock_threshold",  type="integer", example=15),
     *             @OA\Property(property="status",               ref="#/components/schemas/ProductStatusEnum")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Product updated successfully."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Product"),
     *             @OA\Property(property="meta",    type="object",  nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=404, description="Not Found",       @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=422, description="Validation Error", @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $product = $this->productService->updateProduct($id, $request->validated());

        return $this->successResponse(
            new ProductResource($product),
            'Product updated successfully.',
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Delete(
     *     path="/products/{id}",
     *     tags={"Products"},
     *     summary="Delete a product (soft-delete)",
     *     description="Soft-deletes the product. The record is preserved in the database with a deleted_at timestamp and is excluded from all API responses.",
     *     operationId="deleteProduct",
     *     @OA\Parameter(name="id", in="path", required=true, description="Product UUID", @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=204, description="No Content — deleted successfully"),
     *     @OA\Response(response=404, description="Not Found", @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function destroy(string $id): JsonResponse
    {
        $this->productService->deleteProduct($id);

        return $this->noContentResponse();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // STOCK ADJUSTMENT
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Post(
     *     path="/products/{id}/stock",
     *     tags={"Stock"},
     *     summary="Adjust product stock",
     *     description="Atomically increment or decrement a product's stock_quantity. Decrement is protected: returns HTTP 400 if the operation would result in negative stock.",
     *     operationId="adjustStock",
     *     @OA\Parameter(name="id", in="path", required=true, description="Product UUID", @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"type","quantity"},
     *             @OA\Property(property="type",     type="string",  enum={"increment","decrement"}, example="decrement", description="Direction of stock change"),
     *             @OA\Property(property="quantity",  type="integer", minimum=1,                     example=5,           description="Number of units to adjust")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Stock adjusted",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Stock adjusted successfully."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Product"),
     *             @OA\Property(property="meta",    type="object",  nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=400, description="Insufficient Stock",  @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=404, description="Not Found",           @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=422, description="Validation Error",    @OA\JsonContent(ref="#/components/schemas/ApiError")),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function adjustStock(StockAdjustmentRequest $request, string $id): JsonResponse
    {
        $data    = $request->validated();
        $product = $this->productService->adjustStock($id, $data['type'], (int) $data['quantity']);

        return $this->successResponse(
            new ProductResource($product),
            'Stock adjusted successfully.',
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // LOW STOCK
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/products/low-stock",
     *     tags={"Stock"},
     *     summary="List low-stock products",
     *     description="Returns a paginated list of active products whose stock_quantity is at or below their low_stock_threshold. Sorted by stock_quantity ascending by default.",
     *     operationId="listLowStockProducts",
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Items per page", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="page",     in="query", required=false, description="Page number",    @OA\Schema(type="integer", default=1)),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string",  example="Low stock products retrieved successfully."),
     *             @OA\Property(property="data",    type="array",   @OA\Items(ref="#/components/schemas/Product")),
     *             @OA\Property(property="meta",    ref="#/components/schemas/PaginationMeta")
     *         )
     *     ),
     *     @OA\Response(response=429, description="Too Many Requests")
     * )
     */
    public function lowStock(): JsonResponse
    {
        $products = $this->productService->getLowStockProducts();

        return $this->successResponse(
            new ProductCollection($products),
            'Low stock products retrieved successfully.',
        );
    }
}
