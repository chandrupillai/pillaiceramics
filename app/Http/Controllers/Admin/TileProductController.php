<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TileProduct;
use App\Models\TileCategory;
use App\Models\TileType;
use App\Models\TileSize;
use App\Models\ProductType;
use App\Models\ProductionCompany;
use App\Models\Godown;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TileProductController extends Controller
{
    public function index(Request $request)
    {
        $query = TileProduct::with(['category', 'type', 'size', 'productType', 'productionCompany', 'godown', 'location']);

        // Handle Search Filter (Product Name or SKU)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Handle Category Filter
        if ($request->filled('category_id')) {
            $query->where('tile_category_id', $request->input('category_id'));
        }

        // Handle Type Filter
        if ($request->filled('type_id')) {
            $query->where('tile_type_id', $request->input('type_id'));
        }

        // Handle Size Filter
        if ($request->filled('tile_size_id')) {
            $query->where('tile_size_id', $request->input('tile_size_id'));
        }

        $products = $query->latest()->paginate(15);

        // Fetch dropdown lists for filter form
        $categories = TileCategory::where('is_active', true)->get();
        $types      = TileType::where('is_active', true)->get();
        $sizes      = TileSize::where('is_active', true)->get();

        return view('admin.tile_products.index', compact('products', 'categories', 'types', 'sizes'));
    }

    public function create()
    {
        $categories          = TileCategory::where('is_active', true)->get();
        $types               = TileType::where('is_active', true)->get();
        $sizes               = TileSize::where('is_active', true)->get();
        $productTypes        = ProductType::where('is_active', true)->get();
        $productionCompanies = ProductionCompany::all();
        $godowns             = Godown::all();
        $locations           = Location::all();

        return view('admin.tile_products.create', compact(
            'categories',
            'types',
            'sizes',
            'productTypes',
            'productionCompanies',
            'godowns',
            'locations'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name'          => 'required|string|max:255',
            'sku'                   => 'required|string|unique:tile_products,sku',
            'description'           => 'nullable|string',
            'tile_category_id'      => 'nullable|exists:tile_categories,id',
            'tile_type_id'          => 'nullable|exists:tile_types,id',
            'tile_size_id'          => 'nullable|exists:tile_sizes,id',
            'product_type_id'       => 'required|exists:product_types,id',
            'price'                 => 'required|numeric|min:0',
            'stock_quantity'        => 'required|integer|min:0',
            'box_coverage_sqft'     => 'nullable|numeric|min:0',
            'pieces_per_box'        => 'nullable|integer|min:1',
            'production_company_id' => 'nullable|exists:production_companies,id',
            'godown_id'             => 'nullable|exists:godowns,id',
            'location_id'           => 'nullable|exists:locations,id',
            'image'                 => 'nullable|image|max:2048',
            'is_active'             => 'nullable|boolean',
            'weightage'             => 'nullable|string',
            'finish_type'           => 'nullable|string',
        ]);

        $productType = ProductType::find($request->product_type_id);
        $typeName = strtolower($productType->name ?? '');

        if (str_contains($typeName, 'paste') || str_contains($typeName, 'grout') || str_contains($typeName, 'adhesive')) {
            // Tile Paste / Grout: Company -> Weight -> Types
            $extra = $request->validate([
                'weightage'    => 'required|string',
                'tile_type_id' => 'nullable|exists:tile_types,id',
            ]);
            $validated = array_merge($validated, $extra);
        } elseif (str_contains($typeName, 'sink') || str_contains($typeName, 'sanitary')) {
            // Sink / Sanitaryware: Company -> Size -> Category
            $extra = $request->validate([
                'tile_size_id'     => 'nullable|exists:tile_sizes,id',
                'tile_category_id' => 'nullable|exists:tile_categories,id',
            ]);
            $validated = array_merge($validated, $extra);
        } else {
            // Keep category, type, and size optional so products can be added without forcing all three
            $extra = $request->validate([
                'tile_category_id' => 'nullable|exists:tile_categories,id',
                'tile_type_id'     => 'nullable|exists:tile_types,id',
                'tile_size_id'     => 'nullable|exists:tile_sizes,id',
            ]);
            $validated = array_merge($validated, $extra);
        }

        $validated['is_active'] = $request->has('is_active') ? 1 : 0;
        $validated['status'] = $validated['is_active'] ? 'active' : 'inactive';
        $validated['slug'] = Str::slug($validated['product_name']) . '-' . uniqid();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('tile_products', 'public');
        }

        TileProduct::create($validated);

        return redirect()->route('admin.tile-products.index')->with('success', 'Tile product created successfully.');
    }

    public function show($id)
    {
        $product = TileProduct::with(['category', 'type', 'size', 'productType', 'productionCompany', 'godown', 'location'])->findOrFail($id);

        return view('admin.tile_products.show', compact('product'));
    }

    public function edit($id)
    {
        $product             = TileProduct::findOrFail($id);
        $categories          = TileCategory::where('is_active', true)->get();
        $types               = TileType::where('is_active', true)->get();
        $sizes               = TileSize::where('is_active', true)->get();
        $productTypes        = ProductType::where('is_active', true)->get();
        $productionCompanies = ProductionCompany::all();
        $godowns             = Godown::all();
        $locations           = Location::all();

        return view('admin.tile_products.edit', compact(
            'product',
            'categories',
            'types',
            'sizes',
            'productTypes',
            'productionCompanies',
            'godowns',
            'locations'
        ));
    }

    public function update(Request $request, $id)
    {
        $product = TileProduct::findOrFail($id);

        $validated = $request->validate([
            'product_name'          => 'required|string|max:255',
            'sku'                   => 'required|string|unique:tile_products,sku,' . $id,
            'description'           => 'nullable|string',
            'tile_category_id'      => 'nullable|exists:tile_categories,id',
            'tile_type_id'          => 'nullable|exists:tile_types,id',
            'tile_size_id'          => 'nullable|exists:tile_sizes,id',
            'product_type_id'       => 'required|exists:product_types,id',
            'price'                 => 'required|numeric|min:0',
            'stock_quantity'        => 'required|integer|min:0',
            'box_coverage_sqft'     => 'nullable|numeric|min:0',
            'pieces_per_box'        => 'nullable|integer|min:1',
            'production_company_id' => 'nullable|exists:production_companies,id',
            'godown_id'             => 'nullable|exists:godowns,id',
            'location_id'           => 'nullable|exists:locations,id',
            'image'                 => 'nullable|image|max:2048',
            'is_active'             => 'nullable|boolean',
            'weightage'             => 'nullable|string',
            'finish_type'           => 'nullable|string',
        ]);

        // Flexible validation based on selected product type hierarchy on update
        $productType = ProductType::find($request->product_type_id);
        $typeName = strtolower($productType->name ?? '');

        if (str_contains($typeName, 'paste') || str_contains($typeName, 'grout') || str_contains($typeName, 'adhesive')) {
            $request->validate([
                'weightage'    => 'required|string',
                'tile_type_id' => 'required|exists:tile_types,id',
            ]);
        } elseif (str_contains($typeName, 'sink') || str_contains($typeName, 'sanitary')) {
            $request->validate([
                'tile_size_id'     => 'required|exists:tile_sizes,id',
                'tile_category_id' => 'required|exists:tile_categories,id',
            ]);
        } else {
            $request->validate([
                'tile_category_id' => 'required|exists:tile_categories,id',
                'tile_type_id'     => 'required|exists:tile_types,id',
                'tile_size_id'     => 'required|exists:tile_sizes,id',
            ]);
        }

        $validated['is_active'] = $request->has('is_active') ? 1 : 0;

        if ($request->hasFile('image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('tile_products', 'public');
        }

        $product->update($validated);

        return redirect()->route('admin.tile-products.index')->with('success', 'Tile product updated successfully.');
    }

    public function destroy($id)
    {
        $product = TileProduct::findOrFail($id);

        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('admin.tile-products.index')->with('success', 'Tile product deleted successfully.');
    }

    public function updateQuantity(Request $request, $id)
    {
        $validated = $request->validate([
            'stock_quantity' => 'required|integer|min:0',
        ]);

        $product = TileProduct::findOrFail($id);
        $product->stock_quantity = $validated['stock_quantity'];
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Stock quantity updated successfully.'
        ]);
    }

    public function printAll(Request $request)
    {
        $query = TileProduct::with(['godown']);

        // Apply filters if any were active on the index screen
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('tile_category_id', $request->input('category_id'));
        }

        if ($request->filled('type_id')) {
            $query->where('tile_type_id', $request->input('type_id'));
        }

        if ($request->filled('tile_size_id')) {
            $query->where('tile_size_id', $request->input('tile_size_id'));
        }

        $products = $query->latest()->get(); // Fetch ALL matching records without pagination

        return view('admin.tile_products.print-all', compact('products'));
    }

    public function toggleDisplayFront(Request $request, TileProduct $product)
    {
        $displayFront = $request->boolean('display_front') ? 1 : 0;

        if ($displayFront) {
            $activeFrontCount = TileProduct::where('display_front', 1)->count();
            if ($activeFrontCount >= 5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maximum of 5 products can be displayed on the front home page.'
                ], 422);
            }
        }

        $product->update(['display_front' => $displayFront]);

        return response()->json([
            'success' => true,
            'message' => 'Display status updated successfully.'
        ]);
    }

    /**
     * Show the Bulk CSV Import page.
     */
    public function showImportForm()
    {
        return view('admin.tile_products.import');
    }

    /**
     * Download a clean sample CSV matching your exact database columns.
     */
    public function downloadSampleCsv()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tile_products_sample.csv"',
        ];

        $columns = [
            'product_type_id',
            'product_name',
            'sku',
            'slug',
            'tile_category_id',
            'tile_type_id',
            'tile_size_id',
            'status',
            'flag',
            'location_id',
            'production_company_id',
            'godown_id',
            'price',
            'stock_quantity',
            'box_coverage_sqft',
            'pieces_per_box',
            'description',
            'is_active',
            'display_front',
        ];

        $sampleRows = [
            [1, '1480 - L', '1480 - L', '1480-l', 5, 2, 6, 'active', '', 1, 12, 1, 450.00, 12, 10, 5, 'Light wall tile', 1, 1],
            [1, '1480 - HL (1A)', '1480 - HL (1A)', '1480-hl-1a', 5, 2, 6, 'active', '', 1, 12, 1, 480.00, 134, 10, 5, 'Highlighter tile 1A', 1, 0],
            [1, '1266 - D', '1266 - D', '1266-d', 5, 2, 6, 'active', '', 1, 12, 1, 460.00, 45, 10, 5, 'Dark base tile', 1, 0],
        ];

        $callback = function () use ($columns, $sampleRows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($sampleRows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Process Bulk CSV Import with row-level validation and transaction safety.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
            'import_mode' => 'required|in:upsert,insert_only',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        if (!$handle) {
            return back()->with('error', 'Unable to open the uploaded CSV file.');
        }

        // Read header row and remove UTF-8 BOM if present
        $rawHeaders = fgetcsv($handle);
        if (!$rawHeaders) {
            fclose($handle);
            return back()->with('error', 'The uploaded CSV file is empty.');
        }

        $headers = array_map(function ($header) {
            $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
            return strtolower(trim($header));
        }, $rawHeaders);

        $requiredColumns = ['product_name', 'sku'];
        $missingColumns = array_diff($requiredColumns, $headers);

        if (!empty($missingColumns)) {
            fclose($handle);
            return back()->with('error', 'Missing required CSV column(s): ' . implode(', ', $missingColumns));
        }

        $insertedCount = 0;
        $updatedCount = 0;
        $skippedEmptyCount = 0;
        $rowErrors = [];
        $rowNumber = 1; // Header is row 1

        // Track current display_front count to enforce max 5 limit
        $currentDisplayFrontCount = TileProduct::where('display_front', 1)->count();

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // Skip completely blank lines
                if (count(array_filter($row, fn($val) => trim((string) $val) !== '')) === 0) {
                    $skippedEmptyCount++;
                    continue;
                }

                // Pad or trim row to match header count
                $row = array_pad(array_slice($row, 0, count($headers)), count($headers), null);
                $data = array_combine($headers, array_map(fn($v) => $v === '' ? null : trim((string) $v), $row));

                // Skip phpMyAdmin template rows that only have an ID and blank product_name/sku
                if (empty($data['product_name']) && empty($data['sku'])) {
                    $skippedEmptyCount++;
                    continue;
                }

                // Validate row fields against your database schema
                $validator = Validator::make($data, [
                    'product_name'          => 'required|string|max:255',
                    'sku'                   => 'nullable|string|max:100',
                    'product_type_id'       => 'nullable|integer',
                    'tile_category_id'      => 'nullable|integer|exists:tile_categories,id',
                    'tile_type_id'          => 'nullable|integer|exists:tile_types,id',
                    'tile_size_id'          => 'nullable|integer|exists:tile_sizes,id',
                    'location_id'           => 'nullable|integer|exists:locations,id',
                    'production_company_id' => 'nullable|integer|exists:production_companies,id',
                    'godown_id'             => 'nullable|integer|exists:godowns,id',
                    'price'                 => 'nullable|numeric|min:0',
                    'stock_quantity'        => 'nullable|integer|min:0',
                    'box_coverage_sqft'     => 'nullable|numeric|min:0',
                    'pieces_per_box'        => 'nullable|integer|min:0',
                    'status'                => 'nullable|in:active,inactive',
                    'is_active'             => 'nullable|in:0,1',
                    'display_front'         => 'nullable|in:0,1',
                ]);

                if ($validator->fails()) {
                    $rowErrors[] = "Row {$rowNumber} (SKU: " . ($data['sku'] ?? 'N/A') . "): " . implode(' ', $validator->errors()->all());
                    continue;
                }

                $existingProduct = TileProduct::where('sku', $data['sku'])->first();

                if ($existingProduct && $request->import_mode === 'insert_only') {
                    $rowErrors[] = "Row {$rowNumber}: SKU '{$data['sku']}' already exists (skipped in Insert-Only mode).";
                    continue;
                }

                $isActive = isset($data['is_active']) ? (int) $data['is_active'] : 1;
                $status = $data['status'] ?? ($isActive === 1 ? 'active' : 'inactive');

                // Enforce max 5 display_front items safely
                $requestedDisplayFront = isset($data['display_front']) ? (int) $data['display_front'] : 0;
                if ($requestedDisplayFront === 1) {
                    $wasAlreadyFeatured = $existingProduct && (int) $existingProduct->display_front === 1;
                    if (!$wasAlreadyFeatured) {
                        if ($currentDisplayFrontCount < 5) {
                            $currentDisplayFrontCount++;
                        } else {
                            $requestedDisplayFront = 0; // Cap at 5 without failing the row
                        }
                    }
                }

                // Generate unique slug if not provided
                $baseSlug = !empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['product_name']);
                $slug = $baseSlug ?: Str::random(8);
                $slugQuery = TileProduct::where('slug', $slug);
                if ($existingProduct) {
                    $slugQuery->where('id', '!=', $existingProduct->id);
                }
                if ($slugQuery->exists()) {
                    $slug .= '-' . Str::lower(Str::random(4));
                }

                $payload = [
                    'product_type_id'       => $data['product_type_id'] ?? 1,
                    'product_name'          => $data['product_name'],
                    'sku'                   => $data['sku'],
                    'slug'                  => $slug,
                    'tile_category_id'      => $data['tile_category_id'] ?? null,
                    'tile_type_id'          => $data['tile_type_id'] ?? null,
                    'tile_size_id'          => $data['tile_size_id'] ?? null,
                    'status'                => $status,
                    'flag'                  => $data['flag'] ?? null,
                    'location_id'           => $data['location_id'] ?? null,
                    'production_company_id' => $data['production_company_id'] ?? null,
                    'godown_id'             => $data['godown_id'] ?? null,
                    'price'                 => $data['price'] ?? 0,
                    'stock_quantity'        => $data['stock_quantity'] ?? 0,
                    'box_coverage_sqft'     => $data['box_coverage_sqft'] ?? 0,
                    'pieces_per_box'        => $data['pieces_per_box'] ?? 0,
                    'image'                 => $data['image'] ?? ($existingProduct->image ?? null),
                    'description'           => $data['description'] ?? null,
                    'is_active'             => $isActive,
                    'display_front'         => $requestedDisplayFront,
                ];

                if ($existingProduct) {
                    $existingProduct->update($payload);
                    $updatedCount++;
                } else {
                    TileProduct::create($payload);
                    $insertedCount++;
                }
            }

            fclose($handle);

            // If any row had validation errors, roll back everything so partial/broken imports don't happen
            if (!empty($rowErrors)) {
                DB::rollBack();
                return back()
                    ->with('error', 'Import aborted due to validation errors. No products were changed.')
                    ->with('import_errors', $rowErrors);
            }

            DB::commit();

            $summary = "Bulk import completed: {$insertedCount} added, {$updatedCount} updated";
            if ($skippedEmptyCount > 0) {
                $summary .= " ({$skippedEmptyCount} blank rows ignored)";
            }

            return redirect()
                ->route('admin.tile-products.index')
                ->with('success', $summary . '.');

        } catch (\Throwable $e) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            DB::rollBack();
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
    public function visualizer(Request $request)
{
    $categories = TileCategory::where('is_active', true)->orderBy('name')->get();
    $sizes      = TileSize::where('is_active', true)->orderBy('name')->get();

    $query = TileProduct::with(['category', 'type', 'size', 'productType', 'productionCompany', 'godown', 'location'])
        ->where('is_active', true);

    // Dynamic category filter (supports category_id or category name/slug)
    if ($request->filled('category_id')) {
        $query->where('tile_category_id', $request->input('category_id'));
    } elseif ($request->filled('category')) {
        $categoryTerm = strtolower(trim((string) $request->input('category')));
        $query->whereHas('category', function ($q) use ($categoryTerm) {
            $q->whereRaw('LOWER(name) LIKE ?', ["%{$categoryTerm}%"]);
        });
    }

    // Dynamic size filter (supports tile_size_id or size label like 2*2 / 4*2 / 600*600)
    if ($request->filled('tile_size_id')) {
        $query->where('tile_size_id', $request->input('tile_size_id'));
    } elseif ($request->filled('size')) {
        $sizeTerm = strtolower(trim((string) $request->input('size')));
        $query->whereHas('size', function ($q) use ($sizeTerm) {
            $q->whereRaw('LOWER(name) LIKE ?', ["%{$sizeTerm}%"]);
        });
    }

    $products = $query->orderBy('product_name')->get();

    $preselectedProductId = $request->input('product_id');

    return view('admin.tile_products.3d-visualizer', compact(
        'products',
        'categories',
        'sizes',
        'preselectedProductId'
    ));
}


    public function visualizerDemo(Request $request)
{
    $categories = TileCategory::where('is_active', true)->orderBy('name')->get();
    $sizes      = TileSize::where('is_active', true)->orderBy('name')->get();

    $query = TileProduct::with(['category', 'type', 'size', 'productType', 'productionCompany', 'godown', 'location'])
        ->where('is_active', true);

    // Dynamic category filter (supports category_id or category name/slug)
    if ($request->filled('category_id')) {
        $query->where('tile_category_id', $request->input('category_id'));
    } elseif ($request->filled('category')) {
        $categoryTerm = strtolower(trim((string) $request->input('category')));
        $query->whereHas('category', function ($q) use ($categoryTerm) {
            $q->whereRaw('LOWER(name) LIKE ?', ["%{$categoryTerm}%"]);
        });
    }

    // Dynamic size filter (supports tile_size_id or size label like 2*2 / 4*2 / 600*600)
    if ($request->filled('tile_size_id')) {
        $query->where('tile_size_id', $request->input('tile_size_id'));
    } elseif ($request->filled('size')) {
        $sizeTerm = strtolower(trim((string) $request->input('size')));
        $query->whereHas('size', function ($q) use ($sizeTerm) {
            $q->whereRaw('LOWER(name) LIKE ?', ["%{$sizeTerm}%"]);
        });
    }

    $products = $query->orderBy('product_name')->get();

    $preselectedProductId = $request->input('product_id');

    return view('admin.tile_products.3d-visualizer-demo', compact(
        'products',
        'categories',
        'sizes',
        'preselectedProductId'
    ));
}

