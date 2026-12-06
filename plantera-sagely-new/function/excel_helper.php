<?php
/**
 * ============================================================
 *  PLANTERA SAGELY — Helper Import Excel/CSV & Export Excel
 *  Pure PHP Native (tanpa library eksternal / Composer).
 *  Mendukung .xlsx (OOXML via ZipArchive), .xls (XML/HTML), & .csv
 * ============================================================
 */

/** Bersihkan string agar aman untuk XML Excel */
function excel_xml_escape(string $text): string
{
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);
    if ($clean === null) {
        $clean = $text;
    }
    return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/** Konversi indeks kolom 0-based ke huruf Excel (0 -> A, 26 -> AA) */
function excel_col_letter(int $index): string
{
    $letter = '';
    $n = $index + 1;
    while ($n > 0) {
        $rem = ($n - 1) % 26;
        $letter = chr(65 + $rem) . $letter;
        $n = intdiv($n - 1, 26);
    }
    return $letter;
}

/** Konversi huruf kolom Excel ke indeks 0-based (A -> 0, AA -> 26) */
function excel_col_index(string $letters): int
{
    $letters = strtoupper(preg_replace('/[^A-Z]/', '', $letters));
    $idx = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $idx = $idx * 26 + (ord($letters[$i]) - 64);
    }
    return max(0, $idx - 1);
}

/**
 * Ekspor data ke file Excel (.xlsx) menggunakan ZipArchive + OOXML.
 * Jika ekstensi ZipArchive tidak tersedia, otomatis fallback ke Excel XML (.xls).
 */
function excel_output_xlsx(string $filenameBase, array $headers, array $rows, string $sheetTitle = 'Data'): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $safeTitle = preg_replace('/[:\\\\\/?*\[\]]/', '', $sheetTitle) ?: 'Data';
    $safeTitle = mb_substr($safeTitle, 0, 31);

    if (!class_exists('ZipArchive')) {
        excel_output_spreadsheetml($filenameBase . '.xls', $headers, $rows, $safeTitle);
        return;
    }

    $colCount = count($headers);
    $widths = array_fill(0, max(1, $colCount), 14);
    foreach ($headers as $cIdx => $h) {
        $widths[$cIdx] = max($widths[$cIdx], min(42, mb_strlen((string) $h) + 4));
    }
    foreach ($rows as $row) {
        foreach (array_values($row) as $cIdx => $val) {
            if (isset($widths[$cIdx])) {
                $widths[$cIdx] = max($widths[$cIdx], min(45, mb_strlen((string) $val) + 3));
            }
        }
    }

    $colsXml = '<cols>';
    foreach ($widths as $cIdx => $w) {
        $colNum = $cIdx + 1;
        $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
    }
    $colsXml .= '</cols>';

    $sheetDataXml = '<sheetData>';
    // Baris header (row 1, style s="1")
    $sheetDataXml .= '<row r="1" ht="24" customHeight="1">';
    foreach (array_values($headers) as $cIdx => $h) {
        $ref = excel_col_letter($cIdx) . '1';
        $sheetDataXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . excel_xml_escape((string) $h) . '</t></is></c>';
    }
    $sheetDataXml .= '</row>';

    // Baris data
    $rNum = 2;
    foreach ($rows as $row) {
        $sheetDataXml .= '<row r="' . $rNum . '">';
        $vals = array_values($row);
        for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
            $ref = excel_col_letter($cIdx) . $rNum;
            $val = isset($vals[$cIdx]) ? (string) $vals[$cIdx] : '';
            $sheetDataXml .= '<c r="' . $ref . '" t="inlineStr" s="0"><is><t xml:space="preserve">' . excel_xml_escape($val) . '</t></is></c>';
        }
        $sheetDataXml .= '</row>';
        $rNum++;
    }
    $sheetDataXml .= '</sheetData>';

    $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . $colsXml
        . $sheetDataXml
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2">'
        . '<font><sz val="11"/><name val="Calibri"/><color rgb="FF262F1F"/></font>'
        . '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF2E4021"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEDF1E3"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border>'
        . '<left style="thin"><color rgb="FFD6D2C4"/></left>'
        . '<right style="thin"><color rgb="FFD6D2C4"/></right>'
        . '<top style="thin"><color rgb="FFD6D2C4"/></top>'
        . '<bottom style="thin"><color rgb="FFD6D2C4"/></bottom>'
        . '</border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . excel_xml_escape($safeTitle) . '" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $tmpFile = tempnam(sys_get_temp_dir(), 'ps_xlsx_');
    @unlink($tmpFile);
    $tmpFile .= '.xlsx';
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmpFile);
        excel_output_spreadsheetml($filenameBase . '.xls', $headers, $rows, $safeTitle);
        return;
    }

    $zip->addFromString('[Content_Types].xml', $contentTypesXml);
    $zip->addFromString('_rels/.rels', $relsXml);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
    $zip->close();

    $safeFilename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filenameBase) . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
    header('Content-Length: ' . filesize($tmpFile));
    header('Cache-Control: max-age=0');
    readfile($tmpFile);
    @unlink($tmpFile);
    exit;
}

