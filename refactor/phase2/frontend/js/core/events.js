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
