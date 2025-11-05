#!/bin/bash

# ============================================================================
# MODULARISATION JAVASCRIPT AVANCÉE - PHASE 2 ÉTAPE 1.3
# ============================================================================
# Auteur: MiniMax Agent
# Date: 2025-11-04
# Description: Modularise main.js en modules ES6 organisés
# ============================================================================

set -euo pipefail

# === VARIABLES ===
readonly SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
readonly PHASE2_DIR="$SCRIPT_DIR/phase2"
readonly JS_DIR="$PHASE2_DIR/frontend/js"
readonly LOG_FILE="$SCRIPT_DIR/logs/modularize_js_$(date +%Y%m%d_%H%M%S).log"

# Couleurs
readonly GREEN='\033[0;32m'
readonly BLUE='\033[0;34m'
readonly YELLOW='\033[1;33m'
readonly NC='\033[0m'

# === FONCTIONS ===

log() {
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    echo -e "[$timestamp] $*" | tee -a "$LOG_FILE"
}

info() { log "${BLUE}[INFO]${NC} $*"; }
success() { log "${GREEN}[SUCCESS]${NC} $*"; }
warn() { log "${YELLOW}[WARN]${NC} $*"; }

# Créer la structure JavaScript modulaire
create_js_structure() {
    info "📁 Création de la structure JavaScript modulaire..."
    
    mkdir -p "$JS_DIR"/{core,modules,components,utils,api}
    mkdir -p "$JS_DIR/modules"/{dashboard,transactions,tiers,comptes,rapports}
    mkdir -p "$JS_DIR/components"/{modals,forms,tables,charts}
    mkdir -p "$JS_DIR/utils"
    mkdir -p "$JS_DIR/api"
    
    success "Structure JavaScript créée"
}

