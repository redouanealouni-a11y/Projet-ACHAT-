<!-- ========== SIDEBAR NAVIGATION ========== -->
<nav id="sidebar" class="fixed left-0 top-0 h-full w-64 bg-gray-800 text-white transform transition-transform duration-300 z-40">
    <!-- Header sidebar -->
    <div class="p-6 border-b border-gray-700">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-blue-600 rounded-lg">
                <i class="fas fa-cash-register text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold">YAMO</h1>
                <p class="text-sm text-gray-400">Gestion de Caisse</p>
            </div>
        </div>
    </div>
    
    <!-- Menu principal -->
    <div class="py-4">
        <ul class="space-y-1">
            <li>
                <a href="#" onclick="showSection('dashboard')" 
                   class="sidebar-item flex items-center gap-3 px-6 py-3 text-gray-300 hover:text-white">
                    <i class="fas fa-tachometer-alt w-5"></i>
                    <span>Tableau de bord</span>
                </a>
            </li>
            <li>
                <a href="#" onclick="showSection('transactions')" 
                   class="sidebar-item flex items-center gap-3 px-6 py-3 text-gray-300 hover:text-white">
                    <i class="fas fa-exchange-alt w-5"></i>
                    <span>Transactions</span>
                </a>
            </li>
            <li>
                <a href="#" onclick="showSection('tiers')" 
                   class="sidebar-item flex items-center gap-3 px-6 py-3 text-gray-300 hover:text-white">
                    <i class="fas fa-users w-5"></i>
                    <span>Tiers</span>
                </a>
            </li>
            <li>
                <a href="#" onclick="showSection('comptes')" 
                   class="sidebar-item flex items-center gap-3 px-6 py-3 text-gray-300 hover:text-white">
                    <i class="fas fa-university w-5"></i>
                    <span>Comptes</span>
                </a>
            </li>
            <li>
                <a href="#" onclick="showSection('rapports')" 
                   class="sidebar-item flex items-center gap-3 px-6 py-3 text-gray-300 hover:text-white">
                    <i class="fas fa-chart-line w-5"></i>
                    <span>Rapports</span>
                </a>
            </li>
            <li>
                <a href="#" onclick="showSection('categories')" 
                   class="sidebar-item flex items-center gap-3 px-6 py-3 text-gray-300 hover:text-white">
                    <i class="fas fa-tags w-5"></i>
                    <span>Catégories</span>
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Footer sidebar -->
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-700">
        <div class="flex items-center gap-3 text-sm text-gray-400">
            <i class="fas fa-user-circle text-lg"></i>
            <span>Administrateur</span>
        </div>
    </div>
</nav>

<!-- Overlay pour mobile -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 hidden lg:hidden" onclick="toggleSidebar()"></div>

<!-- Bouton toggle mobile -->
<button id="sidebar-toggle" class="lg:hidden fixed top-4 left-4 z-50 p-2 bg-blue-600 text-white rounded-lg">
    <i class="fas fa-bars"></i>
</button>
