<?php

namespace Tests\Helpers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Http\UploadedFile;

class ExcelTestHelper
{
    /**
     * Buat file Excel untuk testing dengan data yang diberikan
     * 
     * @param array $headers Header kolom
     * @param array $data Array dari baris data
     * @param string $filename Nama file
     * @return UploadedFile
     */
    public static function createExcelFile($headers, $data, $filename = 'test.xlsx')
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $col = 1;
        foreach ($headers as $header) {
            $sheet->setCellValueByColumnAndRow($col, 1, $header);
            $col++;
        }
        
        // Set data
        $row = 2;
        foreach ($data as $rowData) {
            $col = 1;
            foreach ($rowData as $cellValue) {
                $sheet->setCellValueByColumnAndRow($col, $row, $cellValue);
                $col++;
            }
            $row++;
        }
        
        // Simpan ke temporary file
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.xlsx';
        $writer->save($tempFile);
        
        // Buat UploadedFile
        return new UploadedFile(
            $tempFile,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
    
    /**
     * Buat sample data transaksi untuk testing
     * 
     * @return array
     */
    public static function getSampleTransactionData()
    {
        return [
            [
                'headers' => ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
                'data' => [
                    ['01/06/2024', 'Catering Premium', 'Wedding', 'Nasi Gudeg, Ayam Bakar', '100', '20000', '2000000'],
                    ['02/06/2024', 'Snack Box', 'Meeting', 'Roti, Kue', '50', '15000', '750000'],
                    ['03/06/2024', 'Prasmanan', 'Ulang Tahun', 'Nasi Tumpeng', '75', '25000', '1875000']
                ]
            ]
        ];
    }
}