# Créer le module de configuration
create_config_module() {
    info "⚙️ Création du module de configuration..."
    
    cat > "$JS_DIR/core/config.js" << 'EOF'
/**
 * Configuration globale de l'application YAMO
 * @module Config
 */

export const CONFIG = {
    // Configuration API
    api: {
        base: detectAPIPath(),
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
async function detectAPIPath() {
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

export default CONFIG;
EOF
    
    success "Module config créé: core/config.js"
}

# Créer le système d'événements
create_event_system() {
    info "📡 Création du système d'événements..."
    
    cat > "$JS_DIR/core/events.js" << 'EOF'
/**
 * Système d'événements global pour la communication entre modules
 * @module Events
 */

class EventManager {
    constructor() {
        this.events = new Map();
    }
    
    /**
     * S'abonner à un événement
     * @param {string} eventName - Nom de l'événement
     * @param {Function} callback - Fonction de callback
     * @param {Object} context - Contexte d'exécution
     */
    on(eventName, callback, context = null) {
        if (!this.events.has(eventName)) {
            this.events.set(eventName, []);
        }
        
        this.events.get(eventName).push({
            callback,
            context,
            id: this.generateId()
        });
        
        console.log(`📡 Événement "${eventName}" écouté`);
    }
    
    /**
     * Se désabonner d'un événement
     * @param {string} eventName - Nom de l'événement
     * @param {Function} callback - Fonction de callback
     */
    off(eventName, callback) {
        if (!this.events.has(eventName)) return;
        
        const listeners = this.events.get(eventName);
        const index = listeners.findIndex(listener => listener.callback === callback);
        
        if (index !== -1) {
            listeners.splice(index, 1);
            console.log(`📡 Désabonnement événement "${eventName}"`);
        }
    }
    
    /**
     * Émettre un événement
     * @param {string} eventName - Nom de l'événement
     * @param {*} data - Données à transmettre
     */
    emit(eventName, data = null) {
        if (!this.events.has(eventName)) return;
        
        const listeners = this.events.get(eventName);
        console.log(`📡 Émission événement "${eventName}" vers ${listeners.length} écouteurs`);
        
        listeners.forEach(listener => {
            try {
                if (listener.context) {
                    listener.callback.call(listener.context, data);
                } else {
                    listener.callback(data);
                }
            } catch (error) {
                console.error(`❌ Erreur lors de l'exécution du callback pour "${eventName}":`, error);
            }
        });
    }
    
    /**
     * Génère un ID unique
     * @returns {string}
     */
    generateId() {
        return Date.now().toString(36) + Math.random().toString(36).substr(2);
    }
    
    /**
     * Nettoie tous les événements
     */
    clear() {
        this.events.clear();
        console.log('📡 Tous les événements ont été nettoyés');
    }
}

// Instance globale
export const Events = new EventManager();

// Événements prédéfinis
export const EVENT_TYPES = {
    // Navigation
    SECTION_CHANGED: 'section:changed',
    
    // Données
    TRANSACTION_CREATED: 'transaction:created',
    TRANSACTION_UPDATED: 'transaction:updated', 
    TRANSACTION_DELETED: 'transaction:deleted',
    
    // UI
    MODAL_OPENED: 'modal:opened',
    MODAL_CLOSED: 'modal:closed',
    NOTIFICATION_SHOW: 'notification:show',
    
    // API
    API_REQUEST_START: 'api:request:start',
    API_REQUEST_SUCCESS: 'api:request:success',
    API_REQUEST_ERROR: 'api:request:error',
    
    // Filtres
    FILTERS_APPLIED: 'filters:applied',
    FILTERS_RESET: 'filters:reset'
};

export default Events;
EOF
    
    success "Système d'événements créé: core/events.js"
}

# Créer les utilitaires
create_utilities() {
    info "🛠️ Création des utilitaires JavaScript..."
    
    # Utilitaires généraux
    cat > "$JS_DIR/utils/helpers.js" << 'EOF'
/**
 * Fonctions utilitaires générales
 * @module Helpers
 */

/**
 * Sanitise une chaîne pour prévenir les attaques XSS
 * @param {string} str - Chaîne à sanitiser
 * @returns {string} Chaîne sanitisée
 */
export function sanitizeHTML(str) {
    if (str === null || str === undefined) {
        return '';
    }
    const temp = document.createElement('div');
    temp.textContent = String(str);
    return temp.innerHTML;
}

/**
 * Formate un montant en devise
 * @param {number} amount - Montant à formater
 * @param {string} currency - Code devise (défaut: EUR)
 * @returns {string} Montant formaté
 */
export function formatCurrency(amount, currency = 'EUR') {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: currency
    }).format(amount);
}

/**
 * Formate une date
 * @param {Date|string} date - Date à formater
 * @param {string} format - Format (défaut: DD/MM/YYYY)
 * @returns {string} Date formatée
 */
export function formatDate(date, format = 'DD/MM/YYYY') {
    const d = new Date(date);
    if (isNaN(d.getTime())) return 'Date invalide';
    
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    
    switch (format) {
        case 'DD/MM/YYYY':
            return `${day}/${month}/${year}`;
        case 'YYYY-MM-DD':
            return `${year}-${month}-${day}`;
        case 'DD MMM YYYY':
            const monthNames = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun',
                              'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
            return `${day} ${monthNames[d.getMonth()]} ${year}`;
        default:
            return d.toLocaleDateString('fr-FR');
    }
}

/**
 * Génère un ID unique
 * @returns {string}
 */
export function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

/**
 * Debounce une fonction
 * @param {Function} func - Fonction à debouncer
 * @param {number} wait - Délai en ms
 * @returns {Function}
 */
export function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Vérifie si un élément est visible dans le viewport
 * @param {HTMLElement} element 
 * @returns {boolean}
 */
export function isInViewport(element) {
    const rect = element.getBoundingClientRect();
    return (
        rect.top >= 0 &&
        rect.left >= 0 &&
        rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
        rect.right <= (window.innerWidth || document.documentElement.clientWidth)
    );
}

/**
 * Animation de scroll fluide vers un élément
 * @param {HTMLElement|string} target - Élément ou sélecteur
 * @param {number} offset - Décalage en pixels
 */
export function scrollToElement(target, offset = 0) {
    const element = typeof target === 'string' ? document.querySelector(target) : target;
    if (!element) return;
    
    const elementPosition = element.getBoundingClientRect().top;
    const offsetPosition = elementPosition + window.pageYOffset - offset;
    
    window.scrollTo({
        top: offsetPosition,
        behavior: 'smooth'
    });
}

/**
 * Copie du texte dans le presse-papiers
 * @param {string} text 
 * @returns {Promise<boolean>}
 */
export async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch (err) {
        // Fallback pour les navigateurs plus anciens
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            return true;
        } catch (err) {
            return false;
        } finally {
            document.body.removeChild(textArea);
        }
    }
}
EOF
    
    # Utilitaires de validation
    cat > "$JS_DIR/utils/validation.js" << 'EOF'
