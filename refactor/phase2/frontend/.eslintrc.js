module.exports = {
  env: {
    browser: true,
    es2021: true,
    node: true
  },
  extends: [
    'eslint:recommended'
  ],
  parserOptions: {
    ecmaVersion: 'latest',
    sourceType: 'module'
  },
  globals: {
    // Variables globales YAMO
    'yamoApp': 'readonly',
    'API_BASE': 'writable',
    'currentSection': 'writable',
    'sanitizeHTML': 'readonly',
    'formatCurrency': 'readonly',
    'formatDate': 'readonly',
    'notifications': 'readonly',
    
    // Libraries externes
    'Chart': 'readonly',
    'jsPDF': 'readonly',
    'XLSX': 'readonly'
  },
  rules: {
    // Erreurs importantes
    'no-undef': 'error',
    'no-unused-vars': 'warn',
    'no-console': 'off', // Autorisé pour le développement
    
    // Style de code
    'indent': ['error', 2],
    'linebreak-style': ['error', 'unix'],
    'quotes': ['error', 'single'],
    'semi': ['error', 'always'],
    
    // Bonnes pratiques
    'no-var': 'error',
    'prefer-const': 'error',
    'prefer-arrow-callback': 'error',
    'arrow-spacing': 'error',
    
    // ES6+
    'no-duplicate-imports': 'error',
    'prefer-template': 'error',
    'template-curly-spacing': 'error',
    
    // Fonctions
    'function-paren-newline': ['error', 'consistent'],
    'space-before-function-paren': ['error', 'never'],
    
    // Objets et tableaux
    'object-curly-spacing': ['error', 'always'],
    'array-bracket-spacing': ['error', 'never'],
    'comma-dangle': ['error', 'never'],
    
    // Conditions
    'eqeqeq': ['error', 'always'],
    'no-else-return': 'error',
    'no-lonely-if': 'error'
  }
};
