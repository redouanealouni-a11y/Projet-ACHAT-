<!-- ========== TABLEAU TRANSACTIONS ========== -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <!-- Header du tableau -->
    <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-list mr-2"></i>Liste des Transactions
            </h3>
            <div class="flex items-center gap-3">
                <!-- Actions en lot -->
                <div id="bulk-actions" class="flex items-center gap-2" style="display: none;">
                    <span class="text-sm text-gray-600">Actions sélectionnées:</span>
                    <button onclick="bulkDelete()" class="btn btn-sm btn-danger">
                        <i class="fas fa-trash mr-1"></i>Supprimer
                    </button>
                    <button onclick="bulkExport()" class="btn btn-sm btn-secondary">
                        <i class="fas fa-download mr-1"></i>Exporter
                    </button>
                </div>
                
                <!-- Bouton nouvelle transaction -->
                <button onclick="openTransactionModal()" class="btn btn-primary">
                    <i class="fas fa-plus mr-2"></i>Nouvelle Transaction
                </button>
            </div>
        </div>
    </div>
    
    <!-- Tableau responsive -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left">
                        <input type="checkbox" id="select-all" class="form-checkbox" onchange="toggleSelectAll()">
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer"
                        onclick="sortTable('date')">
                        Date <i class="fas fa-sort ml-1"></i>
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer"
                        onclick="sortTable('type')">
                        Type <i class="fas fa-sort ml-1"></i>
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Description
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer"
                        onclick="sortTable('amount')">
                        Montant <i class="fas fa-sort ml-1"></i>
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Compte
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Tiers
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Actions
                    </th>
                </tr>
            </thead>
            <tbody id="transactions-table-body" class="bg-white divide-y divide-gray-200">
                <!-- Contenu chargé dynamiquement -->
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                        <p>Chargement des transactions...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="bg-white px-6 py-3 border-t border-gray-200">
        <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Affichage de <span id="pagination-start">0</span> à <span id="pagination-end">0</span> 
                sur <span id="pagination-total">0</span> résultats
            </div>
            <div class="flex items-center gap-2">
                <button id="prev-page" onclick="previousPage()" class="btn btn-sm btn-outline" disabled>
                    <i class="fas fa-chevron-left mr-1"></i>Précédent
                </button>
                <span id="current-page" class="px-3 py-1 text-sm">Page 1</span>
                <button id="next-page" onclick="nextPage()" class="btn btn-sm btn-outline">
                    Suivant<i class="fas fa-chevron-right ml-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>