/**
 * Système de validation modulaire
 * @module Validation
 */

/**
 * Règles de validation prédéfinies
 */
export const VALIDATION_RULES = {
    required: (value) => {
        return value !== null && value !== undefined && String(value).trim() !== '';
    },
    
    email: (value) => {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(value);
    },
    
    numeric: (value) => {
        return !isNaN(parseFloat(value)) && isFinite(value);
    },
    
    positive: (value) => {
        return parseFloat(value) > 0;
    },
    
    minLength: (min) => (value) => {
        return String(value).length >= min;
    },
    
    maxLength: (max) => (value) => {
        return String(value).length <= max;
    },
    
    min: (min) => (value) => {
        return parseFloat(value) >= min;
    },
    
    max: (max) => (value) => {
        return parseFloat(value) <= max;
    }
};

/**
 * Messages d'erreur par défaut
 */
export const ERROR_MESSAGES = {
    required: 'Ce champ est obligatoire',
    email: 'Adresse email invalide',
    numeric: 'Veuillez saisir un nombre valide',
    positive: 'La valeur doit être positive',
    minLength: (min) => `Minimum ${min} caractères requis`,
    maxLength: (max) => `Maximum ${max} caractères autorisés`,
    min: (min) => `La valeur minimale est ${min}`,
    max: (max) => `La valeur maximale est ${max}`
};

/**
 * Classe de validation
 */
export class Validator {
    constructor() {
        this.rules = { ...VALIDATION_RULES };
        this.messages = { ...ERROR_MESSAGES };
    }
    
    /**
     * Ajoute une règle de validation personnalisée
     * @param {string} name - Nom de la règle
     * @param {Function} rule - Fonction de validation
     * @param {string} message - Message d'erreur
     */
    addRule(name, rule, message) {
        this.rules[name] = rule;
        this.messages[name] = message;
    }
    
    /**
     * Valide une valeur selon des règles
     * @param {*} value - Valeur à valider
     * @param {Array} rules - Règles à appliquer
     * @returns {Object} Résultat de validation
     */
    validate(value, rules) {
        const errors = [];
        
        for (const rule of rules) {
            let ruleName, ruleParams = [];
            
            if (typeof rule === 'string') {
                ruleName = rule;
            } else if (typeof rule === 'object') {
                ruleName = rule.name;
                ruleParams = rule.params || [];
            }
            
            const validationFunction = this.rules[ruleName];
            if (!validationFunction) {
                console.warn(`Règle de validation inconnue: ${ruleName}`);
                continue;
            }
            
            let isValid;
            if (ruleParams.length > 0) {
                isValid = validationFunction(...ruleParams)(value);
            } else {
                isValid = validationFunction(value);
            }
            
            if (!isValid) {
                const message = typeof this.messages[ruleName] === 'function' 
                    ? this.messages[ruleName](...ruleParams)
                    : this.messages[ruleName];
                errors.push(message);
            }
        }
        
        return {
            isValid: errors.length === 0,
            errors
        };
    }
    
