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
