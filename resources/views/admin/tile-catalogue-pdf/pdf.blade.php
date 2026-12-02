<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pillai Ceramics - {{ $selectedSize->name }} Tiles</title>
    <style>
        /*
         * Design tokens (DomPDF does not support CSS variables, so values are repeated)
         *   Ink / panel ..... #12313a   deep teal
         *   Panel divider ... #2c4d57
         *   Brass accent .... #c0903f
         *   Text ............ #1d2b30
         *   Muted text ...... #5f7077
         *   Page ............ #eceeed
         *   Card border ..... #cfd6d3
         *   Tile frame ...... #f4f5f3
         */
        @page {
            margin: 7mm 10mm;
            background-color: #eceeed;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1d2b30;
            background-color: #eceeed;
            margin: 0;
            padding: 0;
            font-size: 10px;
        }
        .pdf-page {
            width: 100%;
        }
        .pdf-page + .pdf-page {
            page-break-before: always;
        }

        /* ---------- Catalogue card (3 per A4 page) ---------- */
        .tile-block {
            position: relative;
            border: 1px solid #cfd6d3;
            border-radius: 5px;
            margin-bottom: 14px;
            background-color: #ffffff;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .tile-block:last-child {
            margin-bottom: 0;
        }

        /* Watermark, centred on the preview area */
        .center-watermark {
            position: absolute;
            top: 50%;
            left: 65%;
            width: 150px;
            height: 150px;
            margin-top: -75px;
            margin-left: -75px;
            z-index: 0;
            text-align: center;
        }
        .center-watermark img {
            width: 150px;
            height: 150px;
            display: block;
        }
        .watermark-text-badge {
            display: inline-block;
            width: 146px;
            height: 146px;
            line-height: 146px;
            text-align: center;
            font-size: 38px;
            font-weight: bold;
            color: #f1f3f2;
            letter-spacing: 2px;
            border: 2px dashed #e3e7e5;
            border-radius: 50%;
        }

        .tile-content {
            position: relative;
            z-index: 1;
        }

        .card-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        /* ---------- Left info panel ---------- */
        .info-col {
            width: 30%;
            background-color: #12313a;
            color: #ffffff;
            vertical-align: top;
            padding: 16px 16px 16px 18px;
            border-right: 3px solid #c0903f;
        }
        .brand-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .brand-table td {
            vertical-align: middle;
            padding: 0;
        }
        .logo-badge-box {
            display: inline-block;
            background-color: #ffffff;
            padding: 3px;
            border-radius: 4px;
        }
        .favicon-logo {
            width: 22px;
            height: 22px;
            display: block;
        }
        .brand-name {
            font-size: 9.5px;
            font-weight: bold;
            color: #e7ecea;
            letter-spacing: 0.4px;
        }
        .brand-sub {
            font-size: 8px;
            color: #9db0b6;
            margin-top: 1px;
        }

        .product-title {
            font-size: 20px;
            font-weight: bold;
            color: #ffffff;
            line-height: 1.15;
            margin: 0 0 8px 0;
            word-wrap: break-word;
        }
        .size-pill {
            display: inline-block;
            padding: 3px 9px;
            font-size: 9px;
            font-weight: bold;
            color: #12313a;
            background-color: #c0903f;
            border-radius: 10px;
        }

        .specs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }
        .specs-table td {
            padding: 7px 0;
            border-top: 1px solid #2c4d57;
            vertical-align: top;
        }
        .spec-label {
            font-size: 8.5px;
            color: #9db0b6;
            width: 42%;
        }
        .spec-value {
            font-size: 10px;
            font-weight: bold;
            color: #ffffff;
            text-align: right;
        }

        /* ---------- Right preview area ---------- */
        .preview-col {
            width: 70%;
            vertical-align: middle;
            padding: 16px 12px;
            background-color: #ffffff;
        }
        .showcase-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .showcase-col {
            width: 50%;
            vertical-align: middle;
            text-align: center;
        }
        .frame-wrapper {
            display: inline-block;
            border: 1px solid #cfd6d3;
            background-color: #f4f5f3;
            padding: 4px;
            border-radius: 3px;
        }

        /* 2x2 (600x600) square previews */
        .sq-single-box {
            width: 216px;
            height: 216px;
            background-color: #dfe4e2;
        }
        .sq-single-box img {
            width: 216px;
            height: 216px;
            display: block;
        }
        .sq-grid-four {
            width: 216px;
            height: 216px;
            border-collapse: collapse;
            table-layout: fixed;
            background-color: #9aa9ae;
        }
        .sq-grid-four td {
            width: 108px;
            height: 108px;
            padding: 0;
            margin: 0;
            text-align: center;
            vertical-align: middle;
            background-color: #dfe4e2;
        }
        .sq-grid-four td.top-left {
            border-right: 1px solid #9aa9ae;
            border-bottom: 1px solid #9aa9ae;
        }
        .sq-grid-four td.top-right {
            border-left: 1px solid #9aa9ae;
            border-bottom: 1px solid #9aa9ae;
        }
        .sq-grid-four td.bottom-left {
            border-right: 1px solid #9aa9ae;
            border-top: 1px solid #9aa9ae;
        }
        .sq-grid-four td.bottom-right {
            border-left: 1px solid #9aa9ae;
            border-top: 1px solid #9aa9ae;
        }
        .sq-grid-four img {
            width: 106px;
            height: 106px;
            display: block;
            margin: 0 auto;
        }

        /* 4x2 (1200x600) rectangular previews */
        .rect-single-box {
            width: 230px;
            height: 115px;
            background-color: #dfe4e2;
        }
        .rect-single-box img {
            width: 230px;
            height: 115px;
            display: block;
        }
        .rect-grid-two {
            width: 230px;
            height: 115px;
            border-collapse: collapse;
            table-layout: fixed;
            background-color: #9aa9ae;
        }
        .rect-grid-two td {
            width: 230px;
            height: 57px;
            padding: 0;
            margin: 0;
            text-align: center;
            vertical-align: middle;
            background-color: #dfe4e2;
        }
        .rect-grid-two td.top-tile {
            border-bottom: 1px solid #9aa9ae;
        }
        .rect-grid-two img {
            width: 228px;
            height: 55px;
            display: block;
            margin: 0 auto;
        }

        .no-image-box {
            width: 216px;
            height: 216px;
            line-height: 216px;
            text-align: center;
            color: #5f7077;
            font-size: 10px;
            background-color: #eef0ef;
        }
        .caption {
            margin-top: 8px;
            font-size: 8.5px;
            font-weight: bold;
            color: #5f7077;
            text-align: center;
        }
        .caption-dot {
            display: inline-block;
            width: 5px;
            height: 5px;
            background-color: #c0903f;
            border-radius: 3px;
            margin-right: 4px;
        }
    </style>
