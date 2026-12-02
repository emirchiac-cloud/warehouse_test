<?php
// export_excel.php
// Dynamic Excel (.xlsx) Spreadsheet Export powered by PhpSpreadsheet with Native Formulas

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/php/data/ProductData.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$filterCategory = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$products = ProductData::getAll([
    'category_id' => $filterCategory ?: null,
    'sort'        => 'name'
]);

$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setCreator($currentUser['full_name'])
    ->setTitle('Unified Inventory Valuation & Stock Threshold Audit Report')
    ->setCompany('Centro Escolar México Junior College');

$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Inventory Valuation');

// Title & Metadata Header Rows
$sheet->mergeCells('A1:H1');
$sheet->setCellValue('A1', 'Centro Escolar México Junior College - IT Department');
$sheet->getStyle('A1')->applyFromArray([
    'font' => ['name' => 'Calibri', 'size' => 16, 'bold' => true, 'color' => ['rgb' => '1B263B']],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER]
]);
$sheet->getRowDimension(1)->setRowHeight(26);

$sheet->mergeCells('A2:H2');
$sheet->setCellValue('A2', 'Unified Inventory Valuation & Stock Threshold Audit Report');
$sheet->getStyle('A2')->applyFromArray([
    'font' => ['name' => 'Calibri', 'size' => 11, 'italic' => true, 'color' => ['rgb' => '495057']]
]);
$sheet->getRowDimension(2)->setRowHeight(20);

$sheet->mergeCells('A3:H3');
$sheet->setCellValue('A3', 'Generated: ' . date('Y-m-d H:i:s') . ' by ' . $currentUser['full_name']);
$sheet->getStyle('A3')->applyFromArray([
    'font' => ['name' => 'Calibri', 'size' => 10, 'italic' => true, 'color' => ['rgb' => '6C757D']]
]);
$sheet->getRowDimension(3)->setRowHeight(18);

// Table Header Row (Row 5)
$headers = ['SKU', 'Product Name', 'Category', 'Unit Price', 'Quantity', 'Min Threshold', 'Status', 'Total Value'];
$sheet->fromArray($headers, null, 'A5');
$sheet->getStyle('A5:H5')->applyFromArray([
    'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B263B']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0D1B2A']],
        'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '0D1B2A']]
    ]
]);
$sheet->getRowDimension(5)->setRowHeight(24);

// Product Data Rows (Starting at Row 6)
$startRow = 6;
$currentRow = $startRow;

foreach ($products as $p) {
    $isLow = ((int)$p['quantity'] < (int)$p['min_stock_threshold']);
    $status = $isLow ? 'LOW STOCK' : 'OK';

    $sheet->setCellValue("A{$currentRow}", $p['sku']);
    $sheet->setCellValue("B{$currentRow}", $p['name']);
    $sheet->setCellValue("C{$currentRow}", $p['category_name']);
    $sheet->setCellValue("D{$currentRow}", (float)$p['unit_price']);
    $sheet->setCellValue("E{$currentRow}", (int)$p['quantity']);
    $sheet->setCellValue("F{$currentRow}", (int)$p['min_stock_threshold']);
    $sheet->setCellValue("G{$currentRow}", $status);
    $sheet->setCellValue("H{$currentRow}", "=D{$currentRow}*E{$currentRow}");

    $sheet->getStyle("A{$currentRow}:H{$currentRow}")->applyFromArray([
        'font' => ['name' => 'Calibri', 'size' => 11],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        'borders' => [
            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DEE2E6']]
        ]
    ]);

    $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("E{$currentRow}:F{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("D{$currentRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
    $sheet->getStyle("H{$currentRow}")->getNumberFormat()->setFormatCode('$#,##0.00');

    if ($isLow) {
        $sheet->getStyle("G{$currentRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'C62828']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFEBEE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
    } else {
        $sheet->getStyle("G{$currentRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '2E7D32']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F5E9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
    }

    $sheet->getRowDimension($currentRow)->setRowHeight(21);
    $currentRow++;
}

$lastDataRow = max($startRow, $currentRow - 1);
$footerRow = $currentRow;

// Grand Total Footer Row with Native SUM Formulas
$sheet->mergeCells("A{$footerRow}:D{$footerRow}");
$sheet->setCellValue("A{$footerRow}", 'GRAND TOTALS:');
$sheet->setCellValue("E{$footerRow}", count($products) > 0 ? "=SUM(E{$startRow}:E{$lastDataRow})" : 0);
$sheet->mergeCells("F{$footerRow}:G{$footerRow}");
$sheet->setCellValue("H{$footerRow}", count($products) > 0 ? "=SUM(H{$startRow}:H{$lastDataRow})" : 0);

$sheet->getStyle("A{$footerRow}:H{$footerRow}")->applyFromArray([
    'font' => ['name' => 'Calibri', 'size' => 11, 'bold' => true, 'color' => ['rgb' => '1B263B']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '1B263B']],
        'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '1B263B']]
    ]
]);
$sheet->getStyle("A{$footerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->getStyle("E{$footerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("H{$footerRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
$sheet->getRowDimension($footerRow)->setRowHeight(24);

// Auto-size columns
foreach (range('A', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = "Inventory_Valuation_Report_" . date('Y-m-d_His') . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
