<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ExcelService
{
    /**
     * Buat file xlsx dari header + baris data lalu kirim sebagai download.
     */
    public function download(string $filename, array $headers, array $rows, string $sheetTitle = 'Data', array $notes = []): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        $rowStart = 1;
        foreach ($notes as $note) {
            $sheet->setCellValue([1, $rowStart], $note);
            $sheet->getStyle([1, $rowStart])->getFont()->setItalic(true)->getColor()->setRGB('555555');
            $rowStart++;
        }
        if ($notes) {
            $rowStart++;
        }

        foreach (array_values($headers) as $i => $h) {
            $sheet->setCellValue([$i + 1, $rowStart], $h);
        }
        $lastCol = max(1, count($headers));
        $headerRange = [1, $rowStart, $lastCol, $rowStart];
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('3F7D5A');

        $r = $rowStart + 1;
        foreach ($rows as $row) {
            foreach (array_values($row) as $i => $val) {
                $sheet->setCellValueExplicit(
                    [$i + 1, $r],
                    $val,
                    is_numeric($val) && ! (is_string($val) && preg_match('/^0\d+/', $val)) && strlen((string) $val) < 12
                        ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC
                        : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }
            $r++;
        }

        for ($i = 1; $i <= $lastCol; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Baca file Excel/CSV menjadi array asosiatif berdasarkan baris header.
     * Header dinormalisasi: huruf kecil, spasi -> underscore.
     * Baris catatan sebelum header (yang tidak memuat kolom wajib) dilewati.
     */
    public function read(UploadedFile $file, array $requiredColumns): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        $headerIndex = null;
        $headers = [];
        foreach ($rows as $idx => $row) {
            $norm = array_map(fn ($h) => str_replace(' ', '_', strtolower(trim((string) $h))), $row);
            if (empty(array_diff($requiredColumns, $norm))) {
                $headerIndex = $idx;
                $headers = $norm;
                break;
            }
        }

        if ($headerIndex === null) {
            throw new \RuntimeException('Format kolom tidak sesuai. Kolom wajib: ' . implode(', ', $requiredColumns));
        }

        $data = [];
        foreach (array_slice($rows, $headerIndex + 1) as $row) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $item = [];
            foreach ($headers as $i => $h) {
                if ($h !== '') {
                    $item[$h] = isset($row[$i]) ? trim((string) $row[$i]) : '';
                }
            }
            $data[] = $item;
        }

        return $data;
    }

    /**
     * Baca file Excel/CSV sekaligus mengekstrak gambar yang disematkan di dalam sel/kolom
     * (mendukung floating drawing Excel/LibreOffice/Sheets, Excel 365 Place-in-Cell, dan WPS DISPIMG).
     *
     * Setiap item pada hasil berisi key tambahan `_images` berupa:
     * ['nama_kolom_header' => ['bytes' => string, 'ext' => string]]
     */
    public function readWithImages(UploadedFile $file, array $requiredColumns): array
    {
        $path = $file->getRealPath();
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        $headerIndex = null;
        $headers = [];
        foreach ($rows as $idx => $row) {
            $norm = array_map(fn ($h) => str_replace(' ', '_', strtolower(trim((string) $h))), $row);
            if (empty(array_diff($requiredColumns, $norm))) {
                $headerIndex = $idx;
                $headers = $norm;
                break;
            }
        }

        if ($headerIndex === null) {
            throw new \RuntimeException('Format kolom tidak sesuai. Kolom wajib: ' . implode(', ', $requiredColumns));
        }

        // Kumpulkan seluruh gambar tersemat keyed by [excelRow1Based][colIdx0Based]
        $imagesByCell = $this->extractEmbeddedImages($path, $sheet);

        // Hitung baris maksimum yang memiliki teks maupun gambar
        $maxRowIdx = count($rows) - 1;
        foreach (array_keys($imagesByCell) as $excelRow1) {
            $zeroIdx = $excelRow1 - 1;
            if ($zeroIdx > $maxRowIdx) {
                $maxRowIdx = $zeroIdx;
            }
        }

        $data = [];
        for ($rIdx = $headerIndex + 1; $rIdx <= $maxRowIdx; $rIdx++) {
            $row = $rows[$rIdx] ?? [];
            $excelRow1 = $rIdx + 1;
            $cellImages = $imagesByCell[$excelRow1] ?? [];

            $hasText = count(array_filter($row, fn ($v) => trim((string) $v) !== '')) > 0;
            if (! $hasText && empty($cellImages)) {
                continue;
            }

            $item = [];
            foreach ($headers as $i => $h) {
                if ($h !== '') {
                    $item[$h] = isset($row[$i]) ? trim((string) $row[$i]) : '';
                }
            }

            $mappedImages = [];
            foreach ($cellImages as $colIdx => $imgData) {
                $colName = $headers[$colIdx] ?? '';
                if ($colName !== '' && ! isset($mappedImages[$colName])) {
                    $mappedImages[$colName] = $imgData;
                }
            }

            if (! empty($mappedImages)) {
                $item['_images'] = $mappedImages;
            }
            $item['_excel_row'] = $excelRow1;

            $data[] = $item;
        }

        return $data;
    }

    /**
     * Ekstrak gambar tersemat dari:
     * 1. PhpSpreadsheet Drawing / MemoryDrawing (floating over cells)
     * 2. Excel 365 Place-in-Cell (xl/richData/)
     * 3. WPS Office DISPIMG (xl/cellimages.xml)
     *
     * @return array<int, array<int, array{bytes: string, ext: string}>>
     */
    private function extractEmbeddedImages(string $filePath, $sheet): array
    {
        $result = [];

        // 1. Floating drawings (standar Excel / LibreOffice / Google Sheets)
        foreach ($sheet->getDrawingCollection() as $drawing) {
            try {
                $coord = $drawing->getCoordinates();
                if (! $coord) {
                    continue;
                }
                [$colLetters, $rowNum] = Coordinate::coordinateFromString($coord);
                $colIdx = Coordinate::columnIndexFromString($colLetters) - 1;
                $row1 = (int) $rowNum;

                $imgData = $this->readDrawingBytes($drawing);
                if ($imgData && ! isset($result[$row1][$colIdx])) {
                    $result[$row1][$colIdx] = $imgData;
                }
            } catch (\Throwable) {
                // Lewati drawing rusak tanpa menggagalkan import baris lain
            }
        }

        // 2 & 3. Fallback ZIP untuk Excel 365 Place-in-Cell & WPS Office DISPIMG
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($filePath) === true) {
                try {
                    $this->extractRichDataImages($zip, $sheet->toArray(null, true, true, false), $result);
                    $this->extractWpsCellImages($zip, $result);
                } finally {
                    $zip->close();
                }
            }
        }

        return $result;
    }

    /** @return array{bytes: string, ext: string}|null */
    private function readDrawingBytes($drawing): ?array
    {
        if ($drawing instanceof MemoryDrawing) {
            $resource = $drawing->getImageResource();
            if (! $resource) {
                return null;
            }
            ob_start();
            $mime = $drawing->getMimeType();
            if ($mime === MemoryDrawing::MIMETYPE_JPEG) {
                imagejpeg($resource, null, 90);
                $ext = 'jpg';
            } elseif ($mime === MemoryDrawing::MIMETYPE_GIF) {
                imagegif($resource);
                $ext = 'gif';
            } else {
                imagepng($resource);
                $ext = 'png';
            }
            $bytes = ob_get_clean();

            return is_string($bytes) && $bytes !== '' ? ['bytes' => $bytes, 'ext' => $ext] : null;
        }

        if ($drawing instanceof Drawing) {
            $src = $drawing->getPath();
            if (! $src) {
                return null;
            }

            // PhpSpreadsheet menyimpan drawing dari .xlsx sebagai path "zip://file.xlsx#xl/media/image1.png"
            $bytes = null;
            if (str_starts_with($src, 'zip://')) {
                $parts = explode('#', substr($src, 6), 2);
                if (count($parts) === 2 && class_exists(ZipArchive::class)) {
                    $zip = new ZipArchive;
                    if ($zip->open($parts[0]) === true) {
                        $bytes = $zip->getFromName($parts[1]);
                        $zip->close();
                    }
                }
            } elseif (is_file($src) && is_readable($src)) {
                $bytes = @file_get_contents($src);
            }

            if (! is_string($bytes) || $bytes === '') {
                return null;
            }

            $ext = strtolower($drawing->getExtension() ?: pathinfo($src, PATHINFO_EXTENSION) ?: 'png');

            return $this->validateImageBytes($bytes, $ext);
        }

        return null;
    }

    /** Fallback Excel 365 "Place in Cell" (xl/richData/rdrichvalue.xml + vm="..."). */
    private function extractRichDataImages(ZipArchive $zip, array $rows, array &$result): void
    {
        $rvXml = $zip->getFromName('xl/richData/rdrichvalue.xml');
        $rvRelXml = $zip->getFromName('xl/richData/richValueRel.xml');
        $rvRelRels = $zip->getFromName('xl/richData/_rels/richValueRel.xml.rels');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        if (! $rvXml || ! $rvRelXml || ! $rvRelRels || ! $sheetXml) {
            return;
        }

        // Map rId -> target media path (e.g. "../media/image1.png" -> "xl/media/image1.png")
        $rIdToMedia = [];
        $relsDoc = @simplexml_load_string($rvRelRels);
        if ($relsDoc) {
            foreach ($relsDoc->Relationship as $rel) {
                $id = (string) $rel['Id'];
                $target = (string) $rel['Target'];
                $resolved = ltrim(preg_replace('#^(\.\./)+#', '', $target), '/');
                if (! str_starts_with($resolved, 'xl/')) {
                    $resolved = 'xl/' . $resolved;
                }
                $rIdToMedia[$id] = $resolved;
            }
        }

        // Map richValueRel index (0-based) -> media path
        $relIndexToMedia = [];
        $relDoc = @simplexml_load_string($rvRelXml);
        if ($relDoc) {
            $ns = $relDoc->getNamespaces(true);
            $rNs = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $i = 0;
            foreach ($relDoc->children() as $relNode) {
                $rId = (string) $relNode->attributes($rNs)['id'];
                if ($rId && isset($rIdToMedia[$rId])) {
                    $relIndexToMedia[$i] = $rIdToMedia[$rId];
                }
                $i++;
            }
        }

        // Map richValue index (0-based) -> media path (first <v> holds LocalImageIdentifier index)
        $rvIndexToMedia = [];
        $rvDoc = @simplexml_load_string($rvXml);
        if ($rvDoc) {
            $i = 0;
            foreach ($rvDoc->children() as $rv) {
                $firstVal = null;
                foreach ($rv->children() as $v) {
                    $firstVal = (string) $v;
                    break;
                }
                if ($firstVal !== null && ctype_digit($firstVal) && isset($relIndexToMedia[(int) $firstVal])) {
                    $rvIndexToMedia[$i] = $relIndexToMedia[(int) $firstVal];
                }
                $i++;
            }
        }

        // Map metadata vm (1-based) -> richValue index via xl/metadata.xml bila ada
        $vmToRvIndex = [];
        $metaXml = $zip->getFromName('xl/metadata.xml');
        if ($metaXml) {
            $metaDoc = @simplexml_load_string($metaXml);
            if ($metaDoc && isset($metaDoc->valueMetadata->bk)) {
                $vmNum = 1;
                foreach ($metaDoc->valueMetadata->bk as $bk) {
                    $rc = $bk->rc ?? null;
                    if ($rc && isset($rc['v'])) {
                        $vmToRvIndex[$vmNum] = (int) $rc['v'];
                    }
                    $vmNum++;
                }
            }
        }

        // Scan sheet1.xml cells with vm="..."
        $sheetDoc = @simplexml_load_string($sheetXml);
        if (! $sheetDoc || ! isset($sheetDoc->sheetData->row)) {
            return;
        }

        foreach ($sheetDoc->sheetData->row as $rowNode) {
            foreach ($rowNode->c as $cellNode) {
                $vmAttr = (string) ($cellNode['vm'] ?? '');
                if ($vmAttr === '' || ! ctype_digit($vmAttr)) {
                    continue;
                }
                $vm = (int) $vmAttr;
                $rvIdx = $vmToRvIndex[$vm] ?? ($vm - 1);
                $mediaPath = $rvIndexToMedia[$rvIdx] ?? null;
                if (! $mediaPath) {
                    continue;
                }
                $bytes = $zip->getFromName($mediaPath);
                if (! is_string($bytes) || $bytes === '') {
                    continue;
                }
                $coord = (string) ($cellNode['r'] ?? '');
                if ($coord === '') {
                    continue;
                }
                [$colLetters, $rowNum] = Coordinate::coordinateFromString($coord);
                $colIdx = Coordinate::columnIndexFromString($colLetters) - 1;
                $row1 = (int) $rowNum;

                if (! isset($result[$row1][$colIdx])) {
                    $validated = $this->validateImageBytes($bytes, strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION)));
                    if ($validated) {
                        $result[$row1][$colIdx] = $validated;
                    }
                }
            }
        }
    }

    /** Fallback WPS Office cell image (xl/cellimages.xml + DISPIMG("ID_...",1)). */
    private function extractWpsCellImages(ZipArchive $zip, array &$result): void
    {
        $cellImgXml = $zip->getFromName('xl/cellimages.xml');
        $cellImgRels = $zip->getFromName('xl/_rels/cellimages.xml.rels');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        if (! $cellImgXml || ! $cellImgRels || ! $sheetXml) {
            return;
        }

        $rIdToMedia = [];
        $relsDoc = @simplexml_load_string($cellImgRels);
        if ($relsDoc) {
            foreach ($relsDoc->Relationship as $rel) {
                $target = ltrim(preg_replace('#^(\.\./)+#', '', (string) $rel['Target']), '/');
                if (! str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . $target;
                }
                $rIdToMedia[(string) $rel['Id']] = $target;
            }
        }

        $imgIdToMedia = [];
        if (preg_match_all('/name="(ID_[A-Za-z0-9_]+)".*?r:embed="(rId\d+)"/s', $cellImgXml, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                if (isset($rIdToMedia[$m[2]])) {
                    $imgIdToMedia[$m[1]] = $rIdToMedia[$m[2]];
                }
            }
        }
        if (empty($imgIdToMedia)) {
            return;
        }

        $sheetDoc = @simplexml_load_string($sheetXml);
        if (! $sheetDoc || ! isset($sheetDoc->sheetData->row)) {
            return;
        }

        foreach ($sheetDoc->sheetData->row as $rowNode) {
            foreach ($rowNode->c as $cellNode) {
                $formula = (string) ($cellNode->f ?? '');
                if (! preg_match('/DISPIMG\("?(ID_[A-Za-z0-9_]+)"?/i', $formula, $fm)) {
                    continue;
                }
                $mediaPath = $imgIdToMedia[$fm[1]] ?? null;
                if (! $mediaPath) {
                    continue;
                }
                $bytes = $zip->getFromName($mediaPath);
                if (! is_string($bytes) || $bytes === '') {
                    continue;
                }
                $coord = (string) ($cellNode['r'] ?? '');
                if ($coord === '') {
                    continue;
                }
                [$colLetters, $rowNum] = Coordinate::coordinateFromString($coord);
                $colIdx = Coordinate::columnIndexFromString($colLetters) - 1;
                $row1 = (int) $rowNum;

                if (! isset($result[$row1][$colIdx])) {
                    $validated = $this->validateImageBytes($bytes, strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION)));
                    if ($validated) {
                        $result[$row1][$colIdx] = $validated;
                    }
                }
            }
        }
    }

    /** Validasi bahwa bytes benar-benar gambar (jpg/png/gif/webp) dan <= 4 MB. */
    private function validateImageBytes(string $bytes, string $fallbackExt = 'png'): ?array
    {
        if (strlen($bytes) > 4 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        if (! $info || empty($info['mime'])) {
            return null;
        }

        $ext = match ($info['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => null,
        };

        return $ext ? ['bytes' => $bytes, 'ext' => $ext] : null;
    }
}
