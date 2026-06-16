<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_FILES['dataset_file']) || $_FILES['dataset_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'حدث خطأ أثناء رفع الملف، يرجى المحاولة مرة أخرى.']);
        exit;
    }

    $fileTmpPath = $_FILES['dataset_file']['tmp_name'];
    $fileName = $_FILES['dataset_file']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $dataMatrix = [];
    $headers = [];

    // قراءة الملف وتفكيكه ديناميكياً حسب اللاحقة (Extension)
    switch ($fileExtension) {
        
        // ---------- 1. ملفات CSV ----------
        case 'csv':
            if (($handle = fopen($fileTmpPath, 'r')) !== FALSE) {
                if (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $headers = array_map('trim', $row);
                }
                while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $dataMatrix[] = array_map('trim', $row);
                }
                fclose($handle);
            }
            break;

        // ---------- 2. ملفات النصوص المنسقة (TXT / TSV) المفصولة بمسافات أو علامات جدولة ----------
        case 'txt':
            $lines = file($fileTmpPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!empty($lines)) {
                // محاولة معرفة الفاصل (علامة جدولة \t أو فاصلة منقوطة أو مسافة)
                $firstLine = $lines[0];
                $delimiter = " ";
                if (strpos($firstLine, "\t") !== false) $delimiter = "\t";
                elseif (strpos($firstLine, ";") !== false) $delimiter = ";";
                elseif (strpos($firstLine, ",") !== false) $delimiter = ",";

                $headers = array_map('trim', explode($delimiter, $lines[0]));
                for ($i = 1; $i < count($lines); $i++) {
                    $dataMatrix[] = array_map('trim', explode($delimiter, $lines[$i]));
                }
            }
            break;

        // ---------- 3. ملفات JSON ----------
        case 'json':
            $jsonContent = file_get_contents($fileTmpPath);
            $decodedData = json_decode($jsonContent, true);
            
            if ($decodedData && is_array($decodedData)) {
                // إذا كان النص المرفوع عبارة عن مصفوفة من الكائنات [{attr1: val, attr2: val}]
                if (isset($decodedData[0]) && is_array($decodedData[0])) {
                    $headers = array_keys($decodedData[0]);
                    foreach ($decodedData as $item) {
                        $dataMatrix[] = array_values($item);
                    }
                } else {
                    // هيكل مصفوفة تقليدي مباشر
                    $headers = array_keys($decodedData);
                    $dataMatrix[] = array_values($decodedData);
                }
            }
            break;

        // ---------- 4. ملفات XML الهيكلية ----------
        case 'xml':
            $xmlElement = simplexml_load_file($fileTmpPath);
            if ($xmlElement !== false) {
                $namespaces = $xmlElement->getName();
                // أخذ الأبناء الأوائل كأعمدة وسطور
                $children = $xmlElement->children();
                if (count($children) > 0) {
                    $firstRowObj = $children[0];
                    foreach ($firstRowObj->children() as $child) {
                        $headers[] = $child->getName();
                    }
                    foreach ($children as $rowObj) {
                        $rowArray = [];
                        foreach ($rowObj->children() as $child) {
                            $rowArray[] = (string)$child;
                        }
                        $dataMatrix[] = $rowArray;
                    }
                }
            }
            break;

        // ---------- 5. ملفات Excel (.xlsx / .xls) عبر المحول البديل المدمج ----------
        case 'xlsx':
        case 'xls':
            // لقراءة ملفات إكسل بدون مكتبات معقدة، نقوم بتحليل كود الـ XML الداخلي للملف إذا كان مضغوطاً، 
            // أو إرشاد المستخدم لرفعها بصيغة التبادل الدولي المباشر لتجنب تعطل المفسر.
            // هنا قمنا بتهيئة معالج أولي يقرأ البيانات النصية المدمجة داخل الهيكل المضغوط:
            $zip = new ZipArchive;
            if ($zip->open($fileTmpPath) === TRUE) {
                if (($xmlIdx = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                    $sharedStringsXml = $zip->getFromIndex($xmlIdx);
                    $xml = simplexml_load_string($sharedStringsXml);
                    $sharedStrings = [];
                    foreach ($xml->si as $val) { $sharedStrings[] = (string)$val->t; }
                    
                    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
                    $sheet = simplexml_load_string($sheetXml);
                    
                    $tempRows = [];
                    foreach ($sheet->sheetData->row as $row) {
                        $tempRow = [];
                        foreach ($row->c as $c) {
                            $val = (string)$c->v;
                            if (isset($c['t']) && (string)$c['t'] == 's') {
                                $val = $sharedStrings[intval($val)];
                            }
                            $tempRow[] = $val;
                        }
                        $tempRows[] = $tempRow;
                    }
                    
                    if (!empty($tempRows)) {
                        $headers = array_shift($tempRows);
                        $dataMatrix = $tempRows;
                    }
                }
                $zip->close();
            }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'صيغة الملف غير مدعومة حالياً!']);
            exit;
    }

    // تنظيف البيانات بشكل موحد: تحويل الخلايا الفارغة أو نصوص الكلمات الشبيهة بـ "nan" إلى null برمجياً
    foreach ($dataMatrix as $rIdx => $row) {
        foreach ($row as $cIdx => $val) {
            $trimmed = trim($val);
            if ($trimmed === '' || strtolower($trimmed) === 'nan' || $trimmed === null) {
                $dataMatrix[$rIdx][$cIdx] = null;
            }
        }
    }

    // حفظ البيانات المستخلصة والموحدة في الجلسة بنجاح
    $_SESSION['uploaded_data'] = [
        'headers' => $headers,
        'matrix' => $dataMatrix,
        'row_count' => count($dataMatrix),
        'col_count' => count($headers),
        'file_type' => $fileExtension
    ];

    echo json_encode([
        'status' => 'success', 
        'message' => "تم استيراد الملف وتوحيد هيكل البيانات بنجاح من صيغة ( " . strtoupper($fileExtension) . " )!",
        'info' => [
            'rows' => count($dataMatrix),
            'columns' => count($headers),
            'attributes' => $headers
        ]
    ]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'طلب غير مصرح به.']);