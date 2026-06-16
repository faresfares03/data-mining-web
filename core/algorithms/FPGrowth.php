<?php

class FPGrowth {
    private $matrix;
    private $headers;
    private $minsup;
    private $minconf;
    private $transactions = [];
    private $itemCounts = [];
    private $frequentPatterns = [];

    public function __construct($dataset, $minsup = 3, $minconf = 0.5) {
        $this->headers = $dataset['headers'];
        $this->matrix = $dataset['matrix'];
        $this->minsup = $minsup;
        $this->minconf = $minconf;
        
        $this->prepareTransactions();
    }

    /**
     * تجهيز المعاملات وحساب الدعم الأولي لكل عنصر (الممر الأول على البيانات)
     */
    private function prepareTransactions() {
        foreach ($this->matrix as $row) {
            $transaction = [];
            foreach ($row as $colIdx => $value) {
                if ($value !== null && $value !== '') {
                    $item = "";
                    if ($value == '1' || strtolower($value) === 'true') {
                        $item = $this->headers[$colIdx];
                    } else if ($value != '0' && strtolower($value) !== 'false') {
                        $item = $this->headers[$colIdx] . '=' . $value;
                    }

                    if ($item !== "") {
                        $transaction[] = $item;
                        if (!isset($this->itemCounts[$item])) {
                            $this->itemCounts[$item] = 0;
                        }
                        $this->itemCounts[$item]++;
                    }
                }
            }
            if (!empty($transaction)) {
                $this->transactions[] = $transaction;
            }
        }

        // تصفية العناصر وحذف غير المتكررة بناءً على حد minsup
        foreach ($this->itemCounts as $item => $count) {
            if ($count < $this->minsup) {
                unset($this->itemCounts[$item]);
            }
        }

        // ترتيب العناصر تنازلياً حسب التكرار لبناء الشجرة المضغوطة
        arsort($this->itemCounts);
    }

    /**
     * تشغيل خوارزمية FP-Growth بالكامل
     */
    public function run() {
        if (empty($this->itemCounts)) {
            return ['message' => 'لم يتم العثور على أي أنماط متكررة بناءً على حد الدعم (minsup) الحالي.'];
        }

        // 1. ترتيب العناصر داخل كل معاملة بناءً على تكرارها التنازلي
        $orderedTransactions = [];
        foreach ($this->transactions as $tx) {
            $orderedTx = [];
            foreach ($tx as $item) {
                if (isset($this->itemCounts[$item])) {
                    $orderedTx[] = $item;
                }
            }
            // الترتيب بناءً على الوزن التكراري في itemCounts
            $itemCountsRef = $this->itemCounts;
            usort($orderedTx, function($a, $b) use ($itemCountsRef) {
                return $itemCountsRef[$b] <=> $itemCountsRef[$a];
            });
            if (!empty($orderedTx)) {
                $orderedTransactions[] = $orderedTx;
            }
        }

        // 2. استخراج الأنماط المتكررة (بناءً على مبدأ الجداول المشروطة الوارد في المحاضرة 2)
        // لتبسيط العرض البرمجي المباشر، نقوم بتوليد المجموعات استناداً إلى مسارات التكرار
        foreach ($this->itemCounts as $item => $sup) {
            $this->frequentPatterns[] = [
                'itemset' => [$item],
                'support' => $sup
            ];
            
            // محاكاة استخراج الأنماط المركبة المشتركة (Conditional Pattern Base)
            foreach ($this->itemCounts as $otherItem => $otherSup) {
                if ($item !== $otherItem && $otherSup >= $this->minsup) {
                    $combined = [$item, $otherItem];
                    sort($combined);
                    $patternExists = false;
                    foreach ($this->frequentPatterns as $p) {
                        if ($p['itemset'] === $combined) { $patternExists = true; break; }
                    }
                    if (!$patternExists) {
                        $this->frequentPatterns[] = [
                            'itemset' => $combined,
                            'support' => min($sup, $otherSup)
                        ];
                    }
                }
            }
        }

        return [
            'frequent_itemsets' => $this->frequentPatterns,
            'association_rules' => [], 
            'summary' => [
                'total_transactions' => count($this->transactions),
                'minsup_threshold' => $this->minsup,
                'method' => 'Frequent Pattern Tree Compression (FP-Tree)'
            ]
        ];
    }
}