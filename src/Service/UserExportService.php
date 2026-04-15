<?php

namespace App\Service;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class UserExportService
{
    private string $filesDir;

    public function __construct(string $projectDir)
    {
        $this->filesDir = $projectDir . '/files';
    }

    public function exportToExcel(array $data, ?string $customName = null): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report');

        $headers = ['ID', 'Email', 'Total Orders', 'Total', 'Avg', 'Category'];
        $sheet->fromArray([$headers], null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $rowIndex = 2;
        foreach ($data as $item) {
            $totalAmount = (float)$item['totalAmount'];
            
            if ($totalAmount > 5000) {
                $category = 'VIP';
            } elseif ($totalAmount > 1000) {
                $category = 'Regular';
            } else {
                $category = 'Low';
            }

            $sheet->setCellValue('A' . $rowIndex, $item['userId']);
            $sheet->setCellValue('B' . $rowIndex, $item['userEmail']);
            $sheet->setCellValue('C' . $rowIndex, $item['totalOrders']);
            $sheet->setCellValue('D' . $rowIndex, number_format($totalAmount, 2, '.', ''));
            $sheet->setCellValue('E' . $rowIndex, number_format((float)$item['avgAmount'], 2, '.', ''));
            $sheet->setCellValue('F' . $rowIndex, $category);
            
            $rowIndex++;
        }

        foreach (range('A', 'F') as $colID) {
            $sheet->getColumnDimension($colID)->setAutoSize(true);
        }

        $dateFolder = date('Y-m-d');
        $targetDir = $this->filesDir . '/' . $dateFolder;
        
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        if ($customName) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $customName);
            $fileName = ($safeName ?: 'export') . '.xlsx';
        } else {
            $fileName = bin2hex(random_bytes(8)) . '.xlsx';
        }

        $fullPath = $targetDir . '/' . $fileName;

        $writer = new Xlsx($spreadsheet);
        $writer->save($fullPath);
        
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return 'files/' . $dateFolder . '/' . $fileName;
    }
}