    /**
     * Valide un formulaire complet
     * @param {Object} data - Données du formulaire
     * @param {Object} schema - Schéma de validation
     * @returns {Object} Résultat de validation
     */
    validateForm(data, schema) {
        const results = {};
        let isFormValid = true;
        
        for (const [field, rules] of Object.entries(schema)) {
            const fieldValue = data[field];
            const result = this.validate(fieldValue, rules);
            
            results[field] = result;
            if (!result.isValid) {
                isFormValid = false;
            }
        }
        
        return {
            isValid: isFormValid,
            fields: results
        };
    }
}

// Instance globale
export const validator = new Validator();

// Schémas de validation prédéfinis pour YAMO
export const VALIDATION_SCHEMAS = {
    transaction: {
        type: ['required'],
        description: ['required', { name: 'minLength', params: [3] }],
        amount: ['required', 'numeric', 'positive'],
        date: ['required']
    },
    
    tiers: {
        nom: ['required', { name: 'minLength', params: [2] }],
        email: ['email'],
        telephone: [{ name: 'minLength', params: [10] }]
    },
    
    compte: {
        nom: ['required', { name: 'minLength', params: [3] }],
        type: ['required'],
        solde_initial: ['numeric']
    }
};

export default validator;
EOF
    
    success "Utilitaires créés: helpers.js et validation.js"
}

# Créer le gestionnaire d'API
create_api_manager() {
    info "🌐 Création du gestionnaire d'API..."
    
    cat > "$JS_DIR/api/api-client.js" << 'EOF'
/**
 * Client API unifié pour YAMO
 * @module APIClient
 */

import { CONFIG } from '../core/config.js';
import { Events, EVENT_TYPES } from '../core/events.js';

/**
 * Client API avec gestion d'erreurs et retry automatique
 */
class APIClient {
    constructor() {
        this.baseURL = CONFIG.api.base;
        this.timeout = CONFIG.api.timeout;
        this.retries = CONFIG.api.retries;
    }
    
    /**
     * Requête HTTP générique
     * @param {string} endpoint - Endpoint API
     * @param {Object} options - Options de la requête
     * @returns {Promise<Object>}
     */
    async request(endpoint, options = {}) {
        const url = `${this.baseURL}/${endpoint}`;
        const config = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            ...options
        };
        
        Events.emit(EVENT_TYPES.API_REQUEST_START, { endpoint, options });
        
        for (let attempt = 0; attempt <= this.retries; attempt++) {
            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), this.timeout);
                
                const response = await fetch(url, {
                    ...config,
                    signal: controller.signal
                });
                
                clearTimeout(timeoutId);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                
                Events.emit(EVENT_TYPES.API_REQUEST_SUCCESS, { endpoint, data });
                return data;
                
            } catch (error) {
                console.warn(`Tentative ${attempt + 1}/${this.retries + 1} échouée pour ${endpoint}:`, error.message);
                
                if (attempt === this.retries) {
                    Events.emit(EVENT_TYPES.API_REQUEST_ERROR, { endpoint, error });
                    throw error;
                }
                
                // Délai exponentiel entre les tentatives
                await this.delay(Math.pow(2, attempt) * 1000);
            }
        }
    }
    
    /**
     * Requête GET
     * @param {string} endpoint 
     * @param {Object} params 
     * @returns {Promise<Object>}
     */
    async get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = queryString ? `${endpoint}?${queryString}` : endpoint;
        
        return this.request(url, { method: 'GET' });
    }
    
    /**
     * Requête POST
     * @param {string} endpoint 
     * @param {Object} data 
     * @returns {Promise<Object>}
     */
    async post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }
    
    /**
     * Requête PUT
     * @param {string} endpoint 
     * @param {Object} data 
     * @returns {Promise<Object>}
     */
    async put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }
    
    /**
     * Requête DELETE
     * @param {string} endpoint 
     * @returns {Promise<Object>}
     */
    async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
    
    /**
     * Upload de fichier
     * @param {string} endpoint 
     * @param {FormData} formData 
     * @returns {Promise<Object>}
     */
    async upload(endpoint, formData) {
        return this.request(endpoint, {
            method: 'POST',
            body: formData,
            headers: {} // Laisser le navigateur gérer Content-Type pour FormData
        });
    }
    
    /**
     * Délai d'attente
     * @param {number} ms 
     * @returns {Promise}
     */
    delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

