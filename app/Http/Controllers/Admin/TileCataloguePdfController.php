<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TileProduct;
use App\Models\TileSize;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TileCataloguePdfController extends Controller
{
    /**
     * Show dedicated Tile Catalogue PDF generator page.
     */
    public function index()
    {
        $sizes = TileSize::orderBy('name')->get();

        return view('admin.tile-catalogue-pdf.index', compact('sizes'));
    }

    /**
     * AJAX endpoint: fetch active tiles for the selected size so user can optionally pick specific tiles.
     */
    public function getProductsBySize(Request $request)
    {
        $request->validate([
            'tile_size_id' => 'required|exists:tile_sizes,id',
        ]);

        $products = TileProduct::with(['category', 'type', 'size'])
            ->where('tile_size_id', $request->tile_size_id)
            ->where('is_active', 1)
            ->orderBy('product_name')
            ->get()
            ->map(function ($p) {
                return [
                    'id'           => $p->id,
                    'product_name' => $p->product_name,
                    'sku'          => $p->sku,
                    'surface'      => $p->finish_type ?? ($p->type->name ?? 'matt'),
                    'box'          => $p->stock_quantity ?? 0,
                    'image_url'    => $p->image ? asset('storage/' . $p->image) : null,
                ];
            });

        return response()->json([
            'status' => true,
            'data'   => $products,
        ]);
    }

    /**
     * Generate the Pillai Ceramics Catalogue PDF for the selected size (and selected products).
     */
    public function generate(Request $request)
    {
        $request->validate([
            'tile_size_id'  => 'required|exists:tile_sizes,id',
            'product_ids'   => 'nullable|array',
            'product_ids.*' => 'integer|exists:tile_products,id',
            'output_mode'   => 'nullable|in:stream,download',
        ]);

        $selectedSize = TileSize::findOrFail($request->tile_size_id);

        $query = TileProduct::with(['category', 'type', 'size'])
            ->where('tile_size_id', $selectedSize->id)
            ->where('is_active', 1);

        if ($request->filled('product_ids')) {
            $query->whereIn('id', $request->product_ids);
        }

        $products = $query->orderBy('product_name')->get();

        // Favicon-sized logo path (place at public/images/pillai-ceramics-favicon.png)
        $logoPath = public_path('images/pillai-ceramics-favicon.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('admin.tile-catalogue-pdf.pdf', [
            'products'     => $products,
            'selectedSize' => $selectedSize,
            'logoBase64'   => $logoBase64,
        ])->setPaper('a4', 'portrait');

        $fileName = 'pillai-ceramics-' . str_replace(['*', ' ', '/'], 'x', $selectedSize->name) . '-tiles.pdf';

        if ($request->output_mode === 'download') {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }
}