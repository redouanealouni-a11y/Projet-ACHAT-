<?php
// ============================================================================
// INDEX REFACTORISÉ - YAMO PHASE 2
// ============================================================================
// Nouveau point d'entrée modulaire utilisant le système de composants

// Configuration
$title = "Gestion de Caisse Régie - YAMO";

// Contenu principal de la page
ob_start();
?>

<!-- Container principal avec sidebar -->
<div class="flex min-h-screen bg-gray-100">
    <!-- Contenu principal (avec marge pour sidebar) -->
    <div id="main-container" class="flex-1 ml-64 transition-all duration-300">
        <!-- Header avec bouton mobile -->
        <header class="bg-white shadow-sm border-b border-gray-200 lg:hidden">
            <div class="px-4 py-3">
                <button onclick="toggleSidebar()" class="p-2 text-gray-600 hover:text-gray-900">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </header>
        
        <!-- Contenu des sections -->
        <div class="p-6">
            <!-- Section Dashboard -->
            <section id="dashboard-section" class="section-content active">
                <div class="mb-6">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-tachometer-alt mr-3 text-blue-600"></i>
                        Tableau de Bord
                    </h1>
                    <p class="text-gray-600 mt-2">Vue d'ensemble de votre activité financière</p>
                </div>
                
                <!-- Cartes statistiques -->
                <?php include 'components/dashboard/stats-cards.php'; ?>
                
                <!-- Graphiques -->
                <?php include 'components/dashboard/charts.php'; ?>
                
                <!-- Activité récente -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-clock mr-2 text-orange-600"></i>
                        Activité Récente
                    </h3>
                    <div id="recent-activity">
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Chargement de l'activité récente...</p>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Section Transactions -->
            <section id="transactions-section" class="section-content" style="display: none;">
                <div class="mb-6">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-exchange-alt mr-3 text-green-600"></i>
                        Gestion des Transactions
                    </h1>
                    <p class="text-gray-600 mt-2">Gérez toutes vos opérations financières</p>
                </div>
                
                <!-- Formulaire de recherche -->
                <?php include 'components/forms/search-form.php'; ?>
                
                <!-- Tableau des transactions -->
                <?php include 'components/tables/transactions-table.php'; ?>
            </section>
            
            <!-- Autres sections cachées par défaut -->
            <section id="tiers-section" class="section-content" style="display: none;">
                <h1 class="text-3xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-users mr-3 text-purple-600"></i>
                    Gestion des Tiers
                </h1>
                <!-- Contenu tiers à implémenter -->
            </section>
            
            <section id="comptes-section" class="section-content" style="display: none;">
                <h1 class="text-3xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-university mr-3 text-blue-600"></i>
                    Gestion des Comptes
                </h1>
                <!-- Contenu comptes à implémenter -->
            </section>
            
            <section id="rapports-section" class="section-content" style="display: none;">
                <h1 class="text-3xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-chart-line mr-3 text-indigo-600"></i>
                    Rapports et Analyses
                </h1>
                <!-- Contenu rapports à implémenter -->
            </section>
            
            <section id="categories-section" class="section-content" style="display: none;">
                <h1 class="text-3xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-tags mr-3 text-orange-600"></i>
                    Gestion des Catégories
                </h1>
                <!-- Contenu catégories à implémenter -->
            </section>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// Scripts spécifiques
$scripts = '<script>console.log("YAMO Phase 2 - Index modulaire chargé");</script>';

// Inclure le layout principal
include 'layouts/main.php';
?>
