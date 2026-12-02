<?php

use Livewire\Component;
use App\Models\Producto;
use App\Models\Almacen;
use App\Models\Categoria;
use Illuminate\Support\Facades\Gate;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

new class extends Component {
    use WithPagination;

    // Los filtros viven en la URL (#[Url]): sobreviven al F5 y se pueden compartir
    #[Url(as: 'q', except: '')]
    public $search = '';

    #[Url(as: 'categoria', except: '')]
    public $categoria_id = '';

    #[Url(as: 'almacen', except: '')]
    public $almacen_id = '';

    #[Url(as: 'stock', except: '')]
    public $filtro_stock = '';

    // Al cambiar la búsqueda o cualquier filtro, vuelve a la página 1
    public function updating($propiedad)
    {
        if (in_array($propiedad, ['search', 'categoria_id', 'almacen_id', 'filtro_stock'])) {
            $this->resetPage();
        }
    }

    // El formulario avisa que guardó: la tabla se vuelve a dibujar
    #[On('producto-guardado')]
    public function refrescar()
    {
    }

    // Solo el admin puede eliminar: Gate::authorize es la barrera real (403)
    public function eliminar($id)
    {
        Gate::authorize('es-admin');

        $producto = Producto::findOrFail($id);
        $producto->cantidad()->delete();   // stock__almacen no tiene cascade
        $producto->delete();
    }

    public function with(): array
    {
        // select('productos.*') evita que el join sobrescriba el id del producto
        $consulta = Producto::select('productos.*')->with(['categoria', 'cantidad.almacen']);

        // Búsqueda por nombre o código
        if ($this->search) {
            $consulta->where(function ($q) {
                $q->where('productos.nombre', 'like', '%' . $this->search . '%')
                  ->orWhere('productos.codigo', 'like', '%' . $this->search . '%');
            });
        }

        // Filtro por categoría
        if ($this->categoria_id) {
            $consulta->where('productos.categoria_id', $this->categoria_id);
        }

        // Filtro por almacén
        if ($this->almacen_id) {
            $consulta->join('stock__almacen', 'productos.id', '=', 'stock__almacen.producto_id');
            $consulta->where('stock__almacen.almacen_id', $this->almacen_id);
        }

        // Filtro por estado de stock (en el almacén elegido, o en cualquiera)
        if ($this->filtro_stock === 'agotado') {
            if ($this->almacen_id) {
                $consulta->where('stock__almacen.stock', '<=', 0);
            } else {
                $consulta->whereHas('cantidad', function ($q) {
                    $q->where('stock', '<=', 0);
                });
            }
        } elseif ($this->filtro_stock === 'disponible') {
            if ($this->almacen_id) {
                $consulta->where('stock__almacen.stock', '>', 0);
            } else {
                $consulta->whereHas('cantidad', function ($q) {
                    $q->where('stock', '>', 0);
                });
            }
        }

        return [
            'productos' => $consulta->orderBy('productos.nombre')->paginate(10),
            'almacenes' => Almacen::orderBy('nombre')->get(),
            'categorias' => Categoria::orderBy('nombre')->get(),
        ];
    }
};

?>

<div class="space-y-4">
    <div class="flex flex-wrap gap-3">
        <input type="text"
            wire:model.live.debounce.400ms="search"
            placeholder="Buscar por nombre o código"
            class="border rounded px-3 py-2 bg-white">

        <select wire:model.live="categoria_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todas las categorías</option>
            @foreach($categorias as $categoria)
                <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
            @endforeach
        </select>

        <select wire:model.live="almacen_id" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los almacenes</option>
            @foreach($almacenes as $almacen)
                <option value="{{ $almacen->id }}">{{ $almacen->nombre }}</option>
            @endforeach
        </select>

        <select wire:model.live="filtro_stock" class="border rounded px-3 py-2 bg-white">
            <option value="">Estado de stock (Todos)</option>
            <option value="disponible">Con Stock</option>
            <option value="agotado">Agotados</option>
        </select>
    </div>

    <table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Código</th>
                <th class="p-2">Nombre</th>
                <th class="p-2">Categoría</th>
                <th class="p-2">Stock</th>
                <th class="p-2">Almacén</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productos as $producto)
                @php
                    // Si hay almacén elegido muestra el stock de ESE almacén; si no, el del primero
                    $fila = $almacen_id
                        ? $producto->cantidad->firstWhere('almacen_id', $almacen_id)
                        : $producto->cantidad->first();
                @endphp
                <tr wire:key="producto-{{ $producto->id }}" class="border-b">
                    <td class="p-2 whitespace-nowrap">{{ $producto->codigo }}</td>
                    <td class="p-2">{{ $producto->nombre }}</td>
                    <td class="p-2">{{ $producto->categoria?->nombre }}</td>
                    <td class="p-2 {{ $fila && $fila->stock <= 0 ? 'text-red-600 font-bold' : '' }}">{{ $fila?->stock }}</td>
                    <td class="p-2">{{ $fila?->almacen?->nombre }}</td>
                    <td class="p-2 whitespace-nowrap">
                        {{-- @can solo oculta los botones; la barrera real es Gate::authorize --}}
                        @can('es-admin')
                            <button type="button"
                                    wire:click="$dispatch('editar-producto', { id: {{ $producto->id }} })"
                                    class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">
                                Editar
                            </button>
                            <button type="button"
                                    wire:confirm="¿Eliminar?"
                                    wire:click="eliminar({{ $producto->id }})"
                                    class="rounded bg-red-600 px-3 py-1 text-sm text-white hover:bg-red-700">
                                Eliminar
                            </button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-2 text-center">Sin datos</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $productos->links() }}
</div>
