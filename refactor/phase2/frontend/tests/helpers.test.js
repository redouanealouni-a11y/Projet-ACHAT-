/**
 * Tests pour les fonctions utilitaires
 */

import { describe, it, expect } from 'vitest';
import { formatCurrency, formatDate, sanitizeHTML } from '../js/utils/helpers.js';

describe('Helpers Utils', () => {
  describe('formatCurrency', () => {
    it('formate correctement les montants en euros', () => {
      expect(formatCurrency(1234.56)).toBe('1 234,56 €');
      expect(formatCurrency(0)).toBe('0,00 €');
      expect(formatCurrency(999999.99)).toBe('999 999,99 €');
    });
  });
  
  describe('formatDate', () => {
    it('formate les dates au format français', () => {
      const date = new Date('2024-01-15');
      expect(formatDate(date)).toBe('15/01/2024');
    });
    
    it('gère les dates invalides', () => {
      expect(formatDate('invalid')).toBe('Date invalide');
    });
  });
  
  describe('sanitizeHTML', () => {
    it('échappe les caractères dangereux', () => {
      expect(sanitizeHTML('<script>alert("xss")</script>'))
        .toBe('&lt;script&gt;alert("xss")&lt;/script&gt;');
    });
    
    it('gère les valeurs nulles', () => {
      expect(sanitizeHTML(null)).toBe('');
      expect(sanitizeHTML(undefined)).toBe('');
    });
  });
});