// Instance globale
export const apiClient = new APIClient();

/**
 * Services API spécialisés
 */
export const API = {
    // Transactions
    transactions: {
        getAll: (filters = {}) => apiClient.get('transactions.php', filters),
        getById: (id) => apiClient.get(`transactions.php?id=${id}`),
        create: (data) => apiClient.post('transactions.php', data),
        update: (id, data) => apiClient.put('transactions.php', { ...data, id }),
        delete: (id) => apiClient.delete(`transactions.php?id=${id}`),
        getStats: () => apiClient.get('transactions.php?action=stats')
    },
    
    // Tiers
    tiers: {
        getAll: (type = '') => apiClient.get('tiers.php', { type }),
        getById: (id) => apiClient.get(`tiers.php?id=${id}`),
        create: (data) => apiClient.post('tiers.php', data),
        update: (id, data) => apiClient.put('tiers.php', { ...data, id }),
        delete: (id) => apiClient.delete(`tiers.php?id=${id}`)
    },
    
    // Comptes
    comptes: {
        getAll: (type = '') => apiClient.get('comptes.php', { type }),
        getById: (id) => apiClient.get(`comptes.php?id=${id}`),
        create: (data) => apiClient.post('comptes.php', data),
        update: (id, data) => apiClient.put('comptes.php', { ...data, id }),
        delete: (id) => apiClient.delete(`comptes.php?id=${id}`)
    },
    
    // Catégories
    categories: {
        getAll: () => apiClient.get('categories.php'),
        create: (data) => apiClient.post('categories.php', data),
        update: (id, data) => apiClient.put('categories.php', { ...data, id }),
        delete: (id) => apiClient.delete(`categories.php?id=${id}`)
    },
    
    // Upload
    upload: (file) => {
        const formData = new FormData();
        formData.append('document', file);
        return apiClient.upload('upload_document.php', formData);
    }
};

export default API;
EOF
    
    success "Gestionnaire d'API créé: api/api-client.js"
}

