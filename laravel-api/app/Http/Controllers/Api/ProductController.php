<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    #[OA\Get(path: '/api/products', summary: 'Lister les produits avec pagination', security: [['bearerAuth' => []]],
        tags: ['Products'], parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'name', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'price_min', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'price_max', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'direction', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'])),
        ], responses: [
            new OA\Response(response: 200, description: 'Page de produits', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product'))])),
            new OA\Response(response: 401, description: 'Cle API invalide'),
            new OA\Response(response: 422, description: 'Filtres invalides'),
        ])]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price_min' => 'sometimes|numeric|min:0',
            'price_max' => 'sometimes|numeric|min:0',
            'sort' => 'sometimes|string|max:255',
            'direction' => 'sometimes|in:asc,desc',
            'page' => 'sometimes|integer|min:1',
        ]);
        if (isset($validated['price_min'], $validated['price_max']) && $validated['price_max'] < $validated['price_min']) {
            throw ValidationException::withMessages([
                'price_max' => 'The maximum price must be greater than or equal to the minimum price.',
            ]);
        }

        $query = Product::query();
        if (isset($validated['name']) && $validated['name'] !== '') {
            $query->where('name', 'like', '%'.$validated['name'].'%');
        }
        if (isset($validated['price_min'])) {
            $query->where('price', '>=', $validated['price_min']);
        }
        if (isset($validated['price_max'])) {
            $query->where('price', '<=', $validated['price_max']);
        }

        $allowed = ['id', 'name', 'price', 'quantity', 'created_at'];
        $applied = [];
        foreach (explode(',', $validated['sort'] ?? 'id') as $field) {
            $field = trim($field);
            if (in_array($field, $allowed, true) && ! in_array($field, $applied, true)) {
                $query->orderBy($field, $validated['direction'] ?? 'asc');
                $applied[] = $field;
            }
        }
        if (! in_array('id', $applied, true)) {
            $query->orderBy('id');
        }

        return ProductResource::collection($query->paginate(10)->withQueryString())->response();
    }

    #[OA\Post(path: '/api/products', summary: 'Creer un produit', security: [['bearerAuth' => []]], tags: ['Products'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductInput')),
        responses: [
            new OA\Response(response: 201, description: 'Produit cree', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 401, description: 'Cle API invalide'),
            new OA\Response(response: 422, description: 'Donnees invalides'),
        ])]
    public function store(ProductStoreRequest $request): JsonResponse
    {
        return (new ProductResource(Product::create($request->validated())))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/api/products/{product}', summary: 'Consulter un produit', security: [['bearerAuth' => []]], tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Produit trouve', content: new OA\JsonContent(
            properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 404, description: 'Produit introuvable')])]
    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product))->response();
    }

    #[OA\Put(path: '/api/products/{product}', summary: 'Modifier un produit', security: [['bearerAuth' => []]], tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'price', type: 'number'),
            new OA\Property(property: 'quantity', type: 'integer'),
        ])), responses: [new OA\Response(response: 200, description: 'Produit modifie'),
            new OA\Response(response: 404, description: 'Produit introuvable'),
            new OA\Response(response: 422, description: 'Donnees invalides')])]
    #[OA\Patch(path: '/api/products/{product}', summary: 'Modifier partiellement un produit', security: [['bearerAuth' => []]], tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', properties: [
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'price', type: 'number'),
            new OA\Property(property: 'quantity', type: 'integer'),
        ])), responses: [new OA\Response(response: 200, description: 'Produit modifie'),
            new OA\Response(response: 404, description: 'Produit introuvable'),
            new OA\Response(response: 422, description: 'Donnees invalides')])]
    public function update(ProductUpdateRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        return (new ProductResource($product->fresh()))->response();
    }

    #[OA\Delete(path: '/api/products/{product}', summary: 'Supprimer un produit', security: [['bearerAuth' => []]], tags: ['Products'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 204, description: 'Produit supprime'),
            new OA\Response(response: 404, description: 'Produit introuvable')])]
    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }
}
