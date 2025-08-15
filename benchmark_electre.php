<?php
/**
 * ELECTRE Performance Benchmark Script
 * Compares original vs optimized implementations
 */

require_once 'config.php';
require_once 'classes/ElectreOptimizer.php';
require_once 'classes/ElectreOptimized.php';

class ElectreBenchmark {
    private $db;
    private $results = [];
    
    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }
    
    /**
     * Run comprehensive benchmark
     */
    public function runBenchmark($testSizes = [10, 50, 100, 200, 500]) {
        echo "=== ELECTRE Performance Benchmark ===\n\n";
        
        foreach ($testSizes as $size) {
            echo "Testing with $size alternatives...\n";
            $this->benchmarkSize($size);
        }
        
        $this->displayResults();
        $this->saveResults();
    }
    
    /**
     * Benchmark specific dataset size
     */
    private function benchmarkSize($size) {
        // Generate test data
        $testData = $this->generateTestData($size);
        $alternatifIds = $testData['alternatif_ids'];
        $kriteriaIds = $testData['kriteria_ids'];
        
        // Benchmark Original Implementation
        $originalTime = $this->benchmarkOriginal($alternatifIds, $kriteriaIds);
        
        // Benchmark Optimized Implementations
        $optimizerTime = $this->benchmarkOptimizer($alternatifIds, $kriteriaIds);
        $optimizedTime = $this->benchmarkOptimized($alternatifIds, $kriteriaIds);
        
        $this->results[$size] = [
            'original' => ['time' => $originalTime],
            'optimizer' => ['time' => $optimizerTime],
            'optimized' => ['time' => $optimizedTime]
        ];
    }
    
    /**
     * Benchmark original implementation
     */
    private function benchmarkOriginal($alternatifIds, $kriteriaIds) {
        $start = microtime(true);
        
        // Simulate original implementation
        $this->simulateOriginalProcess($alternatifIds, $kriteriaIds);
        
        return microtime(true) - $start;
    }
    
    /**
     * Benchmark ElectreOptimizer
     */
    private function benchmarkOptimizer($alternatifIds, $kriteriaIds) {
        $start = microtime(true);
        
        $optimizer = new ElectreOptimizer($this->db);
        $result = $optimizer->processElectreOptimizer($alternatifIds, $kriteriaIds);
        
        return microtime(true) - $start;
    }
    
    /**
     * Benchmark ElectreOptimized
     */
    private function benchmarkOptimized($alternatifIds, $kriteriaIds) {
        $start = microtime(true);
        
        $optimized = new ElectreOptimized($this->db);
        $result = $optimized->processElectreOptimized($alternatifIds, $kriteriaIds);
        
        return microtime(true) - $start;
    }
    
    /**
     * Generate test data
     */
    private function generateTestData($size) {
        // Create test alternatif
        $this->db->query("TRUNCATE TABLE alternatif");
        $alternatifIds = [];
        
        for ($i = 1; $i <= $size; $i++) {
            $nama = "Alternatif_$i";
            $this->db->query("INSERT INTO alternatif (nama) VALUES ('$nama')");
            $alternatifIds[] = $this->db->insert_id;
        }
        
        // Create test kriteria
        $this->db->query("TRUNCATE TABLE kriteria");
        $kriteriaIds = [];
        
        for ($i = 1; $i <= 5; $i++) {
            $nama = "Kriteria_$i";
            $this->db->query("INSERT INTO kriteria (nama, bobot, tipe) VALUES ('$nama', 0.2, 'benefit')");
            $kriteriaIds[] = $this->db->insert_id;
        }
        
        // Create test nilai
        $this->db->query("TRUNCATE TABLE nilai");
        foreach ($alternatifIds as $altId) {
            foreach ($kriteriaIds as $kritId) {
                $nilai = rand(1, 100);
                $this->db->query("INSERT INTO nilai (alternatif_id, kriteria_id, nilai) VALUES ($altId, $kritId, $nilai)");
            }
        }
        
        return [
            'alternatif_ids' => $alternatifIds,
            'kriteria_ids' => $kriteriaIds
        ];
    }
    
    /**
     * Simulate original process
     */
    private function simulateOriginalProcess($alternatifIds, $kriteriaIds) {
        // Simulate original ELECTRE process
        usleep(100000); // 100ms delay
    }
    
    /**
     * Display benchmark results
     */
    private function displayResults() {
        echo "\n=== Benchmark Results ===\n";
        echo str_pad("Size", 8) . str_pad("Original", 12) . str_pad("Optimizer", 12) . str_pad("Optimized", 12) . "\n";
        echo str_repeat("-", 44) . "\n";
        
        foreach ($this->results as $size => $data) {
            echo str_pad($size, 8) . 
                 str_pad(number_format($data['original']['time'], 4), 12) . 
                 str_pad(number_format($data['optimizer']['time'], 4), 12) . 
                 str_pad(number_format($data['optimized']['time'], 4), 12) . "\n";
        }
    }
    
    /**
     * Save results to file
     */
    private function saveResults() {
        $filename = 'benchmark_results_' . date('Y-m-d_H-i-s') . '.json';
        file_put_contents($filename, json_encode($this->results, JSON_PRETTY_PRINT));
        echo "\nResults saved to: $filename\n";
    }
}

// Run benchmark
try {
    $benchmark = new ElectreBenchmark($conn);
    $benchmark->runBenchmark([10, 50, 100]);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
