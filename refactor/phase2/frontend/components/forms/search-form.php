<!-- ========== FORMULAIRE DE RECHERCHE ========== -->
<div class="bg-white p-6 rounded-lg shadow mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">
        <i class="fas fa-search mr-2"></i>Recherche et Filtres
    </h3>
    
    <form id="searchForm" class="form-grid form-grid-3">
        <!-- Recherche textuelle -->
        <div class="form-group">
            <label class="form-label">Recherche</label>
            <div class="relative">
                <input type="text" id="search-query" class="form-input pl-10" 
                       placeholder="Rechercher par description, référence...">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
            </div>
        </div>
        
        <!-- Filtre par type -->
        <div class="form-group">
            <label class="form-label">Type</label>
            <select id="filter-type" class="form-input form-select">
                <option value="">Tous les types</option>
                <option value="recette">Recettes</option>
                <option value="depense">Dépenses</option>
                <option value="achat">Achats</option>
                <option value="virement">Virements</option>
            </select>
        </div>
        
        <!-- Filtre par période -->
        <div class="form-group">
            <label class="form-label">Période</label>
            <select id="filter-period" class="form-input form-select">
                <option value="">Toutes les périodes</option>
                <option value="today">Aujourd'hui</option>
                <option value="week">Cette semaine</option>
                <option value="month">Ce mois</option>
                <option value="quarter">Ce trimestre</option>
                <option value="year">Cette année</option>
                <option value="custom">Période personnalisée</option>
            </select>
        </div>
        
        <!-- Dates personnalisées (cachées par défaut) -->
        <div id="custom-dates" class="form-group col-span-2" style="display: none;">
            <div class="flex gap-4">
                <div class="flex-1">
                    <label class="form-label">Date début</label>
                    <input type="date" id="filter-date-start" class="form-input">
                </div>
                <div class="flex-1">
                    <label class="form-label">Date fin</label>
                    <input type="date" id="filter-date-end" class="form-input">
                </div>
            </div>
        </div>
        
        <!-- Boutons d'action -->
        <div class="form-group flex items-end gap-2">
            <button type="button" onclick="applyFilters()" class="btn btn-primary">
                <i class="fas fa-filter mr-2"></i>Appliquer
            </button>
            <button type="button" onclick="resetFilters()" class="btn btn-outline">
                <i class="fas fa-eraser mr-2"></i>Reset
            </button>
        </div>
    </form>
</div>