/** Fallback Excel SpreadsheetML 2003 (.xls) jika ZipArchive tidak aktif */
function excel_output_spreadsheetml(string $filename, array $headers, array $rows, string $sheetTitle = 'Data'): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $safeFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
    header('Cache-Control: max-age=0');

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
    echo '<Styles><Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#EDF1E3" ss:Pattern="Solid"/></Style></Styles>';
    echo '<Worksheet ss:Name="' . excel_xml_escape($sheetTitle) . '"><Table>';

    echo '<Row>';
    foreach ($headers as $h) {
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . excel_xml_escape((string) $h) . '</Data></Cell>';
    }
    echo '</Row>';

    foreach ($rows as $row) {
        echo '<Row>';
        foreach ($row as $val) {
            echo '<Cell><Data ss:Type="String">' . excel_xml_escape((string) $val) . '</Data></Cell>';
        }
        echo '</Row>';
    }

    echo '</Table></Worksheet></Workbook>';
    exit;
}

/** Ekspor data / template ke CSV (UTF-8 BOM agar terbaca rapi di Excel) */
function excel_output_csv(string $filenameBase, array $headers, array $rows): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $safeFilename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filenameBase) . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
    header('Cache-Control: max-age=0');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, array_values($row));
    }
    fclose($out);
    exit;
}

/**
 * Parsing file upload (.xlsx, .csv, atau .xls XML/HTML).
 * Mengembalikan ['ok' => bool, 'error' => string, 'rows' => array<int, array<int, string>>]
 */
function excel_parse_raw_rows(string $tmpPath, string $originalName): array
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['xlsx', 'csv', 'xls'], true)) {
        return ['ok' => false, 'error' => 'Format file harus .xlsx, .csv, atau .xls.', 'rows' => []];
    }

    if ($ext === 'csv') {
        $rawContent = file_get_contents($tmpPath);
        if ($rawContent === false || trim($rawContent) === '') {
            return ['ok' => false, 'error' => 'File CSV kosong.', 'rows' => []];
        }
        if (str_starts_with($rawContent, "\xEF\xBB\xBF")) {
            $rawContent = substr($rawContent, 3);
        }
        $lines = preg_split('/\r\n|\r|\n/', $rawContent);
        $firstLine = $lines[0] ?? '';
        $commaCount = substr_count($firstLine, ',');
        $semiCount  = substr_count($firstLine, ';');
        $tabCount   = substr_count($firstLine, "\t");
        $delim = ',';
        if ($semiCount > $commaCount && $semiCount >= $tabCount) {
            $delim = ';';
        } elseif ($tabCount > $commaCount && $tabCount > $semiCount) {
            $delim = "\t";
        }

        $fp = fopen('php://memory', 'r+');
        fwrite($fp, $rawContent);
        rewind($fp);
        $rows = [];
        while (($data = fgetcsv($fp, 0, $delim)) !== false) {
            $rows[] = array_map(fn($v) => trim((string) $v), $data);
        }
        fclose($fp);
        return ['ok' => true, 'error' => '', 'rows' => $rows];
    }

    if ($ext === 'xls') {
        $content = file_get_contents($tmpPath);
        if ($content === false) {
            return ['ok' => false, 'error' => 'Gagal membaca file.', 'rows' => []];
        }
        if (stripos($content, '<Workbook') !== false) {
            $xml = @simplexml_load_string($content);
            if ($xml === false) {
                return ['ok' => false, 'error' => 'File XML Excel tidak valid.', 'rows' => []];
            }
            $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            $rows = [];
            foreach ($xml->xpath('//ss:Worksheet[1]//ss:Table/ss:Row') ?: [] as $rowNode) {
                $r = [];
                $colIdx = 0;
                foreach ($rowNode->children('urn:schemas-microsoft-com:office:spreadsheet') as $cell) {
                    $attrs = $cell->attributes('urn:schemas-microsoft-com:office:spreadsheet');
                    if (isset($attrs['Index'])) {
                        $targetIdx = max(0, ((int) $attrs['Index']) - 1);
                        while ($colIdx < $targetIdx) {
                            $r[] = '';
                            $colIdx++;
                        }
                    }
                    $dataNode = $cell->Data;
                    $r[] = $dataNode ? trim((string) $dataNode) : '';
                    $colIdx++;
                }
                $rows[] = $r;
            }
            return ['ok' => true, 'error' => '', 'rows' => $rows];
        }
        if (stripos($content, '<table') !== false) {
            $dom = new DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="UTF-8">' . $content);
            libxml_clear_errors();
            $rows = [];
            foreach ($dom->getElementsByTagName('tr') as $tr) {
                $r = [];
                foreach ($tr->childNodes as $cell) {
                    if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                        $r[] = trim($cell->textContent);
                    }
                }
                if ($r) {
                    $rows[] = $r;
                }
            }
            return ['ok' => true, 'error' => '', 'rows' => $rows];
        }
        return ['ok' => false, 'error' => 'Format .xls biner lama belum didukung. Silakan simpan sebagai .xlsx atau .csv di Excel.', 'rows' => []];
    }

    // Parse .xlsx
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'error' => 'Ekstensi PHP ZipArchive tidak aktif di server untuk membaca file .xlsx. Gunakan file .csv atau aktifkan php_zip.', 'rows' => []];
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpPath) !== true) {
        return ['ok' => false, 'error' => 'File .xlsx rusak atau tidak dapat dibuka.', 'rows' => []];
    }

    // Shared strings
    $sharedStrings = [];
    $ssXmlStr = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXmlStr !== false) {
        $ssXml = @simplexml_load_string($ssXmlStr);
        if ($ssXml !== false) {
            foreach ($ssXml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } else {
                    $text = '';
                    foreach ($si->r as $run) {
                        $text .= (string) $run->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }
    }

    // Temukan worksheet pertama
    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wbStr = $zip->getFromName('xl/workbook.xml');
    $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($wbStr !== false && $relsStr !== false) {
        $wbXml = @simplexml_load_string($wbStr);
        $relsXml = @simplexml_load_string($relsStr);
        if ($wbXml !== false && $relsXml !== false) {
            $wbNs = $wbXml->getNamespaces(true);
            $rNs  = $wbNs['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $firstSheet = $wbXml->sheets->sheet[0] ?? null;
            if ($firstSheet) {
                $rid = (string) ($firstSheet->attributes($rNs)['id'] ?? '');
                foreach ($relsXml->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');
                        if (!str_starts_with($target, 'xl/')) {
                            $target = 'xl/' . $target;
                        }
                        $sheetPath = $target;
                        break;
                    }
                }
            }
        }
    }

    $sheetXmlStr = $zip->getFromName($sheetPath);
    $zip->close();

    if ($sheetXmlStr === false) {
        return ['ok' => false, 'error' => 'Worksheet tidak ditemukan dalam file .xlsx.', 'rows' => []];
    }

    $sheetXml = @simplexml_load_string($sheetXmlStr);
    if ($sheetXml === false) {
        return ['ok' => false, 'error' => 'Isi worksheet .xlsx tidak valid.', 'rows' => []];
    }

    $rows = [];
    $sheetData = $sheetXml->sheetData ?? null;
    if (!$sheetData) {
        return ['ok' => false, 'error' => 'Data worksheet kosong.', 'rows' => []];
    }

    foreach ($sheetData->row as $rowNode) {
        $rowArr = [];
        $fallbackCol = 0;
        foreach ($rowNode->c as $cell) {
            $ref = (string) ($cell['r'] ?? '');
            if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                $colIdx = excel_col_index($m[1]);
            } else {
                $colIdx = $fallbackCol;
            }
            $fallbackCol = $colIdx + 1;

            while (count($rowArr) < $colIdx) {
                $rowArr[] = '';
            }

            $type = (string) ($cell['t'] ?? '');
            $val  = '';
            if ($type === 's') {
                $idx = (int) ($cell->v ?? -1);
                $val = $sharedStrings[$idx] ?? '';
            } elseif ($type === 'inlineStr') {
                if (isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                } elseif (isset($cell->is->r)) {
                    foreach ($cell->is->r as $run) {
                        $val .= (string) $run->t;
                    }
                }
            } elseif ($type === 'b') {
                $val = ((string) $cell->v) === '1' ? '1' : '0';
            } else {
                $val = isset($cell->v) ? (string) $cell->v : '';
            }

            $rowArr[$colIdx] = trim($val);
        }
        $rows[] = $rowArr;
    }

    return ['ok' => true, 'error' => '', 'rows' => $rows];
}

