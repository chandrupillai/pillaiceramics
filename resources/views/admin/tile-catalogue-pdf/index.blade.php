@extends('layouts.admin')

@section('title', 'Tile Catalogue PDF Generator')

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>
                Tile Catalogue PDF Generator
            </h4>
            <p class="text-muted fs-7 mb-0">
                Select a tile size to preview matching products and generate a formatted Pillai Ceramics catalogue PDF.
            </p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger shadow-sm fs-7">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.tile-catalogue-pdf.generate') }}" method="POST" target="_blank" id="cataloguePdfForm">
        @csrf

        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-sliders text-primary me-2"></i>
                    Select Size & PDF Options
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="tileSizeSelect" class="form-label fw-semibold fs-7">
                            Tile Size <span class="text-danger">*</span>
                        </label>
                        <select name="tile_size_id" id="tileSizeSelect" class="form-select" required onchange="loadProductsForSize(this.value)">
                            <option value="">-- Select Tile Size (e.g. 600*600) --</option>
                            @foreach($sizes as $size)
                                <option value="{{ $size->id }}">{{ $size->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="outputModeSelect" class="form-label fw-semibold fs-7">
                            Output Action
                        </label>
                        <select name="output_mode" id="outputModeSelect" class="form-select">
                            <option value="stream" selected>Open PDF in New Tab</option>
                            <option value="download">Direct Download PDF</option>
                        </select>
                    </div>

                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-danger px-4 fw-semibold w-100">
                            <i class="bi bi-file-earmark-pdf-fill me-1"></i>
                            Generate PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Matching Tiles Selection Table --}}
        <div class="card border-0 shadow-sm rounded-3 d-none" id="productsPreviewCard">
            <div class="card-header bg-light py-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-grid-3x3-gap text-primary me-2"></i>
                        Tiles in Selected Size (<span id="visibleCount">0</span> shown / <span id="matchingCount">0</span> total, <span id="selectedCount">0</span> selected)
                    </h6>
                    <small class="text-muted">Filter by image availability, select all, or pick particular tiles for the PDF.</small>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{-- Image Filter: All / Yes / No --}}
                    <div class="d-flex align-items-center gap-1">
                        <label for="imageFilterSelect" class="form-label fw-semibold fs-7 mb-0 text-nowrap">
                            Image:
                        </label>
                        <select id="imageFilterSelect" class="form-select form-select-sm" style="width: 145px;" onchange="applyFilters()">
                            <option value="all" selected>All (Yes & No)</option>
                            <option value="yes">Yes (Has Image)</option>
                            <option value="no">No (No Image)</option>
                        </select>
                    </div>

                    {{-- Quick Selection Buttons --}}
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="setFilteredSelection(true)">
                        Select Shown
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setFilteredSelection(false)">
                        Uncheck Shown
                    </button>

                    {{-- Master Checkbox --}}
                    <div class="form-check ms-1 mb-0">
                        <input class="form-check-input" type="checkbox" id="selectAllTiles" checked onchange="toggleAllTiles(this.checked)">
                        <label class="form-check-label fw-semibold fs-7" for="selectAllTiles">Select All</label>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 fs-7">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3" style="width: 45px;">#</th>
                                <th style="width: 65px;">Image</th>
                                <th>Name</th>
                                <th>SKU</th>
                                <th>Surface</th>
                                <th>Box</th>
                            </tr>
                        </thead>
                        <tbody id="sizeProductsTbody">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    function loadProductsForSize(sizeId) {
        const previewCard = document.getElementById('productsPreviewCard');
        const tbody = document.getElementById('sizeProductsTbody');
        const countSpan = document.getElementById('matchingCount');
        const selectAllCheckbox = document.getElementById('selectAllTiles');
        const imageFilter = document.getElementById('imageFilterSelect');

        if (!sizeId) {
            previewCard.classList.add('d-none');
            tbody.innerHTML = '';
            updateCounts();
            return;
        }

        previewCard.classList.remove('d-none');
        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">Loading tiles...</td></tr>`;

        fetch(`{{ route('admin.tile-catalogue-pdf.products-by-size') }}?tile_size_id=${encodeURIComponent(sizeId)}`)
            .then(res => res.json())
            .then(res => {
                tbody.innerHTML = '';
                selectAllCheckbox.checked = true;
                imageFilter.value = 'all';

                if (res.status && Array.isArray(res.data) && res.data.length > 0) {
                    countSpan.innerText = res.data.length;
                    res.data.forEach(item => {
                        const hasImage = Boolean(item.image_url);
                        const imgHtml = hasImage
                            ? `<img src="${item.image_url}" alt="${item.product_name}" class="rounded border" style="width:40px;height:40px;object-fit:cover;">`
                            : `<div class="bg-light border rounded d-flex align-items-center justify-content-center text-muted" style="width:40px;height:40px;"><i class="bi bi-image"></i></div>`;

                        tbody.insertAdjacentHTML('beforeend', `
                            <tr class="tile-row" data-has-image="${hasImage ? 'yes' : 'no'}">
                                <td class="ps-3">
                                    <input type="checkbox" name="product_ids[]" value="${item.id}" class="form-check-input tile-checkbox" checked onchange="syncSelectAllState()">
                                </td>
                                <td>${imgHtml}</td>
                                <td class="fw-semibold">${item.product_name}</td>
                                <td><span class="badge bg-light text-dark border">${item.sku || '-'}</span></td>
                                <td>${item.surface}</td>
                                <td>${item.box}</td>
                            </tr>
                        `);
                    });
                } else {
                    countSpan.innerText = '0';
                    tbody.innerHTML = `<tr id="emptyStateRow"><td colspan="6" class="text-center py-4 text-muted">No active tiles found for this size.</td></tr>`;
                }

                applyFilters();
            })
            .catch(() => {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load tiles for this size.</td></tr>`;
                updateCounts();
            });
    }

    function applyFilters() {
        const filterValue = document.getElementById('imageFilterSelect').value; // 'all' | 'yes' | 'no'
        const rows = document.querySelectorAll('#sizeProductsTbody tr.tile-row');
        const tbody = document.getElementById('sizeProductsTbody');

        // Remove any prior filter-empty row
        const oldFilterEmpty = document.getElementById('filterEmptyRow');
        if (oldFilterEmpty) oldFilterEmpty.remove();

        let visibleRows = 0;

        rows.forEach(row => {
            const rowHasImage = row.getAttribute('data-has-image');
            const matches = (filterValue === 'all') || (rowHasImage === filterValue);

            row.style.display = matches ? '' : 'none';
            if (matches) visibleRows++;
        });

        if (rows.length > 0 && visibleRows === 0) {
            const label = filterValue === 'yes' ? 'with an image' : 'without an image';
            tbody.insertAdjacentHTML('beforeend', `
                <tr id="filterEmptyRow">
                    <td colspan="6" class="text-center py-4 text-muted">No tiles found ${label} for this size.</td>
                </tr>
            `);
        }

        syncSelectAllState();
        updateCounts();
    }

    function setFilteredSelection(isChecked) {
        document.querySelectorAll('#sizeProductsTbody tr.tile-row').forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.tile-checkbox');
                if (cb) cb.checked = isChecked;
            }
        });
        syncSelectAllState();
        updateCounts();
    }

    function toggleAllTiles(isChecked) {
        document.querySelectorAll('#sizeProductsTbody tr.tile-row').forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.tile-checkbox');
                if (cb) cb.checked = isChecked;
            }
        });
        updateCounts();
    }

    function syncSelectAllState() {
        const selectAllCheckbox = document.getElementById('selectAllTiles');
        const visibleCheckboxes = Array.from(document.querySelectorAll('#sizeProductsTbody tr.tile-row'))
            .filter(row => row.style.display !== 'none')
            .map(row => row.querySelector('.tile-checkbox'))
            .filter(Boolean);

        if (visibleCheckboxes.length === 0) {
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
            return;
        }

        const checkedCount = visibleCheckboxes.filter(cb => cb.checked).length;
        selectAllCheckbox.checked = checkedCount === visibleCheckboxes.length;
        selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < visibleCheckboxes.length;
    }

    function updateCounts() {
        const rows = Array.from(document.querySelectorAll('#sizeProductsTbody tr.tile-row'));
        const visibleRows = rows.filter(row => row.style.display !== 'none');
        const selectedCount = document.querySelectorAll('#sizeProductsTbody .tile-checkbox:checked').length;

        document.getElementById('visibleCount').innerText = visibleRows.length;
        document.getElementById('selectedCount').innerText = selectedCount;
    }
</script>
@endsection