# Créer le gestionnaire de notifications
create_notification_system() {
    info "🔔 Création du système de notifications..."
    
    cat > "$JS_DIR/components/notifications.js" << 'EOF'
/**
 * Système de notifications toast
 * @module Notifications
 */

/**
 * Types de notifications
 */
export const NOTIFICATION_TYPES = {
    SUCCESS: 'success',
    ERROR: 'error',
    WARNING: 'warning',
    INFO: 'info'
};

/**
 * Gestionnaire de notifications
 */
class NotificationManager {
    constructor() {
        this.container = null;
        this.notifications = new Map();
        this.init();
    }
    
    /**
     * Initialise le système de notifications
     */
    init() {
        // Créer le conteneur s'il n'existe pas
        this.container = document.getElementById('notifications-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'notifications-container';
            this.container.className = 'fixed top-4 right-4 z-50 space-y-2';
            document.body.appendChild(this.container);
        }
    }
    
    /**
     * Affiche une notification
     * @param {string} message - Message à afficher
     * @param {string} type - Type de notification
     * @param {number} duration - Durée d'affichage en ms
     * @param {Object} options - Options supplémentaires
     * @returns {string} ID de la notification
     */
    show(message, type = NOTIFICATION_TYPES.INFO, duration = 5000, options = {}) {
        const id = this.generateId();
        const notification = this.createNotificationElement(id, message, type, options);
        
        this.container.appendChild(notification);
        this.notifications.set(id, { element: notification, timer: null });
        
        // Animation d'entrée
        requestAnimationFrame(() => {
            notification.classList.add('notification-enter');
        });
        
        // Auto-fermeture
        if (duration > 0) {
            const timer = setTimeout(() => {
                this.hide(id);
            }, duration);
            
            this.notifications.get(id).timer = timer;
        }
        
        return id;
    }
    
    /**
     * Cache une notification
     * @param {string} id - ID de la notification
     */
    hide(id) {
        const notification = this.notifications.get(id);
        if (!notification) return;
        
        // Nettoyer le timer
        if (notification.timer) {
            clearTimeout(notification.timer);
        }
        
        // Animation de sortie
        notification.element.classList.add('notification-exit');
        
        setTimeout(() => {
            if (notification.element.parentNode) {
                notification.element.parentNode.removeChild(notification.element);
            }
            this.notifications.delete(id);
        }, 300);
    }
    
    /**
     * Crée l'élément DOM d'une notification
     * @param {string} id 
     * @param {string} message 
     * @param {string} type 
     * @param {Object} options 
     * @returns {HTMLElement}
     */
    createNotificationElement(id, message, type, options) {
        const notification = document.createElement('div');
        notification.id = `notification-${id}`;
        notification.className = `notification notification-${type}`;
        
        const icon = this.getIcon(type);
        const closeButton = options.closable !== false ? this.createCloseButton(id) : '';
        
        notification.innerHTML = `
            <div class="notification-content">
                <div class="notification-icon">${icon}</div>
                <div class="notification-message">${message}</div>
                ${closeButton}
            </div>
        `;
        
        return notification;
    }
    
    /**
     * Crée le bouton de fermeture
     * @param {string} id 
     * @returns {string}
     */
    createCloseButton(id) {
        return `
            <button class="notification-close" onclick="window.notifications.hide('${id}')">
                <i class="fas fa-times"></i>
            </button>
        `;
    }
    
    /**
     * Retourne l'icône selon le type
     * @param {string} type 
     * @returns {string}
     */
    getIcon(type) {
        const icons = {
            [NOTIFICATION_TYPES.SUCCESS]: '<i class="fas fa-check-circle"></i>',
            [NOTIFICATION_TYPES.ERROR]: '<i class="fas fa-exclamation-circle"></i>',
            [NOTIFICATION_TYPES.WARNING]: '<i class="fas fa-exclamation-triangle"></i>',
            [NOTIFICATION_TYPES.INFO]: '<i class="fas fa-info-circle"></i>'
        };
        
        return icons[type] || icons[NOTIFICATION_TYPES.INFO];
    }
    
    /**
     * Génère un ID unique
     * @returns {string}
     */
    generateId() {
        return Date.now().toString(36) + Math.random().toString(36).substr(2);
    }
    
    /**
     * Méthodes de raccourci
     */
    success(message, duration, options) {
        return this.show(message, NOTIFICATION_TYPES.SUCCESS, duration, options);
    }
    
    error(message, duration, options) {
        return this.show(message, NOTIFICATION_TYPES.ERROR, duration, options);
    }
    
    warning(message, duration, options) {
        return this.show(message, NOTIFICATION_TYPES.WARNING, duration, options);
    }
    
    info(message, duration, options) {
        return this.show(message, NOTIFICATION_TYPES.INFO, duration, options);
    }
    
    /**
     * Efface toutes les notifications
     */
    clear() {
        this.notifications.forEach((notification, id) => {
            this.hide(id);
        });
    }
}

// Instance globale
export const notifications = new NotificationManager();

// Ajouter les styles CSS si pas déjà présents
if (!document.getElementById('notification-styles')) {
    const styles = document.createElement('style');
    styles.id = 'notification-styles';
    styles.textContent = `
        .notification {
            min-width: 300px;
            max-width: 500px;
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transform: translateX(100%);
            opacity: 0;
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        
        .notification-enter {
            transform: translateX(0);
            opacity: 1;
        }
        
        .notification-exit {
            transform: translateX(100%);
            opacity: 0;
        }
        
        .notification-content {
            display: flex;
            align-items: center;
            padding: 1rem;
        }
        
        .notification-icon {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }
        
        .notification-message {
            flex: 1;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .notification-close {
            margin-left: 0.75rem;
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            transition: color 0.2s;
        }
        
        .notification-close:hover {
            color: #6b7280;
        }
        
        .notification-success {
            border-left-color: #10b981;
        }
        
        .notification-success .notification-icon {
            color: #10b981;
        }
        
        .notification-error {
            border-left-color: #ef4444;
        }
        
        .notification-error .notification-icon {
            color: #ef4444;
        }
        
        .notification-warning {
            border-left-color: #f59e0b;
        }
        
        .notification-warning .notification-icon {
            color: #f59e0b;
        }
        
        .notification-info {
            border-left-color: #3b82f6;
        }
        
        .notification-info .notification-icon {
            color: #3b82f6;
        }
    `;
    document.head.appendChild(styles);
}

// Exposer globalement
window.notifications = notifications;

export default notifications;
EOF
    
    success "Système de notifications créé: components/notifications.js"
}

