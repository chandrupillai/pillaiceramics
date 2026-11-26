@extends('layouts.admin')

@section('title', 'Bulk Import Tile Products')

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-file-earmark-spreadsheet-fill text-primary me-2"></i>
                Bulk Import Tile Products
            </h4>
            <p class="text-muted fs-7 mb-0">
                Upload a CSV file to add or update multiple tile products in one batch.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.tile-products.import.sample') }}" class="btn btn-outline-success btn-sm px-3">
                <i class="bi bi-download me-1"></i>
                Download Sample CSV
            </a>
            <a href="{{ route('admin.tile-products.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                <i class="bi bi-arrow-left me-1"></i>
                Back to Products
            </a>
        </div>
    </div>

    {{-- Error Alert & Detailed Row Errors --}}
    @if(session('error'))
    <div class="alert alert-danger shadow-sm fs-7" role="alert">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ session('error') }}
        </div>
        @if(session('import_errors'))
        <ul class="mb-0 mt-2 ps-3">
            @foreach(session('import_errors') as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
        @endif
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger shadow-sm fs-7">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="row g-4">
        {{-- Upload Card --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-cloud-arrow-up text-primary me-2"></i>
                        Upload CSV File
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('admin.tile-products.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="csv_file" class="form-label fw-semibold fs-7">
                                Select CSV File <span class="text-danger">*</span>
                            </label>
                            <input type="file"
                                name="csv_file"
                                id="csv_file"
                                class="form-control"
                                accept=".csv,text/csv"
                                required>
                            <div class="form-text">
                                Supported format: <strong>.csv</strong> (Max size: 10 MB). Blank trailing rows are automatically skipped.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold fs-7">Duplicate SKU Handling</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="import_mode" id="mode_upsert" value="upsert" checked>
                                <label class="form-check-label fs-7" for="mode_upsert">
                                    <strong>Add New & Update Existing (Recommended)</strong> — Updates stock, price, and details if SKU already exists.
                                </label>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="radio" name="import_mode" id="mode_insert" value="insert_only">
                                <label class="form-check-label fs-7" for="mode_insert">
                                    <strong>Insert New Only</strong> — Rejects the file if any SKU already exists in the database.
                                </label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.tile-products.index') }}" class="btn btn-light btn-sm px-3">Cancel</a>
                            <button type="submit" class="btn btn-primary btn-sm px-4">
                                <i class="bi bi-upload me-1"></i>
                                Start Bulk Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- CSV Column Reference Guide --}}
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-info-circle text-primary me-2"></i>
                        CSV Column Guidelines
                    </h6>
                </div>
                <div class="card-body p-3 fs-7">
                    <p class="text-muted mb-2">
                        Your CSV header matches your database table structure:
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Column</th>
                                    <th>Rule</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>product_name</code>, <code>sku</code></td>
                                    <td><span class="badge bg-danger-subtle text-danger">Required</span> Unique SKU per product</td>
                                </tr>
                                <tr>
                                    <td><code>tile_category_id</code>, <code>tile_type_id</code>, <code>tile_size_id</code></td>
                                    <td>Valid numeric IDs from master tables</td>
                                </tr>
                                <tr>
                                    <td><code>location_id</code>, <code>production_company_id</code>, <code>godown_id</code></td>
                                    <td>Valid numeric IDs (e.g., <code>1</code>, <code>12</code>, <code>1</code>)</td>
                                </tr>
                                <tr>
                                    <td><code>price</code>, <code>stock_quantity</code>, <code>box_coverage_sqft</code>, <code>pieces_per_box</code></td>
                                    <td>Numeric values (defaults to <code>0</code> if blank)</td>
                                </tr>
                                <tr>
                                    <td><code>is_active</code>, <code>display_front</code></td>
                                    <td><code>1</code> or <code>0</code> (Max 5 items featured on front)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection