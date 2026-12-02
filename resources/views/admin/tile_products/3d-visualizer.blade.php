@extends('layouts.admin')

@section('title', '3D Tile Visualizer')

@section('content')
@php
    $categoryPresets = [
        'floor'     => ['label' => 'Floor',     'mode' => 'floor',     'tiltX' => 58, 'tiltY' => -24, 'desc' => 'Horizontal floor plane view'],
        'wall'      => ['label' => 'Wall',      'mode' => 'wall',      'tiltX' => 8,  'tiltY' => -22, 'desc' => 'Vertical interior wall plane view'],
        'bathroom'  => ['label' => 'Bathroom',  'mode' => 'wall',      'tiltX' => 10, 'tiltY' => -18, 'desc' => 'Wet-area wall & dado layout view'],
        'elevation' => ['label' => 'Elevation', 'mode' => 'elevation', 'tiltX' => 14, 'tiltY' => -28, 'desc' => 'Exterior facade & elevation view'],
        'parking'   => ['label' => 'Parking',   'mode' => 'floor',     'tiltX' => 62, 'tiltY' => -20, 'desc' => 'Heavy-duty parking floor grid'],
        'cooling'   => ['label' => 'Cooling',   'mode' => 'floor',     'tiltX' => 56, 'tiltY' => -25, 'desc' => 'Heat-reflective terrace/roof cooling tiles'],
    ];

    $serializedProducts = $products->map(function ($p) {
        $imgUrl = null;
        if (!empty($p->image)) {
            $clean = ltrim($p->image, '/');
            $imgUrl = \Illuminate\Support\Str::startsWith($clean, 'storage/')
                ? asset($clean)
                : asset('storage/' . $clean);
        }

        return [
            'id'             => $p->id,
            'name'           => $p->product_name ?? $p->sku ?? ('Tile #' . $p->id),
            'sku'            => $p->sku ?? '',
            'category_id'    => $p->tile_category_id,
            'category_name'  => strtolower(trim($p->category->name ?? '')),
            'category_label' => $p->category->name ?? 'General',
            'size_id'        => $p->tile_size_id,
            'size_name'      => $p->size->name ?? '600*600',
            'surface'        => $p->finish_type ?? ($p->type->name ?? 'Gloss / Matt'),
            'price'          => (float) ($p->price ?? 0),
            'stock_quantity' => (int) ($p->stock_quantity ?? 0),
            'box_sqft'       => (float) ($p->box_coverage_sqft ?? 0),
            'pieces_per_box' => (int) ($p->pieces_per_box ?? 0),
            'image_url'      => $imgUrl,
        ];
    })->values();
@endphp

