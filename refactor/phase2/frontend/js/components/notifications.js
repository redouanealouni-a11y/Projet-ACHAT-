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
