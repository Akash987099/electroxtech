<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Print Product Barcodes</title>
    <style>
        body { margin: 20px; font-family: Arial, sans-serif; }
        .barcodes { display: flex; flex-wrap: wrap; gap: 16px; }
        .barcode-box { width: 180px; padding: 10px; text-align: center; border: 1px solid #ddd; break-inside: avoid; }
        .barcode-box img { max-width: 100%; height: auto; }
        @media print { .barcode-box { border-color: transparent; } }
    </style>
</head>
<body onload="window.print()">
    <div class="barcodes">
        @foreach ($products as $product)
            <div class="barcode-box">
                <img src="{{ $product->barcode_base }}" alt="Barcode for {{ $product->sku_product_id }}">
            </div>
        @endforeach
    </div>
</body>
</html>
