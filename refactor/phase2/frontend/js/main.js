/**
 * YAMO - Module Principal Refactorisé Phase 2
 * Point d'entrée de l'application avec architecture modulaire
 */

// ============================================================================
// IMPORTS DES MODULES
// ============================================================================

// Core
import { CONFIG, initConfig } from './core/config.js';
import { Events, EVENT_TYPES } from './core/events.js';

// API
import { API } from './api/api-client.js';

// Utils
import { sanitizeHTML, formatCurrency, formatDate, debounce } from './utils/helpers.js';
import { validator, VALIDATION_SCHEMAS } from './utils/validation.js';

// Components
import { notifications } from './components/notifications.js';

// Modules métier (chargement dynamique)
// import { DashboardModule } from './modules/dashboard/dashboard.js';
// import { TransactionsModule } from './modules/transactions/transactions.js';

// ============================================================================
// APPLICATION PRINCIPALE
// ============================================================================

class YAMOApp {
    constructor() {
        this.currentSection = 'dashboard';
        this.modules = new Map();
        this.isInitialized = false;
        
        console.log('🚀 YAMO Phase 2 - Initialisation...');
        this.init();
    }
    
    /**
     * Initialisation de l'application
     */
    async init() {
        try {
            // Détecter le chemin API
            await this.detectAPI();
            
            // Initialiser les composants globaux
            this.initGlobalComponents();
            
            // Charger les modules
            await this.loadModules();
            
            // Configurer les événements
            this.setupEvents();
            
            // Afficher la section par défaut
            this.showSection(this.currentSection);
            
            this.isInitialized = true;
            console.log('✅ YAMO Phase 2 - Initialisé avec succès');
            
            notifications.success('Application YAMO chargée avec succès');
            
        } catch (error) {
            console.error('❌ Erreur lors de l\'initialisation:', error);
            notifications.error('Erreur lors du chargement de l\'application');
        }
    }
    
    /**
     * Détection automatique de l'API
     */
    async detectAPI() {
        console.log('🔍 Détection du chemin API...');
        await initConfig();
        console.log(`🔗 API configurée sur: ${CONFIG.api.base}`);
    }
    
    /**
     * Initialise les composants globaux
     */
    initGlobalComponents() {
        // Sidebar responsive
        this.initSidebar();
        
        // Raccourcis clavier
        this.initKeyboardShortcuts();
        
        // Gestion des erreurs globales
        this.initErrorHandling();
    }
    
    /**
     * Initialise la sidebar responsive
     */
    initSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const toggleBtn = document.getElementById('sidebar-toggle');
        const mainContainer = document.getElementById('main-container');
        
        if (!sidebar) return;
        
        // Toggle sidebar sur mobile
        window.toggleSidebar = () => {
            sidebar.classList.toggle('hidden');
            overlay?.classList.toggle('hidden');
        };
        
        // Fermer sidebar en cliquant sur overlay
        overlay?.addEventListener('click', () => {
            sidebar.classList.add('hidden');
            overlay.classList.add('hidden');
        });
        
        // Responsive automatique
        const handleResize = () => {
            if (window.innerWidth >= 1024) { // lg breakpoint
                sidebar.classList.remove('hidden');
                overlay?.classList.add('hidden');
                mainContainer?.classList.add('ml-64');
            } else {
                sidebar.classList.add('hidden');
                mainContainer?.classList.remove('ml-64');
            }
        };
        
