<?php

class Distances {

    public static function computeMinkowskiMatrix($dataset, $r = 2) {
        $matrix = $dataset['matrix'];
        $headers = $dataset['headers'];
        
        $numericRows = self::cleanAndExtractNumericRows($matrix);
        $n = count($numericRows);
        
        if ($n === 0) {
            throw new Exception("قاعدة البيانات لا تحتوي على سجلات رقمية صالحة لحساب المسافات.");
        }

        $distanceMatrix = array_fill(0, $n, array_fill(0, $n, 0.0));
        
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $p = $numericRows[$i];
                $q = $numericRows[$j];
                
                $sum = 0.0;
                $dimensions = count($p);
                
                for ($k = 0; $k < $dimensions; $k++) {
                    $sum += pow(abs($p[$k] - $q[$k]), $r);
                }
                
                $distance = round(pow($sum, 1 / $r), 4);
                
                $distanceMatrix[$i][$j] = $distance;
                $distanceMatrix[$j][$i] = $distance;
            }
        }

        $typeName = ($r == 1) ? 'Manhattan (L1)' : (($r == 2) ? 'Euclidean (L2)' : "Minkowski (r=$r)");

        return [
            'type' => $typeName,
            'distance_matrix' => $distanceMatrix,
            'meta' => 'تم حساب مصفوفة مسافات مينكوفسكي بنجاح.'
        ];
    }

    public static function computeCosineSimilarityMatrix($dataset) {
        $matrix = $dataset['matrix'];
        $numericRows = self::cleanAndExtractNumericRows($matrix);
        $n = count($numericRows);
        
        $similarityMatrix = array_fill(0, $n, array_fill(0, $n, 1.0));

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $p = $numericRows[$i];
                $q = $numericRows[$j];
                
                $dotProduct = 0.0;
                $normP = 0.0;
                $normQ = 0.0;
                $dimensions = count($p);
                
                for ($k = 0; $k < $dimensions; $k++) {
                    $dotProduct += $p[$k] * $q[$k];
                    $normP += pow($p[$k], 2);
                    $normQ += pow($q[$k], 2);
                }
                
                $normP = sqrt($normP);
                $normQ = sqrt($normQ);
                
                if ($normP > 0 && $normQ > 0) {
                    $similarity = round($dotProduct / ($normP * $normQ), 4);
                } else {
                    $similarity = 0.0;
                }
                
                $similarityMatrix[$i][$j] = $similarity;
                $similarityMatrix[$j][$i] = $similarity;
            }
        }

        return [
            'type' => 'Cosine Similarity',
            'similarity_matrix' => $similarityMatrix,
            'meta' => 'تم حساب مصفوفة تشابه الجيب بنجاح.'
        ];
    }

    private static function cleanAndExtractNumericRows($matrix) {
        $numericRows = [];
        $limitedMatrix = array_slice($matrix, 0, 10); 
        
        foreach ($limitedMatrix as $row) {
            $numericRow = [];
            foreach ($row as $val) {
                if ($val !== null && is_numeric($val)) {
                    $numericRow[] = floatval($val);
                }
            }
            if (!empty($numericRow)) {
                $numericRows[] = $numericRow;
            }
        }
        return $numericRows;
    }
}