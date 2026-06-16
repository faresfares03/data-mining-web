<?php

class Eclat {
    private $matrix;
    private $headers;
    private $minsup;
    private $transactions = [];
    private $verticalDatabase = []; // لتخزين الـ Tidsets (قائمة المعاملات لكل عنصر)
    private $frequentItemsets = []; // تخزين النتائج النهائية

    public function __construct($dataset, $minsup = 3) {
        $this->headers = $dataset['headers'];
        $this->matrix = $dataset['matrix'];
        $this->minsup = $minsup;
        
        $this->prepareVerticalDatabase();
    }

    /**
     * تحويل قاعدة البيانات من الشكل الأفقي التقليدي إلى الشكل العمودي (Vertical Format)
     * بناءً على مخرجات صفحة 4 و 5 من المحاضرة الثانية
     */
    private function prepareVerticalDatabase() {
        // 1. استخلاص المعاملات الأفقية أولاً
        foreach ($this->matrix as $txIdx => $row) {
            $transactionId = "T" . ($txIdx + 1);
            foreach ($row as $colIdx => $value) {
                if ($value !== null && $value !== '') {
                    $item = "";
                    if ($value == '1' || strtolower($value) === 'true') {
                        $item = $this->headers[$colIdx];
                    } else if ($value != '0' && strtolower($value) !== 'false') {
                        $item = $this->headers[$colIdx] . '=' . $value;
                    }

                    if ($item !== "") {
                        // إضافة المعاملة الحالية إلى الـ Tidset الخاص بهذا العنصر
                        if (!isset($this->verticalDatabase[$item])) {
                            $this->verticalDatabase[$item] = [];
                        }
                        $this->verticalDatabase[$item][] = $transactionId;
                    }
                }
            }
        }

        // 2. تصفية العناصر المفردة وتطبيق حد الدعم minsup على المستوى الأول C1
        foreach ($this->verticalDatabase as $item => $tidset) {
            if (count($tidset) < $this->minsup) {
                unset($this->verticalDatabase[$item]);
            }
        }
        
        // ترتيب العناصر معجمياً (Lexicographical Order)
        uksort($this->verticalDatabase, 'strnatcmp');
    }

    /**
     * المحرك الرئيسي لتشغيل Eclat باستخدام البحث بالعمق (Depth-First Search - DFS)
     */
    public function run() {
        if (empty($this->verticalDatabase)) {
            return ['message' => 'لم يتم العثور على أي أنماط متكررة بناءً على حد الدعم (minsup) الحالي.'];
        }

        // تحويل المصفوفة العمودية إلى هيكلequivalence class أولي لبدء الـ Recursion
        $initialPrefixClass = [];
        foreach ($this->verticalDatabase as $item => $tidset) {
            $initialPrefixClass[] = [
                'itemset' => [$item],
                'tidset' => $tidset
            ];
        }

        // استدعاء دالة البحث المتكررة بالعمق (DFS)
        $this->eclatRecursive($initialPrefixClass);

        // تنسيق المخرجات لعرضها في الواجهة الفاتحة المنظمة
        $flatFrequent = [];
        foreach ($this->frequentItemsets as $itemsetStr => $sup) {
            $flatFrequent[] = [
                'itemset' => explode(',', $itemsetStr),
                'support' => $sup
            ];
        }

        // ترتيب المخرجات تنازلياً حسب قوة الدعم
        usort($flatFrequent, function($a, $b) {
            return $b['support'] <=> $a['support'];
        });

        return [
            'frequent_itemsets' => $flatFrequent,
            'association_rules' => [], // خوارزمية Eclat الأساسية تركز على استخراج مجموعات البنود المتكررة فقط
            'summary' => [
                'total_items_vertical' => count($this->verticalDatabase),
                'minsup_threshold' => $this->minsup,
                'method' => 'Tidset Set-Intersection (DFS)'
            ]
        ];
    }

    /**
     * الدالة البرمجية العودية لتنفيذ الـ DFS والدمج بناءً على الـ Prefix المشترك
     * متوافقة مع القوانين الواردة في صفحة 2 من المحاضرة الثانية وصفحة 21 من محاضرة الـ One-hot encoding
     */
    private function eclatRecursive($prefixClass) {
        $n = count($prefixClass);

        for ($i = 0; $i < $n; $i++) {
            $itemsetA = $prefixClass[$i]['itemset'];
            $tidsetA = $prefixClass[$i]['tidset'];
            
            // حفظ المجموعة الحالية كمجموعة متكررة معتمدة
            sort($itemsetA);
            $key = implode(',', $itemsetA);
            $this->frequentItemsets[$key] = count($tidsetA);

            $nextClass = [];

            for ($j = $i + 1; $j < $n; $j++) {
                $itemsetB = $prefixClass[$j]['itemset'];
                $tidsetB = $prefixClass[$j]['tidset'];

                // دمج البندين لإنشاء مرشح جديد (X_ab = X_a U X_b)
                $newCandidate = array_unique(array_merge($itemsetA, $itemsetB));
                
                // الحساب الذكي للدعم عبر تقاطع الـ Tidsets المباشر (t(X_ab) = t(X_a) ∩ t(X_b))
                $newTidset = array_values(array_intersect($tidsetA, $tidsetB));

                // إذا تخطت حد الدعم الأدنى minsup يتم الاحتفاظ بها للمستوى التالي
                if (count($newTidset) >= $this->minsup) {
                    $nextClass[] = [
                        'itemset' => $newCandidate,
                        'tidset' => $newTidset
                    ];
                }
            }

            // إذا تفرعت منها عائلة جديدة متكررة، نتعمق بالبحث بالعمق (Recursive Call)
            if (!empty($nextClass)) {
                $this->eclatRecursive($nextClass);
            }
        }
    }
}