        window.addEventListener('resize', debounce(handleResize, 150));
        handleResize(); // Appel initial
    }
    
    /**
     * Initialise les raccourcis clavier
     */
    initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + K : Ouvrir recherche
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                this.openGlobalSearch();
            }
            
            // Escape : Fermer modals
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });
    }
    
    /**
     * Gestion des erreurs globales
     */
    initErrorHandling() {
        window.addEventListener('error', (event) => {
            console.error('Erreur globale:', event.error);
            notifications.error('Une erreur inattendue s\'est produite');
        });
        
        window.addEventListener('unhandledrejection', (event) => {
            console.error('Promise rejetée:', event.reason);
            notifications.error('Erreur de traitement des données');
        });
    }
    
    /**
     * Charge les modules dynamiquement
     */
    async loadModules() {
        const moduleDefinitions = [
            { name: 'dashboard', path: './modules/dashboard/dashboard.js' },
            { name: 'transactions', path: './modules/transactions/transactions.js' },
            { name: 'tiers', path: './modules/tiers/tiers.js' },
            { name: 'comptes', path: './modules/comptes/comptes.js' },
            { name: 'rapports', path: './modules/rapports/rapports.js' }
        ];
        
        for (const moduleDef of moduleDefinitions) {
            try {
                console.log(`📦 Chargement module: ${moduleDef.name}`);
                
                // Chargement dynamique
                const moduleClass = await import(moduleDef.path);
                const module = new moduleClass.default();
                
                this.modules.set(moduleDef.name, module);
                console.log(`✅ Module ${moduleDef.name} chargé`);
                
            } catch (error) {
                console.warn(`⚠️ Impossible de charger le module ${moduleDef.name}:`, error);
                // Créer un module fallback basique
                this.modules.set(moduleDef.name, this.createFallbackModule(moduleDef.name));
            }
        }
    }
    
    /**
     * Crée un module de fallback basique
     */
    createFallbackModule(name) {
        return {
            name,
            show: () => {
                console.log(`Affichage section ${name} (mode fallback)`);
                document.getElementById(`${name}-section`)?.style.setProperty('display', 'block');
            },
            hide: () => {
                document.getElementById(`${name}-section`)?.style.setProperty('display', 'none');
            },
            init: () => {},
            destroy: () => {}
        };
    }
    
    /**
     * Configure les événements
     */
    setupEvents() {
        // Navigation
        Events.on(EVENT_TYPES.SECTION_CHANGED, (section) => {
            this.currentSection = section;
        });
        
        // API
        Events.on(EVENT_TYPES.API_REQUEST_START, (data) => {
            console.log(`🌐 Requête API: ${data.endpoint}`);
        });
        
        Events.on(EVENT_TYPES.API_REQUEST_ERROR, (data) => {
            console.error(`❌ Erreur API: ${data.endpoint}`, data.error);
            notifications.error(`Erreur de communication: ${data.error.message}`);
        });
    }
    
    /**
     * Affiche une section
     */
    showSection(sectionName) {
        // Cacher toutes les sections
        document.querySelectorAll('.section-content').forEach(section => {
            section.style.display = 'none';
        });
        
        // Retirer les classes actives de la sidebar
        document.querySelectorAll('.sidebar-item').forEach(item => {
            item.classList.remove('sidebar-active');
        });
        
        // Afficher la section demandée
        const targetSection = document.getElementById(`${sectionName}-section`);
        if (targetSection) {
            targetSection.style.display = 'block';
        }
        
        // Activer l'élément de menu correspondant
        const menuItem = document.querySelector(`[onclick="showSection('${sectionName}')"]`);
        if (menuItem) {
            menuItem.classList.add('sidebar-active');
        }
        
        // Initialiser le module si disponible
        const module = this.modules.get(sectionName);
        if (module && typeof module.show === 'function') {
            module.show();
        }
        
        // Émettre l'événement
        Events.emit(EVENT_TYPES.SECTION_CHANGED, sectionName);
        
        console.log(`📍 Section active: ${sectionName}`);
    }
    
    /**
     * Ouvre la recherche globale
     */
    openGlobalSearch() {
        // À implémenter : modal de recherche globale
        console.log('🔍 Recherche globale (à implémenter)');
    }
    
    /**
     * Ferme toutes les modals
     */
    closeAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
            modal.classList.remove('active');
        });
    }
}

// ============================================================================
// INITIALISATION ET EXPOSITION GLOBALE
// ============================================================================

// Variables globales pour rétrocompatibilité
window.currentSection = 'dashboard';
window.API_BASE = CONFIG.api.base;

// Fonctions utilitaires globales
window.sanitizeHTML = sanitizeHTML;
window.formatCurrency = formatCurrency;
window.formatDate = formatDate;

// Instance principale
let app;

// Initialisation au chargement du DOM
document.addEventListener('DOMContentLoaded', () => {
    app = new YAMOApp();
    window.yamoApp = app;
});

// Fonctions de navigation globales (rétrocompatibilité)
window.showSection = (sectionName) => {
    if (app && app.isInitialized) {
        app.showSection(sectionName);
    } else {
        // Fallback si l'app n'est pas encore initialisée
        setTimeout(() => window.showSection(sectionName), 100);
    }
};

// Export pour les modules ES6
export { app as default };

console.log('📱 YAMO Phase 2 - Module principal chargé');
