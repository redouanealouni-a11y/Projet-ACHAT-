/**
 * Configuration globale de l'application YAMO
 * @module Config
 */

export const CONFIG = {
    // Configuration API
    api: {
        base: './api', // Valeur par défaut, sera mise à jour dynamiquement
        timeout: 10000,
        retries: 3
    },
    
    // Configuration UI
    ui: {
        animationDuration: 300,
        toastDuration: 5000,
        tablePageSize: 20,
        dateFormat: 'DD/MM/YYYY',
        currencyFormat: {
            style: 'currency',
            currency: 'EUR',
            minimumFractionDigits: 2
        }
    },
    
    // Configuration des graphiques
    charts: {
        colors: {
            primary: '#2563eb',
            secondary: '#10b981',
            accent: '#f59e0b',
            danger: '#ef4444',
            success: '#22c55e',
            warning: '#f59e0b',
            info: '#3b82f6'
        },
        defaultOptions: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    },
    
    // Configuration validation
    validation: {
        rules: {
            amount: {
                min: 0.01,
                max: 999999.99
            },
            description: {
                minLength: 3,
                maxLength: 255
            }
        }
    }
};

/**
 * Détecte automatiquement le chemin API correct
 * @returns {string} Le chemin API détecté
 */
function detectAPIPath() {
    const possiblePaths = [
        './api',
        'api',
        '../api',
        './test-repo-feature-comprehensive-improvements/api'
    ];
    
    // Version synchrone avec XMLHttpRequest
    for (const path of possiblePaths) {
        try {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', `${path}/tiers.php`, false); // Synchrone
            xhr.send();
            if (xhr.status !== 404) {
                console.log(`✅ Chemin API détecté: ${path}`);
                return path;
            }
        } catch (error) {
            // Continuer avec le chemin suivant
        }
    }
    
    console.warn('⚠️ Aucun chemin API valide détecté, utilisation du défaut');
    return './api';
}

/**
 * Initialise la configuration de manière asynchrone
 * @returns {Promise<void>}
 */
export async function initConfig() {
    try {
        const detectedPath = await detectAPIPathAsync();
        CONFIG.api.base = detectedPath;
        console.log('🔧 Configuration initialisée avec succès');
    } catch (error) {
        console.warn('⚠️ Erreur lors de la détection API, utilisation du défaut:', error);
    }
}

/**
 * Version asynchrone de la détection API
 * @returns {Promise<string>}
 */
async function detectAPIPathAsync() {
    const possiblePaths = [
        './api',
        'api',
        '../api',
        './test-repo-feature-comprehensive-improvements/api'
    ];
    
    for (const path of possiblePaths) {
        try {
            const response = await fetch(`${path}/tiers.php`, { method: 'GET' });
            if (response.status !== 404) {
                console.log(`✅ Chemin API détecté (async): ${path}`);
                return path;
            }
        } catch (error) {
            // Continuer avec le chemin suivant
        }
    }
    
    console.warn('⚠️ Aucun chemin API valide détecté (async), utilisation du défaut');
    return './api';
}

export default CONFIG;