<div class="container-fluid py-3">
    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-badge-3d-fill text-primary me-2"></i>
                3D Tile Visualizer
            </h4>
            <p class="text-muted fs-7 mb-0">
                Select Category, Size, and Tile, then enter Square Feet to preview a live 3D tile layout.
            </p>
        </div>
        <a href="{{ route('admin.tile-products.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    <div class="row g-4">
        {{-- Left Controls Panel --}}
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-sliders text-primary me-2"></i>
                        1. Select Category, Size & Tile
                    </h6>
                </div>
                <div class="card-body">
                    {{-- Step A: Category Selector --}}
                    <div class="mb-3">
                        <label for="categoryFilter" class="form-label fw-semibold fs-7">
                            Category <span class="text-muted fw-normal">(Floor, Wall, Bathroom, Elevation, Parking, Cooling)</span>
                        </label>
                        <select id="categoryFilter" class="form-select form-select-sm" onchange="onFilterChange()">
                            <option value="">All Categories</option>
                            @foreach($categoryPresets as $key => $preset)
                                <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>
                                    {{ $preset['label'] }}
                                </option>
                            @endforeach
                            @if(isset($categories))
                                @foreach($categories as $cat)
                                    @php $catSlug = strtolower(trim($cat->name)); @endphp
                                    @if(!array_key_exists($catSlug, $categoryPresets))
                                        <option value="{{ $catSlug }}" {{ request('category_id') == $cat->id || request('category') === $catSlug ? 'selected' : '' }}>
                                            {{ $cat->name }}
                                        </option>
                                    @endif
                                @endforeach
                            @endif
                        </select>
                    </div>

                    {{-- Step B: Size Selector --}}
                    <div class="mb-3">
                        <label for="sizeFilter" class="form-label fw-semibold fs-7">Size</label>
                        <select id="sizeFilter" class="form-select form-select-sm" onchange="onFilterChange()">
                            <option value="">All Sizes</option>
                            @if(isset($sizes))
                                @foreach($sizes as $size)
                                    <option value="{{ $size->id }}" {{ request('tile_size_id') == $size->id ? 'selected' : '' }}>
                                        {{ $size->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    {{-- Step C: Tile Product Selector --}}
                    <div class="mb-3">
                        <label for="tileSelect" class="form-label fw-semibold fs-7">
                            Select Tile <span class="text-danger">*</span>
                        </label>
                        <select id="tileSelect" class="form-select form-select-sm" onchange="selectTileById(this.value)">
                            <!-- Populated dynamically -->
                        </select>
                    </div>

                    {{-- Step D: Square Feet Input --}}
                    <div class="mb-3">
                        <label for="sqftInput" class="form-label fw-semibold fs-7">
                            Area (Square Feet) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="number" id="sqftInput" class="form-control fw-semibold" value="{{ request('sqft', 100) }}" min="1" max="50000" step="1" oninput="update3DScene()">
                            <span class="input-group-text bg-light">Sq.Ft</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            @foreach([50, 100, 200, 400, 800] as $presetSqft)
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 fs-8" onclick="setSqft({{ $presetSqft }})">
                                    {{ $presetSqft }} sq.ft
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Grout Gap Slider --}}
                    <div class="mb-0">
                        <label for="groutGapRange" class="form-label fw-semibold fs-7 d-flex justify-content-between">
                            <span>Grout Line Gap</span>
                            <span id="groutGapLabel" class="text-primary">2px</span>
                        </label>
                        <input type="range" id="groutGapRange" class="form-range" min="0" max="6" step="1" value="2" oninput="update3DScene()">
                    </div>
                </div>
            </div>

            {{-- Calculation & Tile Info Card --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-calculator text-success me-2"></i>
                        2. Area & Quantity Estimate
                    </h6>
                </div>
                <div class="card-body fs-7">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Selected Tile</span>
                        <strong id="infoTileName" class="text-dark">-</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Category / Size</span>
                        <strong id="infoCatSize" class="text-dark">-</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Single Tile Area</span>
                        <strong id="infoSingleSqft" class="text-dark">-</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Estimated Tiles Needed</span>
                        <strong id="infoTilesCount" class="text-primary">-</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Estimated Boxes</span>
                        <strong id="infoBoxesCount" class="text-dark">-</strong>
                    </div>
                    <div class="d-flex justify-content-between pt-2">
                        <span class="text-muted">Approx. Amount</span>
                        <strong id="infoApproxPrice" class="text-success fs-6">₹0.00</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right 3D Stage --}}
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                <div class="card-header bg-dark text-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-cube text-warning me-2"></i>
                            Live 3D Surface Preview (<span id="stageCategoryBadge">Floor</span>)
                        </h6>
                        <small class="text-white-50" id="stageSubtitle">Drag inside stage to orbit • Use controls to tilt & animate</small>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="setCameraPreset('floor')">Floor Angle</button>
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="setCameraPreset('wall')">Wall Angle</button>
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="setCameraPreset('elevation')">Elevation</button>
                        <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold" id="autoRotateBtn" onclick="toggleAutoRotate()">
                            <i class="bi bi-arrow-repeat me-1"></i> 3D Spin: ON
                        </button>
                    </div>
                </div>

                <div class="tile-3d-viewport" id="tile3dViewport">
                    <div class="tile-3d-hud top-left">
                        <span class="badge bg-warning text-dark fw-bold" id="hudSqft">100 Sq.Ft</span>
                        <span class="badge bg-light text-dark" id="hudGrid">5 × 4 Tiles</span>
                    </div>
                    <div class="tile-3d-hud top-right">
                        <span class="badge bg-secondary" id="hudRotation">X: 58° | Y: -24°</span>
                    </div>

                    <div class="tile-3d-scene" id="tile3dScene">
                        <div class="tile-3d-plane" id="tile3dPlane">
                            <!-- Grid of 3D tiles injected by JS -->
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-3 fs-7">
                    <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 240px;">
                        <label for="tiltXRange" class="text-muted mb-0 text-nowrap">Tilt X:</label>
                        <input type="range" id="tiltXRange" class="form-range" min="-35" max="75" value="58" oninput="manualOrbit()">
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 240px;">
                        <label for="tiltYRange" class="text-muted mb-0 text-nowrap">Rotate Y:</label>
                        <input type="range" id="tiltYRange" class="form-range" min="-65" max="65" value="-24" oninput="manualOrbit()">
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="reset3DView()">
                        Reset View
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .tile-3d-viewport {
        position: relative;
        width: 100%;
        height: 490px;
        background: radial-gradient(circle at 50% 25%, #334155 0%, #0f172a 75%);
        perspective: 1100px;
        overflow: hidden;
        cursor: grab;
        user-select: none;
    }

    .tile-3d-viewport:active {
        cursor: grabbing;
    }

    .tile-3d-hud {
        position: absolute;
        z-index: 10;
        display: flex;
        gap: 6px;
        pointer-events: none;
    }

    .tile-3d-hud.top-left {
        top: 12px;
        left: 12px;
    }

    .tile-3d-hud.top-right {
        top: 12px;
        right: 12px;
    }

    .tile-3d-scene {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        transform-style: preserve-3d;
    }

    .tile-3d-plane {
        display: grid;
        transform-style: preserve-3d;
        box-shadow: 0 28px 60px rgba(0, 0, 0, 0.55);
        border: 3px solid #cbd5e1;
        background-color: #94a3b8;
        transition: transform 0.12s ease-out;
    }

    .tile-3d-plane.auto-animating {
        animation: tile3dFloatSpin 14s linear infinite;
    }

    @keyframes tile3dFloatSpin {
        0% {
            transform: rotateX(var(--rx, 58deg)) rotateY(calc(var(--ry, -24deg) - 18deg)) translateZ(0px);
        }
        50% {
            transform: rotateX(var(--rx, 58deg)) rotateY(calc(var(--ry, -24deg) + 18deg)) translateZ(14px);
        }
        100% {
            transform: rotateX(var(--rx, 58deg)) rotateY(calc(var(--ry, -24deg) - 18deg)) translateZ(0px);
        }
    }

    .tile-3d-cell {
        position: relative;
        background-color: #e2e8f0;
        background-size: cover;
        background-position: center;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.25), 0 2px 4px rgba(0, 0, 0, 0.22);
        transition: transform 0.25s ease;
    }

    .tile-3d-cell.no-img {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 700;
        color: #475569;
        background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%);
    }

    .mode-cooling .tile-3d-cell {
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.55), 0 0 10px rgba(186, 230, 253, 0.35);
    }

    .mode-elevation .tile-3d-plane {
        border-color: #f59e0b;
    }
