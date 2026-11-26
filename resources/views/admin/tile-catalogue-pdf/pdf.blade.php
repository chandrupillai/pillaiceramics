<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pillai Ceramics - {{ $selectedSize->name }} Tiles</title>
    <style>
        @page {
            margin: 14mm 15mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1f2937;
            margin: 0;
            padding: 0;
            font-size: 12px;
        }
        .tile-page {
            page-break-after: always;
        }
        .tile-page:last-child {
            page-break-after: auto;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #d1d5db;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .brand-title {
            font-size: 13px;
            font-weight: bold;
            color: #374151;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .favicon-logo {
            width: 28px;
            height: 28px;
            object-fit: contain;
            vertical-align: middle;
        }
        .specs-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            margin-bottom: 18px;
        }
        .specs-table td {
            padding: 9px 14px;
            font-size: 13px;
            border: 1px solid #e2e8f0;
            width: 50%;
        }
        .spec-label {
            font-weight: bold;
            color: #475569;
        }
        .spec-value {
            font-weight: bold;
            color: #0f172a;
        }
        .showcase-table {
            width: 100%;
            border-collapse: collapse;
        }
        .left-big-cell {
            width: 52%;
            vertical-align: top;
            padding-right: 10px;
        }
        .right-grid-cell {
            width: 48%;
            vertical-align: top;
            padding-left: 10px;
        }
        .big-image-box {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 4px;
            text-align: center;
        }
        .big-image-box img {
            width: 100%;
            height: 310px;
            object-fit: cover;
            display: block;
        }
        .four-grid-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 4px;
        }
        .four-grid-table td {
            width: 50%;
            padding: 1px;
        }
        .four-grid-table img {
            width: 100%;
            height: 153px;
            object-fit: cover;
            display: block;
        }
        .no-image-placeholder {
            width: 100%;
            height: 310px;
            line-height: 310px;
            text-align: center;
            background: #f1f5f9;
            color: #94a3b8;
            font-size: 12px;
        }
        .caption-row {
            margin-top: 8px;
            font-size: 10px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>

@forelse($products as $product)
    @php
        $imgFile = $product->image ? storage_path('app/public/' . $product->image) : null;
        $tileImgSrc = ($imgFile && file_exists($imgFile))
            ? 'data:image/' . pathinfo($imgFile, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($imgFile))
            : null;

        $sizeText    = $product->size->name ?? $selectedSize->name ?? '600*600';
        $surfaceText = $product->finish_type ?? $product->type->name ?? 'matt';
        $nameText    = $product->product_name ?? $product->sku ?? '50067';
        $boxText     = $product->stock_quantity ?? 100;
    @endphp

    <div class="tile-page">
        {{-- Top Header: Right Side Favicon Size Logo Only --}}
        <table class="header-table">
            <tr>
                <td style="text-align: left;">
                    <span class="brand-title">Pillai Ceramics</span>
                </td>
                <td style="text-align: right;">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Pillai Ceramics" class="favicon-logo">
                    @else
                        <span style="display:inline-block;width:28px;height:28px;line-height:28px;text-align:center;background:#0d6efd;color:#fff;font-weight:bold;border-radius:4px;font-size:13px;">PC</span>
                    @endif
                </td>
            </tr>
        </table>

        {{-- Spec Details --}}
        <table class="specs-table">
            <tr>
                <td>
                    <span class="spec-label">Size :</span>
                    <span class="spec-value">{{ $sizeText }}</span>
                </td>
                <td>
                    <span class="spec-label">Surface :</span>
                    <span class="spec-value">{{ $surfaceText }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="spec-label">Name :</span>
                    <span class="spec-value">{{ $nameText }}</span>
                </td>
                <td>
                    <span class="spec-label">Box :</span>
                    <span class="spec-value">{{ $boxText }}</span>
                </td>
            </tr>
        </table>

        {{-- Left: 1 Big Image | Right: Same Image x 4 --}}
        <table class="showcase-table">
            <tr>
                <td class="left-big-cell">
                    <div class="big-image-box">
                        @if($tileImgSrc)
                            <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                        @else
                            <div class="no-image-placeholder">No Tile Image</div>
                        @endif
                    </div>
                    <div class="caption-row">Single Tile View</div>
                </td>

                <td class="right-grid-cell">
                    <table class="four-grid-table">
                        <tr>
                            <td>
                                @if($tileImgSrc)
                                    <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                                @else
                                    <div style="height:153px;background:#f1f5f9;"></div>
                                @endif
                            </td>
                            <td>
                                @if($tileImgSrc)
                                    <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                                @else
                                    <div style="height:153px;background:#f1f5f9;"></div>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td>
                                @if($tileImgSrc)
                                    <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                                @else
                                    <div style="height:153px;background:#f1f5f9;"></div>
                                @endif
                            </td>
                            <td>
                                @if($tileImgSrc)
                                    <img src="{{ $tileImgSrc }}" alt="{{ $nameText }}">
                                @else
                                    <div style="height:153px;background:#f1f5f9;"></div>
                                @endif
                            </td>
                        </tr>
                    </table>
                    <div class="caption-row">4-Tile Joint Preview</div>
                </td>
            </tr>
        </table>
    </div>
@empty
    <p style="text-align:center; padding:40px; color:#64748b;">
        No active tile products found for the selected size ({{ $selectedSize->name }}).
    </p>
@endforelse

</body>
</html>