public function visualizerData(Request $request)
{
    $query = TileProduct::with(['category', 'type', 'size'])
        ->where('is_active', true);

    if ($request->filled('category_id')) {
        $query->where('tile_category_id', $request->input('category_id'));
    }

    if ($request->filled('size_id')) {
        $query->where('tile_size_id', $request->input('size_id'));
    }

    $items = $query->orderBy('product_name')->get()->map(function ($p) {
        $imgUrl = null;
        if (!empty($p->image)) {
            $clean = ltrim($p->image, '/');
            $imgUrl = \Illuminate\Support\Str::startsWith($clean, 'storage/')
                ? asset($clean)
                : asset('storage/' . $clean);
        }

        return [
            'id'     => $p->id,
            'name'   => $p->product_name ?? $p->sku ?? ('Tile #' . $p->id),
            'size'   => $p->size->name ?? '600*600',
            'finish' => $p->finish_type ?? ($p->type->name ?? ''),
            'box'    => $p->pieces_per_box ?: 4,
            'img'    => $imgUrl,
        ];
    })->values();

    return response()->json(['data' => $items]);
}
public function visualizerTiles(Request $request)
{
    $query = TileProduct::with(['category', 'type', 'size'])
        ->where('is_active', true);

    if ($request->filled('category_id')) {
        $query->where('tile_category_id', $request->integer('category_id'));
    }

    if ($request->filled('size_id')) {
        $query->where('tile_size_id', $request->integer('size_id'));
    }

    $tiles = $query->orderBy('product_name')->get()->map(function ($p) {
        $imgUrl = null;
        if (!empty($p->image)) {
            $clean = ltrim($p->image, '/');
            $imgUrl = \Illuminate\Support\Str::startsWith($clean, ['http://', 'https://'])
                ? $clean
                : (\Illuminate\Support\Str::startsWith($clean, 'storage/')
                    ? asset($clean)
                    : asset('storage/' . $clean));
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

    return response()->json(['data' => $tiles]);
}
}