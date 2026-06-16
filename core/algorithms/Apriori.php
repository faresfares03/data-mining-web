<?php

class Apriori {
    private $matrix;
    private $headers;
    private $minsup;
    private $minconf;
    private $transactions = [];
    private $frequentItemsets = []; // تخزين المجموعات المتكررة حسب المستوى

    public function __construct($dataset, $minsup = 3, $minconf = 0.5) {
        $this->headers = $dataset['headers'];
        $this->matrix = $dataset['matrix'];
        $this->minsup = $minsup;
        $this->minconf = $minconf;
        
        $this->prepareTransactions();
    }

    /**
     * تحويل مصفوفة البيانات إلى صيغة معاملات (Transactions) مبنية على الأسماء
     * مثل تحويل السطر (1, 1, 0) إلى مجموعة بنود نصية مثل (Bread, Butter) بناءً على العناوين
     */
    private function prepareTransactions() {
        foreach ($this->matrix as $row) {
            $transaction = [];
            foreach ($row as $colIdx => $value) {
                if ($value !== null && $value !== '') {
                    // إذا كانت البيانات ثنائية (0 أو 1) كملفات السلة الشرائية
                    if ($value == '1' || strtolower($value) === 'true') {
                        $transaction[] = $this->headers[$colIdx];
                    } 
                    // إذا كانت البيانات تحتوي على قيم نصية مباشرة أو فئات (Categorical)
                    else if ($value != '0' && strtolower($value) !== 'false') {
                        $transaction[] = $this->headers[$colIdx] . '=' . $value;
                    }
                }
            }
            if (!empty($transaction)) {
                sort($transaction); // للحفاظ على الترتيب المعجمي (Lexicographic order)
                $this->transactions[] = $transaction;
            }
        }
    }

    /**
     * المحرك الرئيسي لتشغيل الخوارزمية
     */
    public function run() {
        $k = 1;
        // 1. توليد وحساب الدعم للمستوى الأول (العناصر المفردة)
        $candidates = $this->getUniqueItems();
        $frequent = $this->computeSupport($candidates);
        
        if (empty($frequent)) {
            return ['message' => 'لم يتم العثور على أي أنماط متكررة بناءً على حد الدعم (minsup) الحالي.'];
        }

        $this->frequentItemsets[$k] = $frequent;

        // 2. التكرار لتوليد المستويات الأعلى (k+1) حتى تتوقف الخوارزمية عن إنتاج مرشحين متكررين
        while (!empty($this->frequentItemsets[$k])) {
            $nextCandidates = $this->generateCandidates($this->frequentItemsets[$k], $k);
            $nextFrequent = $this->computeSupport($nextCandidates);
            
            if (empty($nextFrequent)) {
                break;
            }
            
            $k++;
            $this->frequentItemsets[$k] = $nextFrequent;
        }

        // 3. توليد قواعد الارتباط (Association Rules) بناءً على المجموعات المتكررة المستخرجة
        $rules = $this->generateAssociationRules();

        // تجميع المخرجات بشكل منظم للعرض في الواجهة
        $flatFrequent = [];
        foreach ($this->frequentItemsets as $level => $items) {
            foreach ($items as $itemsetStr => $sup) {
                $flatFrequent[] = [
                    'itemset' => explode(',', $itemsetStr),
                    'support' => $sup
                ];
            }
        }

        return [
            'frequent_itemsets' => $flatFrequent,
            'association_rules' => $rules,
            'summary' => [
                'total_transactions' => count($this->transactions),
                'minsup_threshold' => $this->minsup,
                'minconf_threshold' => $this->minconf,
                'max_level_reached' => $k
            ]
        ];
    }

    /**
     * استخراج العناصر الفريدة من المعاملات لبناء المستوى الأول C1
     */
    private function getUniqueItems() {
        $items = [];
        foreach ($this->transactions as $tx) {
            foreach ($tx as $item) {
                if (!in_array([$item], $items)) {
                    $items[] = [$item];
                }
            }
        }
        return $items;
    }

    /**
     * حساب الدعم (Support) لكل مجموعة مرشحة وتصفيتها بناءً على minsup
     */
    private function computeSupport($candidates) {
        $frequent = [];
        foreach ($candidates as $candidate) {
            $count = 0;
            foreach ($this->transactions as $tx) {
                if ($this->isSubset($candidate, $tx)) {
                    $count++;
                }
            }
            if ($count >= $this->minsup) {
                sort($candidate);
                $key = implode(',', $candidate);
                $frequent[$key] = $count;
            }
        }
        return $frequent;
    }

