<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TileCategory;
use App\Models\TileProduct;
use App\Models\TileSize;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BathroomVisualizerController extends Controller
{
    public function index(Request $request)
    {
        $categories = TileCategory::where('is_active', true)->orderBy('name')->get();
        $sizes      = TileSize::where('is_active', true)->orderBy('name')->get();

        // Default to Bathroom category if present
        $defaultCategory = $categories->first(function ($c) {
            return Str::contains(Str::lower($c->name), 'bath');
        }) ?? $categories->first();

        $dataUrl = route('admin.bathroom-visualizer.tiles');

        return view('admin.bathroom_visualizer.index', compact(
            'categories',
            'sizes',
            'defaultCategory',
            'dataUrl'
        ));
    }

    public function tiles(Request $request)
    {
        $query = TileProduct::with(['category', 'type', 'size'])
            ->where('is_active', true);

        if ($request->filled('category_id')) {
            $query->where('tile_category_id', $request->integer('category_id'));
        }

        if ($request->filled('size_id')) {
            $query->where('tile_size_id', $request->integer('size_id'));
        }

        $items = $query->orderBy('product_name')->get()->map(function ($p) {
            $imgUrl = null;
            if (!empty($p->image)) {
                $clean = ltrim($p->image, '/');
                if (Str::startsWith($clean, ['http://', 'https://'])) {
                    $imgUrl = $clean;
                } elseif (Str::startsWith($clean, 'storage/')) {
                    $imgUrl = asset($clean);
                } else {
                    $imgUrl = asset('storage/' . $clean);
                }
            }

            return [
                'id'     => $p->id,
                'name'   => $p->product_name ?? $p->sku ?? ('Tile #' . $p->id),
                'size'   => $p->size->name ?? '600*600',
                'finish' => $p->finish_type ?? ($p->type->name ?? ''),
                'box'    => (int) ($p->pieces_per_box ?: 4),
                'img'    => $imgUrl,
            ];
        })->values();

        return response()->json(['data' => $items]);
    }
}