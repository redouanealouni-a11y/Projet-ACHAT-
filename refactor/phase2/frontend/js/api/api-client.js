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
