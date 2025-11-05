/**
 * Configuration globale pour les tests Vitest
 */

// Mocks globaux
global.fetch = vi.fn();

// Mock des APIs DOM manquantes dans l'environnement de test
Object.defineProperty(window, 'matchMedia', {
  writable: true,
  value: vi.fn().mockImplementation(query => ({
    matches: false,
    media: query,
    onchange: null,
    addListener: vi.fn(),
    removeListener: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })),
});

// Mock de localStorage
const localStorageMock = {
  getItem: vi.fn(),
  setItem: vi.fn(),
  removeItem: vi.fn(),
  clear: vi.fn(),
};
Object.defineProperty(window, 'localStorage', {
  value: localStorageMock
});

// Mock de Chart.js
global.Chart = {
  register: vi.fn(),
  defaults: {},
  Chart: vi.fn()
};

console.log('🧪 Tests setup configuré');
