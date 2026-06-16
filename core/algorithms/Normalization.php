<?php

class Normalization {

    public static function rangeNormalize($dataset) {
        $headers = $dataset['headers'];
        $matrix = $dataset['matrix'];
        
        $numericColumns = self::getNumericColumns($matrix, $headers);
        $normalizedMatrix = $matrix;

        foreach ($numericColumns as $colIdx) {
            $colValues = array_column($matrix, $colIdx);
            $cleanValues = array_filter($colValues, function($v) { return $v !== null; });
            
            if (empty($cleanValues)) continue;

            $min = min($cleanValues);
            $max = max($cleanValues);
            $range = $max - $min;

            if ($range == 0) continue;

            foreach ($matrix as $rowIdx => $row) {
                if ($row[$colIdx] !== null) {
                    $normalizedMatrix[$rowIdx][$colIdx] = round(($row[$colIdx] - $min) / $range, 4);
                }
            }
        }

        return [
            'headers' => $headers,
            'original_preview' => array_slice($matrix, 0, 10),
            'normalized_preview' => array_slice($normalizedMatrix, 0, 10),
            'meta' => 'تم تطبيق تقييس المدى بنجاح.'
        ];
    }

    public static function zScoreNormalize($dataset) {
        $headers = $dataset['headers'];
        $matrix = $dataset['matrix'];
        
        $numericColumns = self::getNumericColumns($matrix, $headers);
        $normalizedMatrix = $matrix;

        foreach ($numericColumns as $colIdx) {
            $colValues = array_column($matrix, $colIdx);
            $cleanValues = array_filter($colValues, function($v) { return $v !== null; });
            if (empty($cleanValues)) continue;

            $count = count($cleanValues);
            $mean = array_sum($cleanValues) / $count;

            $varianceSum = 0;
            foreach ($cleanValues as $val) {
                $varianceSum += pow($val - $mean, 2);
            }
            $stdDev = sqrt($varianceSum / ($count - 1));

            if ($stdDev == 0) continue;

            foreach ($matrix as $rowIdx => $row) {
                if ($row[$colIdx] !== null) {
                    $normalizedMatrix[$rowIdx][$colIdx] = round(($row[$colIdx] - $mean) / $stdDev, 4);
                }
            }
        }

        return [
            'headers' => $headers,
            'original_preview' => array_slice($matrix, 0, 10),
            'normalized_preview' => array_slice($normalizedMatrix, 0, 10),
            'meta' => 'تم تطبيق التقييس المعياري بنجاح.'
        ];
    }

    private static function getNumericColumns($matrix, $headers) {
        $numericCols = [];
        if (empty($matrix)) return $numericCols;
        
        $firstRow = $matrix[0];
        foreach ($firstRow as $idx => $value) {
            if ($value !== null && is_numeric($value)) {
                $numericCols[] = $idx;
            }
        }
        return $numericCols;
    }
}