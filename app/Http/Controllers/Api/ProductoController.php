<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductoRequest;
use App\Http\Requests\UpdateProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;

class ProductoController extends Controller
{
    /**
     * GET /api/productos  → lista paginada en JSON (10 por página)
     */
    public function index()
    {
        $productos = Producto::withSum('cantidad as stock_total', 'stock')
            ->orderBy('nombre')
            ->paginate(10);

        return ProductoResource::collection($productos);
    }

    /**
     * POST /api/productos  → 201
     */
    public function store(StoreProductoRequest $request)
    {
        $producto = Producto::create($request->validated());

        return (new ProductoResource($producto))->response()->setStatusCode(201);
    }

    /**
     * GET /api/productos/{producto}
     */
    public function show(Producto $producto)
    {
        return new ProductoResource($producto);
    }

    /**
     * PUT/PATCH /api/productos/{producto}  → 200
     */
    public function update(UpdateProductoRequest $request, Producto $producto)
    {
        $producto->update($request->validated());

        return new ProductoResource($producto->fresh());
    }

    /**
     * DELETE /api/productos/{producto}  → 204 sin contenido
     */
    public function destroy(Producto $producto)
    {
        // Primero el stock (stock__almacen no tiene cascade);
        // los movimientos se borran solos (FK con cascade).
        $producto->cantidad()->delete();
        $producto->delete();

        return response()->noContent();
    }
}