    /**
     * توليد المرشحين للمستوى القادم (k+1) باستخدام دمج البادئات المتطابقة (Prefix-based extension)
     * مع تطبيق تقليم الـ Apriori (Pruning) للمرشحين الذين يحتوي أحدهم على مجموعة فرعية غير متكررة
     */
    private function generateCandidates($frequentItems, $k) {
        $candidates = [];
        $itemsets = [];
        foreach (array_keys($frequentItems) as $str) {
            $itemsets[] = explode(',', $str);
        }

        $n = count($itemsets);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $itemsetA = $itemsets[$i];
                $itemsetB = $itemsets[$j];

                // التحقق من تماثل البادئة بطول (k-1) للدمج (Sibling extension)
                $canMerge = true;
                for ($p = 0; $p < $k - 1; $p++) {
                    if ($itemsetA[$p] !== $itemsetB[$p]) {
                        $canMerge = false;
                        break;
                    }
                }

                if ($canMerge) {
                    $newCandidate = $itemsetA;
                    $newCandidate[] = $itemsetB[$k - 1];
                    sort($newCandidate);

                    // خطوة التقليم (Pruning): التأكد من أن جميع المجموعات الفرعية بطول k متكررة مسبقاً
                    if ($this->hasFrequentSubsets($newCandidate, $frequentItems, $k)) {
                        if (!in_array($newCandidate, $candidates)) {
                            $candidates[] = $newCandidate;
                        }
                    }
                }
            }
        }
        return $candidates;
    }

    /**
     * دالة التقليم: تتحقق من أن كل المجموعات الفرعية للمرشح الجديد موجودة في المستويات المتكررة السابقة
     */
    private function hasFrequentSubsets($candidate, $previousFrequent, $k) {
        // إذا كان المستوى الأول أو الثاني، لا توجد مجموعات فرعية أصغر تحتاج فحصاً معقداً
        if ($k === 1) return true;

        // توليد المجموعات الفرعية بحذف عنصر واحد في كل مرة
        for ($i = 0; $i < count($candidate); $i++) {
            $sub = $candidate;
            array_splice($sub, $i, 1);
            $subKey = implode(',', $sub);
            if (!isset($previousFrequent[$subKey])) {
                return false; // تقليم فوري إذا كانت إحدى المجموعات الفرعية غير متكررة
            }
        }
        return true;
    }

    /**
     * دالة مساعدة للتحقق مما إذا كانت مجموعة البنود الفرعية متضمنة بالكامل داخل المعاملة
     */
    private function isSubset($subset, $parent) {
        return count(array_intersect($subset, $parent)) === count($subset);
    }

    /**
     * البحث في المجموعات المتكررة وحساب الموثوقية (Confidence) لتوليد قواعد الارتباط القوية
     */
    private function generateAssociationRules() {
        $rules = [];
        // نبدأ من المستوى الثاني فصاعداً لتوليد قواعد تحتوي على (مقدمة ونتيجة) X -> Y
        foreach ($this->frequentItemsets as $k => $itemsets) {
            if ($k < 2) continue;

            foreach ($itemsets as $itemsetStr => $supZ) {
                $Z = explode(',', $itemsetStr);
                $subsets = $this->getProperSubsets($Z);

                foreach ($subsets as $X) {
                    sort($X);
                    $X_str = implode(',', $X);
                    
                    // إيجاد النتيجة Y = Z - X
                    $Y = array_diff($Z, $X);
                    sort($Y);

                    // جلب دعم المقدمة sup(X) من المستويات السابقة
                    $k_X = count($X);
                    $supX = isset($this->frequentItemsets[$k_X][$X_str]) ? $this->frequentItemsets[$k_X][$X_str] : 0;

                    if ($supX > 0) {
                        $confidence = $supZ / $supX;
                        if ($confidence >= $this->minconf) {
                            $rules[] = [
                                'antecedent' => $X,
                                'consequent' => $w = array_values($Y),
                                'support' => $supZ,
                                'confidence' => round($confidence, 4)
                            ];
                        }
                    }
                }
            }
        }
        return $rules;
    }

    /**
     * دالة مساعدة لتوليد المجموعات الفرعية الحقيقية الحالية لاستخدامها في القواعد
     */
    private function getProperSubsets($set) {
        $subsets = [[]];
        foreach ($set as $element) {
            $count = count($subsets);
            for ($i = 0; $i < $count; $i++) {
                $subsets[] = array_merge($subsets[$i], [$element]);
            }
        }
        // إزالة المجموعة الفارغة والمجموعة الكاملة للحصول على مجموعات فرعية حقيقية فقط
        return array_filter($subsets, function($sub) use ($set) {
            return !empty($sub) && count($sub) < count($set);
        });
    }
}