<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// التحقق من وجود بيانات مرفوعة مسبقاً في الجلسة
if (!isset($_SESSION['uploaded_data'])) {
    echo json_encode(['status' => 'error', 'message' => 'يرجى رفع ملف قاعدة البيانات أولاً قبل تشغيل الخوارزمية.']);
    exit;
}

if (!isset($_POST['algorithm'])) {
    echo json_encode(['status' => 'error', 'message' => 'لم يتم تحديد الخوارزمية المطلوبة.']);
    exit;
}

$algorithm = $_POST['algorithm'];
$dataset = $_SESSION['uploaded_data']; // يحتوي على headers و matrix

try {
    switch ($algorithm) {
        
        // ----------------- 1. معالجة وتنظيف البيانات -----------------
        case 'cleaning_missing':
            require_once 'core/algorithms/Cleaning.php';
            // افتراضياً نرسل طريقة التعويض بالمتوسط الافتراضي (omitnan)
            $result = Cleaning::handleMissingValues($dataset, 'mean');
            echo json_encode(['status' => 'success', 'type' => 'cleaning', 'data' => $result]);
            break;

        case 'cleaning_outliers':
            require_once 'core/algorithms/Cleaning.php';
            $result = Cleaning::detectAndRemoveOutliers($dataset);
            echo json_encode(['status' => 'success', 'type' => 'cleaning', 'data' => $result]);
            break;

        case 'norm_range':
            require_once 'core/algorithms/Normalization.php';
            $result = Normalization::rangeNormalize($dataset);
            echo json_encode(['status' => 'success', 'type' => 'normalization', 'data' => $result]);
            break;

        case 'norm_zscore':
            require_once 'core/algorithms/Normalization.php';
            $result = Normalization::zScoreNormalize($dataset);
            echo json_encode(['status' => 'success', 'type' => 'normalization', 'data' => $result]);
            break;

        // ----------------- 2. تنقيب الأنماط المتكررة -----------------
        case 'apriori':
            require_once 'core/algorithms/Apriori.php';
            $minsup = isset($_POST['minsup']) ? intval($_POST['minsup']) : 3;
            $minconf = isset($_POST['minconf']) ? floatval($_POST['minconf']) : 0.5;
            
            $apriori = new Apriori($dataset, $minsup, $minconf);
            $result = $apriori->run();
            echo json_encode(['status' => 'success', 'type' => 'frequent_patterns', 'data' => $result]);
            break;

        case 'eclat':
            require_once 'core/algorithms/Eclat.php';
            $minsup = isset($_POST['minsup']) ? intval($_POST['minsup']) : 3;
            
            $eclat = new Eclat($dataset, $minsup);
            $result = $eclat->run();
            echo json_encode(['status' => 'success', 'type' => 'frequent_patterns', 'data' => $result]);
            break;
        case 'fpgrowth':
            require_once 'core/algorithms/FPGrowth.php';
            $minsup = isset($_POST['minsup']) ? intval($_POST['minsup']) : 3;
            $minconf = isset($_POST['minconf']) ? floatval($_POST['minconf']) : 0.5;
            
            $fpgrowth = new FPGrowth($dataset, $minsup, $minconf);
            $result = $fpgrowth->run();
            echo json_encode(['status' => 'success', 'type' => 'frequent_patterns', 'data' => $result]);
            break;
       
        // ----------------- 3. مسافات ومصفوفات -----------------
        case 'dist_minkowski':
            require_once 'core/algorithms/Distances.php';
            $r = isset($_POST['r_exponent']) ? intval($_POST['r_exponent']) : 2;
            $result = Distances::computeMinkowskiMatrix($dataset, $r);
            echo json_encode(['status' => 'success', 'type' => 'distance_matrix', 'data' => $result]);
            break;

        case 'sim_cosine':
            require_once 'core/algorithms/Distances.php';
            $result = Distances::computeCosineSimilarityMatrix($dataset);
            echo json_encode(['status' => 'success', 'type' => 'similarity_matrix', 'data' => $result]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'الخوارزمية المختارة تحت التطوير أو غير مدعومة حالياً.']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'حدث خطأ برمي أثناء معالجة الخوارزمية: ' . $e->getMessage()]);
}
exit;