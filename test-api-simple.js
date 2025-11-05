console.log('🔍 DIAGNOSTIC API - Test des URLs');
console.log('API_BASE configuré:', API_BASE);
console.log('Test URL:', API_BASE + 'test-simple.php');

// Test direct de l'API
fetch(API_BASE + 'test-simple.php')
    .then(response => {
        console.log('Status test API:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('✅ Réponse API:', data);
    })
    .catch(error => {
        console.error('❌ Erreur API:', error);
    });