/**
 * Petakan baris mentah ke kolom terstruktur berdasarkan header row 1.
 * $fieldAliases: ['field_key' => ['alias1', 'alias2', ...]]
 */
function excel_map_uploaded_table(array $fileUpload, array $fieldAliases): array
{
    if (($fileUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Silakan pilih file Excel (.xlsx) atau CSV (.csv) terlebih dahulu.', 'rows' => []];
    }
    if (($fileUpload['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ukuran file maksimal 5 MB.', 'rows' => []];
    }

    $parsed = excel_parse_raw_rows($fileUpload['tmp_name'], $fileUpload['name'] ?? '');
    if (!$parsed['ok']) {
        return $parsed;
    }

    $rawRows = $parsed['rows'];
    if (count($rawRows) < 2) {
        return ['ok' => false, 'error' => 'File tidak berisi baris data (minimal header + 1 baris data).', 'rows' => []];
    }

    $headerRow = $rawRows[0];
    $colMap = []; // colIdx => fieldKey

    foreach ($headerRow as $cIdx => $rawHeader) {
        $norm = strtolower(trim(str_replace(['*', '(', ')'], '', $rawHeader)));
        $norm = preg_replace('/[\s\-]+/', '_', $norm);
        $norm = trim((string) $norm, '_');

        foreach ($fieldAliases as $fieldKey => $aliases) {
            if (in_array($norm, $aliases, true) && !in_array($fieldKey, $colMap, true)) {
                $colMap[$cIdx] = $fieldKey;
                break;
            }
        }
    }

    if (empty($colMap)) {
        return [
            'ok'    => false,
            'error' => 'Header kolom tidak dikenali. Gunakan template yang tersedia pada halaman ini.',
            'rows'  => [],
        ];
    }

    $mappedRows = [];
    $fieldKeys = array_keys($fieldAliases);
    for ($i = 1; $i < count($rawRows); $i++) {
        $raw = $rawRows[$i];
        $record = array_fill_keys($fieldKeys, '');
        $hasValue = false;

        foreach ($colMap as $cIdx => $fieldKey) {
            $val = isset($raw[$cIdx]) ? trim((string) $raw[$cIdx]) : '';
            $record[$fieldKey] = $val;
            if ($val !== '') {
                $hasValue = true;
            }
        }

        if (!$hasValue) {
            continue;
        }

        $mappedRows[] = [
            'row_num' => $i + 1,
            'data'    => $record,
        ];
    }

    if (empty($mappedRows)) {
        return ['ok' => false, 'error' => 'Tidak ada baris data yang terisi di dalam file.', 'rows' => []];
    }

    if (count($mappedRows) > 500) {
        return ['ok' => false, 'error' => 'Maksimal 500 baris dalam satu kali import.', 'rows' => []];
    }

    return ['ok' => true, 'error' => '', 'rows' => $mappedRows];
}

/** Normalisasi waktu (string "08:00", "8.30", atau pecahan desimal Excel 0.3333) -> "HH:MM:SS" */
function excel_parse_time(string $val): ?string
{
    $val = trim($val);
    if ($val === '') {
        return null;
    }

    if (is_numeric($val)) {
        $num = (float) $val;
        $frac = $num - floor($num);
        if ($frac >= 0 && $frac < 1 && ($num < 1 || $num > 25569)) {
            $totalSec = (int) round($frac * 86400);
            $h = intdiv($totalSec, 3600) % 24;
            $m = intdiv($totalSec % 3600, 60);
            $s = $totalSec % 60;
            return sprintf('%02d:%02d:%02d', $h, $m, $s);
        }
    }

    $norm = str_replace('.', ':', $val);
    if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $norm, $m)) {
        $h = (int) $m[1];
        $min = (int) $m[2];
        $s = isset($m[3]) ? (int) $m[3] : 0;
        if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59 && $s >= 0 && $s <= 59) {
            return sprintf('%02d:%02d:%02d', $h, $min, $s);
        }
    }

    return null;
}

