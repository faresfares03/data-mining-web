<?php

class Cleaning {

    public static function handleMissingValues($dataset, $method = 'mean') {
        $headers = $dataset['headers'];
        $matrix = $dataset['matrix'];
        $cleanedMatrix = $matrix;
        
        $rowCount = count($matrix);
        $colCount = count($headers);

        for ($j = 0; $j < $colCount; $j++) {
            $colValues = array_column($matrix, $j);
            $cleanValues = array_filter($colValues, function($v) { return $v !== null && is_numeric($v); });
            
            if (empty($cleanValues)) continue;

            $mean = array_sum($cleanValues) / count($cleanValues);

            for ($i = 0; $i < $rowCount; $i++) {
                if ($matrix[$i][$j] === null || strtolower($matrix[$i][$j]) === 'nan') {
                    $cleanedMatrix[$i][$j] = round($mean, 2);
                }
            }
        }

        return [
            'headers' => $headers,
            'cleaned_matrix' => array_slice($cleanedMatrix, 0, 15),
            'meta' => 'تم رصد وتعبئة القيم المفقودة بنجاح.'
        ];
    }

    public static function detectAndRemoveOutliers($dataset) {
        $headers = $dataset['headers'];
        $matrix = $dataset['matrix'];
        $cleanedMatrix = [];
        $outlierCount = 0;

        $colStats = [];
        foreach ($headers as $idx => $header) {
            $colValues = array_column($matrix, $idx);
            $cleanValues = array_filter($colValues, function($v) { return $v !== null && is_numeric($v); });
            
            if (count($cleanValues) > 1) {
                $mean = array_sum($cleanValues) / count($cleanValues);
                $varianceSum = 0;
                foreach ($cleanValues as $v) $varianceSum += pow($v - $mean, 2);
                $stdDev = sqrt($varianceSum / (count($cleanValues) - 1));
                
                $colStats[$idx] = ['mean' => $mean, 'std' => $stdDev];
            }
        }

        foreach ($matrix as $row) {
            $isOutlierRow = false;
            foreach ($row as $colIdx => $val) {
                if (isset($colStats[$colIdx]) && $val !== null) {
                    $stats = $colStats[$colIdx];
                    if ($stats['std'] > 0) {
                        $zScore = ($val - $stats['mean']) / $stats['std'];
                        if (abs($zScore) > 3) {
                            $isOutlierRow = true;
                            $outlierCount++;
                            break;
                        }
                    }
                }
            }
            if (!$isOutlierRow) {
                $cleanedMatrix[] = $row;
            }
        }

        return [
            'headers' => $headers,
            'cleaned_matrix_preview' => array_slice($cleanedMatrix, 0, 10),
            'removed_count' => $outlierCount,
            'meta' => "تم اكتشاف وتصفية السجلات التي تحتوي على قيم شاذة."
        ];
    }
}