# Créer le module principal refactorisé
create_main_module() {
    info "🎯 Création du module principal refactorisé..."
    
    cat > "$JS_DIR/main.js" << 'EOF'
/**
 * YAMO - Module Principal Refactorisé Phase 2
 * Point d'entrée de l'application avec architecture modulaire
 */

// ============================================================================
// IMPORTS DES MODULES
// ============================================================================

// Core
import { CONFIG } from './core/config.js';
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
        // La détection est déjà faite dans config.js
        // Ici on peut ajouter des vérifications supplémentaires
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
EOF
    
    success "Module principal refactorisé créé: main.js"
}

# Créer la documentation de migration
create_migration_documentation() {
    info "📋 Création de la documentation de migration JavaScript..."
    
    cat > "$JS_DIR/JAVASCRIPT_MIGRATION.md" << 'EOF'
# Migration JavaScript - Phase 2

## Architecture Avant vs Après

### 🔴 Avant (main.js monolithique)
- **9,387 lignes** dans un seul fichier
- **Variables globales** dispersées
- **Code dupliqué** pour validations et API
- **Pas de système d'événements** structuré
- **Difficile à tester** et maintenir

### ✅ Après (Architecture modulaire)

```
js/
├── core/
│   ├── config.js           # Configuration centralisée
│   └── events.js           # Système d'événements
├── api/
│   └── api-client.js       # Client API unifié avec retry
├── utils/
│   ├── helpers.js          # Fonctions utilitaires
│   └── validation.js       # Système de validation
├── components/
│   └── notifications.js    # Système de notifications toast
├── modules/
│   ├── dashboard/          # Module tableau de bord
│   ├── transactions/       # Module transactions
│   ├── tiers/             # Module tiers
│   ├── comptes/           # Module comptes
│   └── rapports/          # Module rapports
└── main.js                # Point d'entrée refactorisé
```

## Nouvelles Fonctionnalités

### 🎯 Configuration Centralisée
```javascript
import { CONFIG } from './core/config.js';

// Accès aux paramètres
const apiBase = CONFIG.api.base;
const timeout = CONFIG.api.timeout;
```

### 📡 Système d'Événements
```javascript
import { Events, EVENT_TYPES } from './core/events.js';

// Écouter un événement
Events.on(EVENT_TYPES.TRANSACTION_CREATED, (data) => {
    console.log('Nouvelle transaction:', data);
});

// Émettre un événement
Events.emit(EVENT_TYPES.TRANSACTION_CREATED, transaction);
```

### 🌐 API Client Unifié
```javascript
import { API } from './api/api-client.js';

// Utilisation simple
const transactions = await API.transactions.getAll();
const newTransaction = await API.transactions.create(data);
```

### ✅ Validation Modulaire
```javascript
import { validator, VALIDATION_SCHEMAS } from './utils/validation.js';

// Valider un formulaire
const result = validator.validateForm(formData, VALIDATION_SCHEMAS.transaction);
if (result.isValid) {
    // Traitement...
}
```

### 🔔 Notifications Toast
```javascript
import { notifications } from './components/notifications.js';

// Afficher des notifications
notifications.success('Transaction créée avec succès');
notifications.error('Erreur lors de la sauvegarde');
```

## Avantages de la Migration

### 🚀 Performance
- **Chargement modulaire** - modules chargés à la demande
- **Tree shaking** - élimination du code mort
- **Cache optimisé** - modules indépendants cachés séparément

### 🔧 Maintenabilité
- **Séparation des responsabilités** claire
- **Code réutilisable** entre modules
- **Tests unitaires** facilités
- **Debugging** simplifié

### 📈 Évolutivité
- **Ajout de modules** sans impact sur l'existant
- **Mise à jour progressive** possible
- **Architecture modulaire** scalable

### 👥 Collaboration
- **Travail en parallèle** sur différents modules
- **Conflits Git** réduits
- **Code review** plus ciblées

## Compatibilité et Migration

### 🔄 Rétrocompatibilité
- **Fonctions globales maintenues** pour l'ancien code
- **Variables globales préservées** temporairement
- **Migration progressive** possible

### 📝 Plan de Migration
1. ✅ **Phase 2.1** - Architecture modulaire mise en place
2. **Phase 2.2** - Migration module dashboard
3. **Phase 2.3** - Migration module transactions
4. **Phase 2.4** - Migration autres modules
5. **Phase 2.5** - Nettoyage code legacy

### 🧪 Tests
- **Tests unitaires** par module
- **Tests d'intégration** entre modules
- **Tests de régression** pour s'assurer de la compatibilité

## Usage

### Import ES6
```javascript
import { API } from './api/api-client.js';
import { notifications } from './components/notifications.js';
```

### Utilisation Legacy (temporaire)
```javascript
// Fonctions globales toujours disponibles
window.showSection('dashboard');
window.formatCurrency(1234.56);
```

### Événements
```javascript
// Nouveau système
Events.on('transaction:created', handleNewTransaction);

// Legacy (à migrer)
// Code directement couplé
```

## Prochaines Étapes

1. **Développement des modules métier** spécialisés
2. **Système de build** avec Webpack/Vite
3. **Tests automatisés** pour chaque module
4. **Documentation API** des modules
5. **Migration complète** vers ES6 modules

---
*Refactoring JavaScript Phase 2 - Étape 1.3*
*Architecture modulaire ES6 avec rétrocompatibilité*
EOF
    
    success "Documentation de migration créée: JAVASCRIPT_MIGRATION.md"
}

# Fonction principale
main() {
    info "⚡ Début de la modularisation JavaScript avancée"
    
    create_js_structure
    create_config_module
    create_event_system
    create_utilities
    create_api_manager
    create_notification_system
    create_main_module
    create_migration_documentation
    
    # Créer un fichier marqueur de complétion
    touch "$JS_DIR/.completed"
    
    success "🎉 Modularisation JavaScript terminée avec succès!"
    echo -e "\n${GREEN}Modules créés:${NC}"
    find "$JS_DIR" -name "*.js" | sort
    
    echo -e "\n${BLUE}Architecture:${NC}"
    tree "$JS_DIR" 2>/dev/null || find "$JS_DIR" -type f | sort
    
    echo -e "\n${YELLOW}Prochaine étape:${NC} Configuration du système de build"
}

# Exécuter si script appelé directement
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi