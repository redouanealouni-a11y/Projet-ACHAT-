<!-- ========== CARTES STATISTIQUES DASHBOARD ========== -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Solde Total -->
    <div class="bg-white p-6 rounded-lg shadow hover-lift">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-wallet text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Solde Total</p>
                <p id="total-balance" class="text-2xl font-semibold text-blue-600">
                    <div class="loading"></div>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Total Recettes -->
    <div class="bg-white p-6 rounded-lg shadow hover-lift">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-arrow-up text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total Recettes</p>
                <p id="total-recettes" class="text-2xl font-semibold text-green-600">
                    <div class="loading"></div>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Total Dépenses -->
    <div class="bg-white p-6 rounded-lg shadow hover-lift">
        <div class="flex items-center">
            <div class="p-3 bg-red-100 rounded-lg">
                <i class="fas fa-arrow-down text-red-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total Dépenses</p>
                <p id="total-depenses" class="text-2xl font-semibold text-red-600">
                    <div class="loading"></div>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Nombre Transactions -->
    <div class="bg-white p-6 rounded-lg shadow hover-lift">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-lg">
                <i class="fas fa-exchange-alt text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Transactions</p>
                <p id="total-transactions" class="text-2xl font-semibold text-purple-600">
                    <div class="loading"></div>
                </p>
            </div>
        </div>
    </div>
</div>