</style>

<script>
    const allTiles = @json($serializedProducts);
    const categoryPresets = @json($categoryPresets);
    const preselectedProductId = @json($preselectedProductId ?? null);

    let filteredTiles = [...allTiles];
    let selectedTile = null;
    let autoRotate = true;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let currentRx = 58;
    let currentRy = -24;

    function parseDimensionsFromSizeName(sizeStr) {
        if (!sizeStr) return { w: 600, h: 600 };
        const matches = String(sizeStr).match(/(\d+(?:\.\d+)?)\s*[*x×]\s*(\d+(?:\.\d+)?)/i);
        if (matches) {
            return { w: parseFloat(matches[1]), h: parseFloat(matches[2]) };
        }
        return { w: 600, h: 600 };
    }

    function detectCategoryKey(tile) {
        const cat = (tile.category_name || '').toLowerCase();
        for (const key of Object.keys(categoryPresets)) {
            if (cat.includes(key)) return key;
        }
        if (cat.includes('bath')) return 'bathroom';
        if (cat.includes('elev')) return 'elevation';
        if (cat.includes('park')) return 'parking';
        if (cat.includes('cool') || cat.includes('roof') || cat.includes('terrace')) return 'cooling';
        if (cat.includes('wall')) return 'wall';
        return 'floor';
    }

    function onFilterChange() {
        const catVal = document.getElementById('categoryFilter').value;
        const sizeVal = document.getElementById('sizeFilter').value;

        filteredTiles = allTiles.filter(tile => {
            const matchCat = !catVal || (tile.category_name || '').includes(catVal);
            const matchSize = !sizeVal || String(tile.size_id) === String(sizeVal);
            return matchCat && matchSize;
        });

        const selectEl = document.getElementById('tileSelect');
        selectEl.innerHTML = '';

        if (filteredTiles.length === 0) {
            selectEl.innerHTML = `<option value="">No tiles match filter</option>`;
            selectedTile = null;
            update3DScene();
            return;
        }

        const matchedPreselected = preselectedProductId && filteredTiles.some(t => String(t.id) === String(preselectedProductId));
        const defaultTargetId = matchedPreselected ? String(preselectedProductId) : String(filteredTiles[0].id);

        filteredTiles.forEach(tile => {
            const opt = document.createElement('option');
            opt.value = tile.id;
            opt.textContent = `${tile.name} (${tile.size_name})`;
            if (String(tile.id) === defaultTargetId) opt.selected = true;
            selectEl.appendChild(opt);
        });

        selectedTile = filteredTiles.find(t => String(t.id) === defaultTargetId) || filteredTiles[0];

        if (catVal && categoryPresets[catVal]) {
            applyCategoryPreset(catVal);
        } else if (selectedTile) {
            applyCategoryPreset(detectCategoryKey(selectedTile));
        }

        update3DScene();
    }

    function selectTileById(id) {
        selectedTile = allTiles.find(t => String(t.id) === String(id)) || null;
        if (selectedTile && !document.getElementById('categoryFilter').value) {
            applyCategoryPreset(detectCategoryKey(selectedTile));
        }
        update3DScene();
    }

    function applyCategoryPreset(key) {
        const preset = categoryPresets[key] || categoryPresets.floor;
        currentRx = preset.tiltX;
        currentRy = preset.tiltY;
        document.getElementById('tiltXRange').value = currentRx;
        document.getElementById('tiltYRange').value = currentRy;
        document.getElementById('stageCategoryBadge').textContent = preset.label;
        document.getElementById('stageSubtitle').textContent = preset.desc;

        const viewport = document.getElementById('tile3dViewport');
        viewport.classList.remove('mode-floor', 'mode-wall', 'mode-elevation', 'mode-cooling');
        viewport.classList.add('mode-' + preset.mode);
    }

    function setCameraPreset(presetName) {
        if (presetName === 'floor') {
            currentRx = 58;
            currentRy = -24;
        } else if (presetName === 'wall') {
            currentRx = 8;
            currentRy = -20;
        } else if (presetName === 'elevation') {
            currentRx = 16;
            currentRy = -32;
        }
        document.getElementById('tiltXRange').value = currentRx;
        document.getElementById('tiltYRange').value = currentRy;
        applyPlaneTransform();
    }

    function manualOrbit() {
        currentRx = parseInt(document.getElementById('tiltXRange').value, 10) || 0;
        currentRy = parseInt(document.getElementById('tiltYRange').value, 10) || 0;
        applyPlaneTransform();
    }

    function reset3DView() {
        const catVal = document.getElementById('categoryFilter').value;
        const key = catVal || (selectedTile ? detectCategoryKey(selectedTile) : 'floor');
        applyCategoryPreset(key);
        applyPlaneTransform();
    }

    function toggleAutoRotate() {
        autoRotate = !autoRotate;
        const btn = document.getElementById('autoRotateBtn');
        const plane = document.getElementById('tile3dPlane');

        if (autoRotate) {
            btn.className = 'btn btn-sm btn-warning text-dark fw-semibold';
            btn.innerHTML = `<i class="bi bi-arrow-repeat me-1"></i> 3D Spin: ON`;
            plane.classList.add('auto-animating');
        } else {
            btn.className = 'btn btn-sm btn-outline-light';
            btn.innerHTML = `<i class="bi bi-pause-circle me-1"></i> 3D Spin: OFF`;
            plane.classList.remove('auto-animating');
        }
        applyPlaneTransform();
    }

    function applyPlaneTransform() {
        const plane = document.getElementById('tile3dPlane');
        plane.style.setProperty('--rx', `${currentRx}deg`);
        plane.style.setProperty('--ry', `${currentRy}deg`);
        plane.style.transform = `rotateX(${currentRx}deg) rotateY(${currentRy}deg)`;
        document.getElementById('hudRotation').textContent = `X: ${currentRx}° | Y: ${currentRy}°`;
    }

    function setSqft(val) {
        document.getElementById('sqftInput').value = val;
        update3DScene();
    }

    function update3DScene() {
        const sqft = Math.max(1, parseFloat(document.getElementById('sqftInput').value) || 100);
        const gap = parseInt(document.getElementById('groutGapRange').value, 10) || 0;
        document.getElementById('groutGapLabel').textContent = `${gap}px`;
        document.getElementById('hudSqft').textContent = `${sqft} Sq.Ft`;

        const plane = document.getElementById('tile3dPlane');
        plane.style.gap = `${gap}px`;
        plane.style.padding = `${gap}px`;

        if (!selectedTile) {
            plane.style.gridTemplateColumns = 'repeat(4, 72px)';
            plane.innerHTML = `<div class="tile-3d-cell no-img" style="width:290px;height:180px;">Select a tile to preview</div>`;
            document.getElementById('infoTileName').textContent = '-';
            document.getElementById('infoCatSize').textContent = '-';
            document.getElementById('infoSingleSqft').textContent = '-';
            document.getElementById('infoTilesCount').textContent = '-';
            document.getElementById('infoBoxesCount').textContent = '-';
            document.getElementById('infoApproxPrice').textContent = '₹0.00';
            return;
        }

        const dims = parseDimensionsFromSizeName(selectedTile.size_name);
        let singleTileSqft;
        if (dims.w > 20 || dims.h > 20) {
            const ftW = dims.w * 0.00328084;
            const ftH = dims.h * 0.00328084;
            singleTileSqft = Math.max(0.25, ftW * ftH);
        } else {
            singleTileSqft = Math.max(0.25, dims.w * dims.h);
        }

        const tilesNeeded = Math.ceil(sqft / singleTileSqft);
        const boxCoverage = selectedTile.box_sqft > 0
            ? selectedTile.box_sqft
            : (selectedTile.pieces_per_box > 0 ? selectedTile.pieces_per_box * singleTileSqft : singleTileSqft * 4);
        const boxesNeeded = Math.max(1, Math.ceil(sqft / boxCoverage));
        const approxAmount = boxesNeeded * (selectedTile.price || 0);

        document.getElementById('infoTileName').textContent = selectedTile.name;
        document.getElementById('infoCatSize').textContent = `${selectedTile.category_label} • ${selectedTile.size_name}`;
        document.getElementById('infoSingleSqft').textContent = `${singleTileSqft.toFixed(2)} sq.ft`;
        document.getElementById('infoTilesCount').textContent = `${tilesNeeded} tiles`;
        document.getElementById('infoBoxesCount').textContent = `${boxesNeeded} boxes`;
        document.getElementById('infoApproxPrice').textContent = `₹${approxAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

        const aspectRatio = dims.w / Math.max(1, dims.h);
        const visualTileCount = Math.min(100, Math.max(4, tilesNeeded));
        const cols = Math.min(10, Math.max(2, Math.round(Math.sqrt(visualTileCount * Math.min(2, Math.max(0.6, aspectRatio))))));
        const rows = Math.min(10, Math.max(2, Math.ceil(visualTileCount / cols)));

        const cellWidth = Math.min(96, Math.max(42, Math.round(58 * Math.min(1.5, Math.max(0.75, aspectRatio)))));
        const cellHeight = Math.min(96, Math.max(42, Math.round(58 / Math.min(1.5, Math.max(0.75, aspectRatio)))));

        plane.style.gridTemplateColumns = `repeat(${cols}, ${cellWidth}px)`;
        plane.innerHTML = '';

        const totalRenderCells = cols * rows;
        for (let i = 0; i < totalRenderCells; i++) {
            const cell = document.createElement('div');
            cell.className = 'tile-3d-cell' + (selectedTile.image_url ? '' : ' no-img');
            cell.style.width = `${cellWidth}px`;
            cell.style.height = `${cellHeight}px`;

            if (selectedTile.image_url) {
                cell.style.backgroundImage = `url('${selectedTile.image_url}')`;
            } else {
                cell.textContent = selectedTile.name;
            }

            plane.appendChild(cell);
        }

        document.getElementById('hudGrid').textContent = `${cols} × ${rows} Preview (${tilesNeeded} total)`;
        applyPlaneTransform();
    }

    const viewport = document.getElementById('tile3dViewport');
    viewport.addEventListener('mousedown', (e) => {
        isDragging = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        if (autoRotate) {
            toggleAutoRotate();
        }
    });

    window.addEventListener('mousemove', (e) => {
        if (!isDragging) return;
        const dx = e.clientX - dragStartX;
        const dy = e.clientY - dragStartY;
        dragStartX = e.clientX;
        dragStartY = e.clientY;

        currentRy = Math.max(-65, Math.min(65, currentRy + Math.round(dx * 0.35)));
        currentRx = Math.max(-35, Math.min(75, currentRx - Math.round(dy * 0.35)));

        document.getElementById('tiltXRange').value = currentRx;
        document.getElementById('tiltYRange').value = currentRy;
        applyPlaneTransform();
    });

    window.addEventListener('mouseup', () => {
        isDragging = false;
    });

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('tile3dPlane').classList.add('auto-animating');
        onFilterChange();
    });
</script>
@endsection