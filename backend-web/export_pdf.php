<?php
// export_pdf.php
// Dynamic Valuation & Low-Stock PDF Generator powered by Dompdf

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/php/data/ProductData.php';
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$filterCategory = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$items = ProductData::getAll([
    'category_id' => $filterCategory ?: null,
    'sort'        => 'low_stock_first'
]);

$generationTime = date('Y-m-d H:i:s');
$generatedBy = $currentUser['full_name'] . ' (' . ucfirst($currentUser['role']) . ')';

// Calculate Totals
$totalQty = 0;
$totalValuation = 0.0;
$lowStockCount = 0;

foreach ($items as $item) {
    $totalQty += (int)$item['quantity'];
    $totalValuation += (float)$item['unit_price'] * (int)$item['quantity'];
    if ((int)$item['quantity'] < (int)$item['min_stock_threshold']) {
        $lowStockCount++;
    }
}

// Encode local product thumbnails as Base64 Data URIs for reliable Dompdf embedding
function getImageBase64($relPath) {
    $abs = __DIR__ . '/' . ltrim($relPath ?: 'uploads/products/placeholder.png', '/');
    if (file_exists($abs) && is_file($abs)) {
        $type = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $data = file_get_contents($abs);
        return 'data:image/' . ($type === 'svg' ? 'svg+xml' : $type) . ';base64,' . base64_encode($data);
    }
    return '';
}

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory Valuation &amp; Low-Stock Report</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            color: #222;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #1b263b;
            padding-bottom: 10px;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        .system-title {
            font-size: 15pt;
            font-weight: bold;
            color: #1b263b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .system-sub {
            font-size: 9.5pt;
            color: #555;
            font-weight: bold;
        }
        .meta-text {
            font-size: 8.5pt;
            color: #666;
            text-align: right;
        }
        .summary-table {
            width: 100%;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .summary-table td {
            width: 25%;
            text-align: center;
            padding: 10px 8px;
            border-right: 1px solid #dee2e6;
        }
        .summary-table td:last-child {
            border-right: none;
        }
        .summary-label {
            display: block;
            font-size: 7.5pt;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .summary-val {
            font-size: 11.5pt;
            font-weight: bold;
            color: #1b263b;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 15px;
        }
        table.report-table th {
            background-color: #1b263b;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            padding: 7px 6px;
            text-align: left;
            border: 1px solid #1b263b;
        }
        table.report-table td {
            padding: 6px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        table.report-table tr.low-stock {
            background-color: #ffebee;
        }
        .thumb {
            width: 30px;
            height: 30px;
            border: 1px solid #ccc;
        }
        .badge-danger {
            background: #d32f2f;
            color: #ffffff;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7pt;
            font-weight: bold;
        }
        .badge-ok {
            background: #2e7d32;
            color: #ffffff;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7pt;
            font-weight: bold;
        }
        .total-footer td {
            background: #e9ecef;
            font-weight: bold;
            font-size: 9.5pt;
        }
    </style>
</head>
<body>

<table class="header-table">
    <tr>
        <td style="width: 62%;">
            <div class="system-title">Centro Escolar México Junior College</div>
            <div class="system-sub">Information Technology Department — Unified Inventory Management System</div>
            <div style="font-size: 8.5pt; color: #777; margin-top: 3px;">Official Valuation &amp; Stock Threshold Audit Report</div>
        </td>
        <td style="width: 38%;" class="meta-text">
            <div><strong>Generated:</strong> <?= htmlspecialchars($generationTime) ?></div>
            <div><strong>Generated By:</strong> <?= htmlspecialchars($generatedBy) ?></div>
            <div><strong>Catalog Scope:</strong> <?= $filterCategory ? 'Filtered by Category' : 'Complete Warehouse Inventory' ?></div>
        </td>
    </tr>
</table>

<table class="summary-table">
    <tr>
        <td>
            <span class="summary-label">Total SKUs Listed</span>
            <span class="summary-val"><?= count($items) ?></span>
        </td>
        <td>
            <span class="summary-label">Total Units in Stock</span>
            <span class="summary-val"><?= number_format($totalQty) ?></span>
        </td>
        <td>
            <span class="summary-label">Low-Stock Alerts</span>
            <span class="summary-val" style="color: #c62828;"><?= $lowStockCount ?> Critical Items</span>
        </td>
        <td>
            <span class="summary-label">Grand Total Valuation</span>
            <span class="summary-val">$<?= number_format($totalValuation, 2) ?></span>
        </td>
    </tr>
</table>

<table class="report-table">
    <thead>
        <tr>
            <th style="width: 36px; text-align: center;">Img</th>
            <th>SKU</th>
            <th>Product Name</th>
            <th>Category</th>
            <th style="text-align: right;">Unit Price</th>
            <th style="text-align: center;">Qty</th>
            <th style="text-align: center;">Min Safe</th>
            <th style="text-align: center;">Status</th>
            <th style="text-align: right;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $row):
            $isLow = ((int)$row['quantity'] < (int)$row['min_stock_threshold']);
            $subtotal = (float)$row['unit_price'] * (int)$row['quantity'];
            $base64Img = getImageBase64($row['image_path']);
        ?>
            <tr class="<?= $isLow ? 'low-stock' : '' ?>">
                <td style="text-align: center;">
                    <?php if ($base64Img): ?>
                        <img src="<?= $base64Img ?>" class="thumb" alt="">
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td><code><?= htmlspecialchars($row['sku']) ?></code></td>
                <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td style="text-align: right;">$<?= number_format($row['unit_price'], 2) ?></td>
                <td style="text-align: center; font-weight: bold;"><?= (int)$row['quantity'] ?></td>
                <td style="text-align: center;"><?= (int)$row['min_stock_threshold'] ?></td>
                <td style="text-align: center;">
                    <?php if ($isLow): ?>
                        <span class="badge-danger">LOW STOCK</span>
                    <?php else: ?>
                        <span class="badge-ok">OK</span>
                    <?php endif; ?>
                </td>
                <td style="text-align: right; font-weight: bold;">$<?= number_format($subtotal, 2) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr class="total-footer">
            <td colspan="5" style="text-align: right; padding: 8px;">GRAND TOTAL VALUATION:</td>
            <td style="text-align: center;"><?= number_format($totalQty) ?></td>
            <td colspan="2"></td>
            <td style="text-align: right; color: #1b263b;">$<?= number_format($totalValuation, 2) ?></td>
        </tr>
    </tfoot>
</table>

<div style="font-size: 8pt; color: #888; text-align: center; margin-top: 20px; border-top: 1px solid #ddd; padding-top: 8px;">
    Centro Escolar México Junior College &bull; Information Technology Department &bull; Semester 3 Examination Deliverable
</div>

</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = "Inventory_Valuation_Report_" . date('Y-m-d_His') . ".pdf";
$dompdf->stream($filename, ['Attachment' => false]);