</head>
<body>

@php
    $chunks = $products->chunk(3);
    $watermarkSrc = $watermarkFile
        ?? $watermarkBase64
        ?? $logoFile
        ?? $logoBase64
        ?? null;

    $normalizeSize = function (?string $raw): string {
        $s = strtolower(trim((string) $raw));
        return preg_replace('/\s+/', '', $s);
    };
@endphp

@forelse($chunks as $pageProducts)
    <div class="pdf-page">
        @foreach($pageProducts as $product)
            @php
                $resolvedStoragePath = null;
                if (!empty($product->image)) {
                    $cleanPath = ltrim($product->image, '/');
                    $candidates = [
                        storage_path('app/public/' . $cleanPath),
                        storage_path('app/public/images/' . basename($cleanPath)),
                        public_path($cleanPath),
                    ];
                    foreach ($candidates as $candidate) {
                        if (file_exists($candidate)) {
                            $resolvedStoragePath = $candidate;
                            break;
                        }
                    }
                }

                $tileImgSrc  = $product->pdf_image_path ?? $resolvedStoragePath;
                $sizeText    = $product->size->name ?? $selectedSize->name ?? '600*600';
                $surfaceText = $product->finish_type ?? $product->type->name ?? 'matt';
                $nameText    = $product->product_name ?? $product->sku ?? '50067';
                $boxText     = $product->stock_quantity ?? 100;

                $normalizedSize = $normalizeSize($sizeText);
                $isFourByTwo = in_array($normalizedSize, ['4*2', '4x2', '1200*600', '1200x600'], true);
            @endphp

            <div class="tile-block">
                {{-- Watermark behind the preview area --}}
                <div class="center-watermark">
                    @if(!empty($watermarkSrc))
                        <img src="{{ $watermarkSrc }}" alt="Pillai Ceramics Watermark">
                    @else
                        <span class="watermark-text-badge">PC</span>
                    @endif
                </div>

                <div class="tile-content">
                    <table class="card-table">
                        <tr>
                            {{-- Left: brand, product name and specs --}}
                            <td class="info-col">
                                <table class="brand-table">
                                    <tr>
                                        <td style="width: 30px;">
                                            <span class="logo-badge-box">
                                                @if(!empty($logoFile))
                                                    <img src="{{ $logoFile }}" alt="Pillai Ceramics" class="favicon-logo">
                                                @elseif(!empty($logoBase64))
                                                    <img src="{{ $logoBase64 }}" alt="Pillai Ceramics" class="favicon-logo">
                                                @else
                                                    <span style="display:inline-block;width:22px;height:22px;line-height:22px;text-align:center;background:#12313a;color:#c0903f;font-weight:bold;border-radius:3px;font-size:9px;">PC</span>
                                                @endif
                                            </span>
                                        </td>
                                        <td>
                                            <div class="brand-name">Pillai Ceramics</div>
                                            <div class="brand-sub">Tile catalogue</div>
                                        </td>
                                    </tr>
                                </table>

                                <div class="product-title">{{ $nameText }}</div>
                                <span class="size-pill">{{ $isFourByTwo ? '4×2' : '2×2 (600×600)' }}</span>

                                <table class="specs-table">
                                    <tr>
                                        <td class="spec-label">Size</td>
                                        <td class="spec-value">{{ $sizeText }}</td>
                                    </tr>
                                    <tr>
                                        <td class="spec-label">Surface</td>
                                        <td class="spec-value">{{ $surfaceText }}</td>
                                    </tr>
                                    <tr>
                                        <td class="spec-label">Box</td>
                                        <td class="spec-value">{{ $boxText }}</td>
                                    </tr>
                                </table>
                            </td>

                            {{-- Right: tile previews --}}
                            <td class="preview-col">
                                @if($isFourByTwo)
                                    {{-- 4*2 layout --}}
                                    <table class="showcase-table">
                                        <tr>
                                            <td class="showcase-col">
                                                <div class="frame-wrapper">
                                                    @if($tileImgSrc)
                                                        <div class="rect-single-box">
                                                            <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                                                        </div>
                                                    @else
                                                        <div class="no-image-box">No image</div>
                                                    @endif
                                                </div>
                                                <div class="caption"><span class="caption-dot"></span>Single 4×2 tile</div>
                                            </td>

                                            <td class="showcase-col">
                                                <div class="frame-wrapper">
                                                    @if($tileImgSrc)
                                                        <table class="rect-grid-two">
                                                            <tr>
                                                                <td class="top-tile"><img src="{{ $tileImgSrc }}" alt="{{ $nameText }}"></td>
                                                            </tr>
                                                            <tr>
                                                                <td><img src="{{ $tileImgSrc }}" alt="{{ $nameText }}"></td>
                                                            </tr>
                                                        </table>
                                                    @else
                                                        <div class="no-image-box">No image</div>
                                                    @endif
                                                </div>
                                                <div class="caption"><span class="caption-dot"></span>Two-tile 4×2 layout</div>
                                            </td>
                                        </tr>
                                    </table>
                                @else
                                    {{-- 2*2 (600*600) square layout: Single Tile + 4-Tile Square Grid --}}
                                    <table class="showcase-table">
                                        <tr>
                                            <td class="showcase-col">
                                                <div class="frame-wrapper">
                                                    @if($tileImgSrc)
                                                        <div class="sq-single-box">
                                                            <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                                                        </div>
                                                    @else
                                                        <div class="no-image-box">No image</div>
                                                    @endif
                                                </div>
                                                <div class="caption"><span class="caption-dot"></span>Single tile (600×600)</div>
                                            </td>

                                            <td class="showcase-col">
                                                <div class="frame-wrapper">
                                                    @if($tileImgSrc)
                                                        <table class="sq-grid-four">
                                                            <tr>
                                                                <td class="top-left"><img src="{{ $tileImgSrc }}" alt="{{ $nameText }}"></td>
                                                                <td class="top-right"><img src="{{ $tileImgSrc }}" alt="{{ $nameText }}"></td>
                                                            </tr>
                                                            <tr>
                                                                <td class="bottom-left"><img src="{{ $tileImgSrc }}" alt="{{ $nameText }}"></td>
                                                                <td class="bottom-right"><img src="{{ $tileImgSrc }}" alt="{{ $nameText }}"></td>
                                                            </tr>
                                                        </table>
                                                    @else
                                                        <div class="no-image-box">No image</div>
                                                    @endif
                                                </div>
                                                <div class="caption"><span class="caption-dot"></span>4-tile square layout</div>
                                            </td>
                                        </tr>
                                    </table>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
@empty
    <p style="text-align:center; padding:40px; color:#5f7077;">
        No active tile products found for the selected size ({{ $selectedSize->name }}).
    </p>
@endforelse

</body>
</html>
