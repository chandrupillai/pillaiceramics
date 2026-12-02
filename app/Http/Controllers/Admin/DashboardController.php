<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Godown;
use App\Models\Location;
use App\Models\User;
use App\Models\TileProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $tileTable = (new TileProduct())->getTable();

        // Resolve matching tile_size_id values for 4*2 / 4x2 and 2*2 / 2x2
        $fourByTwoSizeIds = $this->resolveTileSizeIds(['4*2', '4x2', '4 * 2', '4 x 2']);
        $twoByTwoSizeIds  = $this->resolveTileSizeIds(['2*2', '2x2', '2 * 2', '2 x 2']);

        $total4x2Stock = !empty($fourByTwoSizeIds)
            ? TileProduct::whereIn('tile_size_id', $fourByTwoSizeIds)->sum('stock_quantity')
            : 0;

        $total2x2Stock = !empty($twoByTwoSizeIds)
            ? TileProduct::whereIn('tile_size_id', $twoByTwoSizeIds)->sum('stock_quantity')
            : 0;

        // Ramco products count
        $totalRamcoProducts = TileProduct::query()
            ->where(function ($q) use ($tileTable) {
                if (Schema::hasColumn($tileTable, 'product_name')) {
                    $q->orWhere('product_name', 'like', '%ramco%');
                }
                if (Schema::hasColumn($tileTable, 'sku')) {
                    $q->orWhere('sku', 'like', '%ramco%');
                }
                if (Schema::hasColumn($tileTable, 'brand_name')) {
                    $q->orWhere('brand_name', 'like', '%ramco%');
                }
                if (Schema::hasColumn($tileTable, 'company_name')) {
                    $q->orWhere('company_name', 'like', '%ramco%');
                }
                if (method_exists(TileProduct::class, 'brand')) {
                    $q->orWhereHas('brand', function ($bq) {
                        $bq->where('name', 'like', '%ramco%');
                    });
                }
                if (method_exists(TileProduct::class, 'company')) {
                    $q->orWhereHas('company', function ($cq) {
                        $cq->where('name', 'like', '%ramco%');
                    });
                }
            })
            ->count();

        // Total production companies
        if (class_exists(\App\Models\ProductionCompany::class)) {
            $totalProductionCompanies = \App\Models\ProductionCompany::count();
        } elseif (class_exists(\App\Models\Company::class)) {
            $totalProductionCompanies = \App\Models\Company::count();
        } elseif (class_exists(\App\Models\Brand::class)) {
            $totalProductionCompanies = \App\Models\Brand::count();
        } elseif (Schema::hasColumn($tileTable, 'company_id')) {
            $totalProductionCompanies = TileProduct::whereNotNull('company_id')->distinct('company_id')->count('company_id');
        } elseif (Schema::hasColumn($tileTable, 'brand_id')) {
            $totalProductionCompanies = TileProduct::whereNotNull('brand_id')->distinct('brand_id')->count('brand_id');
        } elseif (Schema::hasColumn($tileTable, 'company_name')) {
            $totalProductionCompanies = TileProduct::whereNotNull('company_name')->where('company_name', '!=', '')->distinct('company_name')->count('company_name');
        } elseif (Schema::hasColumn($tileTable, 'brand_name')) {
            $totalProductionCompanies = TileProduct::whereNotNull('brand_name')->where('brand_name', '!=', '')->distinct('brand_name')->count('brand_name');
        } else {
            $totalProductionCompanies = 0;
        }

        // Dashboard Statistics
        $stats = [
            'total_locations'            => Location::count(),
            'active_locations'           => Location::where('is_active', true)->count(),

            'total_godowns'              => Godown::count(),
            'active_godowns'             => Godown::where('is_active', true)->count(),
            'inactive_godowns'           => Godown::where('is_active', false)->count(),

            'total_users'                => User::count(),
            'total_production_companies' => $totalProductionCompanies,

            'total_4x2_stock'            => $total4x2Stock,
            'total_2x2_stock'            => $total2x2Stock,
            'total_ramco_products'       => $totalRamcoProducts,
        ];

        // Godowns grouped by Location
        $godownsByLocation = Location::withCount('godowns')
            ->having('godowns_count', '>', 0)
            ->get(['id', 'name']);

        $locationNames = $godownsByLocation
            ->pluck('name')
            ->values();

        $godownCounts = $godownsByLocation
            ->pluck('godowns_count')
            ->values();

        // Recently added Godowns
        $recentGodowns = Godown::with('location:id,name')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'stats'         => $stats,
            'locationNames' => $locationNames,
            'godownCounts'  => $godownCounts,
            'recentGodowns' => $recentGodowns,
        ]);
    }

    private function resolveTileSizeIds(array $sizeLabels): array
    {
        if (class_exists(\App\Models\TileSize::class)) {
            $sizeModel = new \App\Models\TileSize();
            $sizeTable = $sizeModel->getTable();
            $labelColumn = Schema::hasColumn($sizeTable, 'name')
                ? 'name'
                : (Schema::hasColumn($sizeTable, 'size') ? 'size' : null);

            if ($labelColumn) {
                return \App\Models\TileSize::whereIn($labelColumn, $sizeLabels)
                    ->pluck('id')
                    ->all();
            }
        }

        foreach (['tile_sizes', 'sizes'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                $labelColumn = Schema::hasColumn($tableName, 'name')
                    ? 'name'
                    : (Schema::hasColumn($tableName, 'size') ? 'size' : null);

                if ($labelColumn) {
                    return DB::table($tableName)
                        ->whereIn($labelColumn, $sizeLabels)
                        ->pluck('id')
                        ->all();
                }
            }
        }

        return [];
    }
}