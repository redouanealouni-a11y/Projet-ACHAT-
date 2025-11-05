<?php

declare(strict_types=1);

namespace Yamo\Tests\Listeners;

use PHPUnit\Framework\TestListener;
use PHPUnit\Framework\TestSuite;
use PHPUnit\Framework\Test;
use PHPUnit\Framework\Warning;

/**
 * Listener personnalisé pour les tests YAMO
 * Permet le monitoring et les métriques des tests
 */
class TestListener implements TestListener
{
    private int $totalTests = 0;
    private int $totalAssertions = 0;
    private int $startTime = 0;
    private array $testResults = [];
    private array $architectureLayers = [
        'Domain' => 0,
        'Application' => 0,
        'Infrastructure' => 0,
        'Presentation' => 0
    ];
    
    public function startTestSuite(TestSuite $suite): void
    {
        $this->startTime = microtime(true);
        echo "\n🧪 DÉMARRAGE SUITE DE TESTS: " . $suite->getName() . "\n";
        echo "==============================================================\n";
    }
    
    public function endTestSuite(TestSuite $suite): void
    {
        $executionTime = microtime(true) - $this->startTime;
        
        echo "\n📊 RAPPORT DE SUITE DE TESTS: " . $suite->getName() . "\n";
        echo "================================================================\n";
        echo "⏱️  Temps d'exécution: " . number_format($executionTime, 2) . "s\n";
        echo "🧪 Tests exécutés: " . $this->totalTests . "\n";
        echo "✅ Assertions: " . $this->totalAssertions . "\n";
        
        if ($this->totalTests > 0) {
            echo "📈 Taux d'assertions par test: " . number_format($this->totalAssertions / $this->totalTests, 1) . "\n";
        }
        
        // Affichage des résultats par couche architecturale
        $this->displayArchitectureCoverage();
        
        echo "\n🎯 MÉTRIQUES QUALITÉ:\n";
        echo "=====================\n";
        $this->displayQualityMetrics();
        
        echo "\n";
    }
    
    public function startTest(Test $test): void
    {
        $this->totalTests++;
        echo "  • " . $test->getName() . "... ";
    }
    
    public function endTest(Test $test, float $time): void
    {
        // Déterminer la couche architecturale testée
        $className = get_class($test);
        $layer = $this->determineArchitectureLayer($className);
        $this->architectureLayers[$layer]++;
        
        echo "✅ (" . number_format($time, 3) . "s)\n";
        
        // Stocker les résultats pour analyse
        $this->testResults[] = [
            'test' => $test->getName(),
            'class' => $className,
            'layer' => $layer,
            'time' => $time,
            'assertions' => $test->getNumAssertions() ?? 0
        ];
        
        $this->totalAssertions += $test->getNumAssertions() ?? 0;
    }
    
    public function addError(Test $test, \Throwable $t, float $time): void
    {
        echo "❌ ERREUR (" . number_format($time, 3) . "s)\n";
        echo "    Message: " . $t->getMessage() . "\n";
    }
    
    public function addFailure(Test $test, \PHPUnit\Framework\AssertionFailedError $e, float $time): void
    {
        echo "❌ ÉCHEC (" . number_format($time, 3) . "s)\n";
        echo "    Message: " . $e->getMessage() . "\n";
    }
    
    public function addWarning(Test $test, Warning $e, float $time): void
    {
        echo "⚠️  AVERTISSEMENT (" . number_format($time, 3) . "s)\n";
        echo "    Message: " . $e->getMessage() . "\n";
    }
    
    public function addRiskyTest(Test $test, \Throwable $e, float $time): void
    {
        echo "🔴 RISQUÉ (" . number_format($time, 3) . "s)\n";
        echo "    Message: " . $e->getMessage() . "\n";
    }
    
    public function addIncompleteTest(Test $test, \Throwable $e, float $time): void
    {
        echo "⏳ INCOMPLET (" . number_format($time, 3) . "s)\n";
        echo "    Message: " . $e->getMessage() . "\n";
    }
    
    public function addSkippedTest(Test $test, \Throwable $e, float $time): void
    {
        echo "⏭️  IGNORÉ (" . number_format($time, 3) . "s)\n";
        echo "    Message: " . $e->getMessage() . "\n";
    }
    
    /**
     * Déterminer la couche architecturale à partir du nom de classe de test
     */
    private function determineArchitectureLayer(string $className): string
    {
        if (strpos($className, 'ValueObjectsTest') !== false || 
            strpos($className, 'EntitiesTest') !== false) {
            return 'Domain';
        }
        
        if (strpos($className, 'RepositoriesTest') !== false) {
            return 'Infrastructure';
        }
        
        if (strpos($className, 'ControllersTest') !== false) {
            return 'Presentation';
        }
        
        if (strpos($className, 'ServicesTest') !== false) {
            return 'Application';
        }
        
        return 'Other';
    }
    
    /**
     * Afficher la couverture par couche architecturale
     */
    private function displayArchitectureCoverage(): void
    {
        echo "\n📊 COUVERTURE PAR COUCHE ARCHITECTURALE:\n";
        echo "=========================================\n";
        
        $totalArchitectureTests = array_sum($this->architectureLayers);
        
        foreach ($this->architectureLayers as $layer => $count) {
            $percentage = $totalArchitectureTests > 0 ? ($count / $totalArchitectureTests * 100) : 0;
            $bar = str_repeat('█', (int)($percentage / 2));
            $bar .= str_repeat('░', 50 - (int)($percentage / 2));
            
            echo sprintf(
                "📁 %-12s: %-50s %5.1f%% (%d tests)\n",
                $layer,
                $bar,
                $percentage,
                $count
            );
        }
    }
    
    /**
     * Afficher les métriques de qualité
     */
    private function displayQualityMetrics(): void
    {
        if (empty($this->testResults)) {
            return;
        }
        
        // Calculer les métriques
        $totalTime = array_sum(array_column($this->testResults, 'time'));
        $avgTime = $totalTime / count($this->testResults);
        $maxTime = max(array_column($this->testResults, 'time'));
        $minTime = min(array_column($this->testResults, 'time'));
        
        // Identifier les tests les plus lents
        usort($this->testResults, function($a, $b) {
            return $b['time'] <=> $a['time'];
        });
        
        $slowTests = array_slice($this->testResults, 0, 3);
        
        echo sprintf("⏱️  Temps moyen par test: %.3fs\n", $avgTime);
        echo sprintf("🐌 Test le plus lent: %s (%.3fs)\n", $slowTests[0]['test'], $maxTime);
        echo sprintf("⚡ Test le plus rapide: %s (%.3fs)\n", end($this->testResults)['test'], $minTime);
        
        if (!empty($slowTests)) {
            echo "\n🐌 TOP 3 TESTS LES PLUS LENTS:\n";
            echo "==============================\n";
            foreach ($slowTests as $i => $test) {
                echo sprintf("%d. %s (%.3fs) - %s\n", 
                    $i + 1, 
                    $test['test'], 
                    $test['time'],
                    $test['layer']
                );
            }
        }
    }
    
    /**
     * Obtenir les résultats de test pour analyse externe
     */
    public function getTestResults(): array
    {
        return $this->testResults;
    }
}