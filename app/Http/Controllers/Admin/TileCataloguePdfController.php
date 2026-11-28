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
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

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

        // Prepare lightweight resized copies of large tile photos so DomPDF stays under memory limits
        $tempFiles = [];
        foreach ($products as $product) {
            $product->pdf_image_path = null;
            if (!empty($product->image)) {
                $fullPath = storage_path('app/public/' . $product->image);
                if (file_exists($fullPath)) {
                    $optimized = $this->createPdfOptimizedImage($fullPath, 600);
                    $product->pdf_image_path = $optimized;
                    if ($optimized !== $fullPath) {
                        $tempFiles[] = $optimized;
                    }
                }
            }
        }

        // Favicon-sized logo path (place at public/images/pillai-ceramics-favicon.png)
        $logoPath = public_path('images/pillai-ceramics-favicon.png');
        $logoFile = file_exists($logoPath) ? $logoPath : null;

        try {
            $pdf = Pdf::setOptions([
                'dpi'                  => 96,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => false,
                'chroot'               => [public_path(), storage_path(), sys_get_temp_dir()],
            ])->loadView('admin.tile-catalogue-pdf.pdf', [
                'products'     => $products,
                'selectedSize' => $selectedSize,
                'logoFile'     => $logoFile,
                'logoBase64'   => null,
            ])->setPaper('a4', 'portrait');

            $output = $pdf->output();
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_string($tmp) && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }

        $fileName = 'pillai-ceramics-' . str_replace(['*', ' ', '/'], 'x', $selectedSize->name) . '-tiles.pdf';
        $disposition = ($request->output_mode === 'download') ? 'attachment' : 'inline';

        return response($output, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Downscale large images to max $maxDim px in temp directory to prevent DomPDF memory exhaustion.
     */
    private function createPdfOptimizedImage(string $sourcePath, int $maxDim = 600): string
    {
        if (!function_exists('getimagesize') || !function_exists('imagecreatetruecolor')) {
            return $sourcePath;
        }

        $info = @getimagesize($sourcePath);
        if (!$info) {
            return $sourcePath;
        }

        [$width, $height, $type] = $info;

        if ($width <= $maxDim && $height <= $maxDim && filesize($sourcePath) <= 350000) {
            return $sourcePath;
        }

        $srcImg = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG  => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null,
            default        => null,
        };

        if (!$srcImg) {
            return $sourcePath;
        }

        $scale = min($maxDim / max($width, 1), $maxDim / max($height, 1), 1);
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));

        $dstImg = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dstImg, 255, 255, 255);
        imagefill($dstImg, 0, 0, $white);

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $width, $height);

        $tmpFile = tempnam(sys_get_temp_dir(), 'tile_pdf_') . '.jpg';
        imagejpeg($dstImg, $tmpFile, 82);

        imagedestroy($srcImg);
        imagedestroy($dstImg);

        return file_exists($tmpFile) ? $tmpFile : $sourcePath;
    }
}<?php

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
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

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

        // Prepare lightweight resized copies of large tile photos so DomPDF stays under memory limits
        $tempFiles = [];
        foreach ($products as $product) {
            $product->pdf_image_path = null;
            if (!empty($product->image)) {
                $fullPath = storage_path('app/public/' . $product->image);
                if (file_exists($fullPath)) {
                    $optimized = $this->createPdfOptimizedImage($fullPath, 600);
                    $product->pdf_image_path = $optimized;
                    if ($optimized !== $fullPath) {
                        $tempFiles[] = $optimized;
                    }
                }
            }
        }

        // Favicon-sized logo path (place at public/images/pillai-ceramics-favicon.png)
        $logoPath = public_path('images/pillai-ceramics-favicon.png');
        $logoFile = file_exists($logoPath) ? $logoPath : null;

        try {
            $pdf = Pdf::setOptions([
                'dpi'                  => 96,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => false,
                'chroot'               => [public_path(), storage_path(), sys_get_temp_dir()],
            ])->loadView('admin.tile-catalogue-pdf.pdf', [
                'products'     => $products,
                'selectedSize' => $selectedSize,
                'logoFile'     => $logoFile,
                'logoBase64'   => null,
            ])->setPaper('a4', 'portrait');

            $output = $pdf->output();
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_string($tmp) && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }

        $fileName = 'pillai-ceramics-' . str_replace(['*', ' ', '/'], 'x', $selectedSize->name) . '-tiles.pdf';
        $disposition = ($request->output_mode === 'download') ? 'attachment' : 'inline';

        return response($output, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Downscale large images to max $maxDim px in temp directory to prevent DomPDF memory exhaustion.
     */
    private function createPdfOptimizedImage(string $sourcePath, int $maxDim = 600): string
    {
        if (!function_exists('getimagesize') || !function_exists('imagecreatetruecolor')) {
            return $sourcePath;
        }

        $info = @getimagesize($sourcePath);
        if (!$info) {
            return $sourcePath;
        }

        [$width, $height, $type] = $info;

        if ($width <= $maxDim && $height <= $maxDim && filesize($sourcePath) <= 350000) {
            return $sourcePath;
        }

        $srcImg = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG  => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null,
            default        => null,
        };

        if (!$srcImg) {
            return $sourcePath;
        }

        $scale = min($maxDim / max($width, 1), $maxDim / max($height, 1), 1);
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));

        $dstImg = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dstImg, 255, 255, 255);
        imagefill($dstImg, 0, 0, $white);

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $width, $height);

        $tmpFile = tempnam(sys_get_temp_dir(), 'tile_pdf_') . '.jpg';
        imagejpeg($dstImg, $tmpFile, 82);

        imagedestroy($srcImg);
        imagedestroy($dstImg);

        return file_exists($tmpFile) ? $tmpFile : $sourcePath;
    }
}