/** Normalisasi tanggal/waktu (string atau Excel serial date) -> "YYYY-MM-DD HH:MM:SS" */
function excel_parse_datetime(string $val, string $defaultTime = '23:59:00'): ?string
{
    $val = trim($val);
    if ($val === '') {
        return null;
    }

    // Excel serial number (e.g. 46366 or 46366.75)
    if (is_numeric($val)) {
        $serial = (float) $val;
        if ($serial >= 25569 && $serial <= 100000) {
            $days = (int) floor($serial);
            $frac = $serial - $days;
            $unixDays = ($days - 25569) * 86400;
            $datePart = gmdate('Y-m-d', $unixDays);
            if ($frac > 0.00001) {
                $sec = (int) round($frac * 86400);
                $h = intdiv($sec, 3600) % 24;
                $m = intdiv($sec % 3600, 60);
                $s = $sec % 60;
                return sprintf('%s %02d:%02d:%02d', $datePart, $h, $m, $s);
            }
            return $datePart . ' ' . $defaultTime;
        }
    }

    // YYYY-MM-DD[ HH:MM[:SS]]
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{1,2}):(\d{2})(?::(\d{2}))?)?$/', $val, $m)) {
        if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        $datePart = sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        if (isset($m[4], $m[5])) {
            $h = (int) $m[4];
            $min = (int) $m[5];
            $s = isset($m[6]) ? (int) $m[6] : 0;
            if ($h > 23 || $min > 59 || $s > 59) return null;
            return sprintf('%s %02d:%02d:%02d', $datePart, $h, $min, $s);
        }
        return $datePart . ' ' . $defaultTime;
    }

    // DD/MM/YYYY or DD-MM-YYYY [HH:MM]
    if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$/', $val, $m)) {
        if (!checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return null;
        }
        $datePart = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        if (isset($m[4], $m[5])) {
            $h = (int) $m[4];
            $min = (int) $m[5];
            $s = isset($m[6]) ? (int) $m[6] : 0;
            if ($h > 23 || $min > 59 || $s > 59) return null;
            return sprintf('%s %02d:%02d:%02d', $datePart, $h, $min, $s);
        }
        return $datePart . ' ' . $defaultTime;
    }

    return null;
}

/** Normalisasi nama hari Indonesia (case-insensitive) */
function excel_normalize_hari(string $val): ?string
{
    $map = [
        'senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu',
        'kamis' => 'Kamis', 'jumat' => 'Jumat', "jum'at" => 'Jumat',
        'sabtu' => 'Sabtu', 'minggu' => 'Minggu',
    ];
    $key = strtolower(trim($val));
    return $map[$key] ?? null;
}
