<!-- ========== GRAPHIQUES DASHBOARD ========== -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Graphique Évolution -->
    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-chart-line mr-2 text-blue-600"></i>
                Évolution du Solde
            </h3>
            <div class="flex gap-2">
                <button onclick="updateChart('7days')" class="btn btn-sm px-3 py-1 text-xs border border-gray-300 rounded">7j</button>
                <button onclick="updateChart('30days')" class="btn btn-sm px-3 py-1 text-xs border border-gray-300 rounded">30j</button>
                <button onclick="updateChart('90days')" class="btn btn-sm px-3 py-1 text-xs border border-gray-300 rounded">90j</button>
            </div>
        </div>
        <div class="h-64">
            <canvas id="balanceChart"></canvas>
        </div>
    </div>
    
    <!-- Graphique Répartition -->
    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-chart-pie mr-2 text-green-600"></i>
                Répartition par Type
            </h3>
        </div>
        <div class="h-64">
            <canvas id="typeChart"></canvas>
        </div>
    </div>
</div>
