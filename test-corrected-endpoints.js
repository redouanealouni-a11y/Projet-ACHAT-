// Test rapide des endpoints API corrigés
console.log('🔍 TEST DES ENDPOINTS CORRIGÉS - Filtres d\'achats');
console.log('===================================================');

async function testCorrectedEndpoints() {
    console.log('\n1. Test endpoint fournisseurs (tiers.php?type=fournisseur):');
    
    try {
        const response = await fetch('/tiers.php?type=fournisseur');
        const data = await response.json();
        console.log('✅ Réponse fournisseurs:', {
            success: data.success,
            count: data.data?.length || 0,
            sample: data.data?.slice(0, 2) || []
        });
    } catch (error) {
        console.log('❌ Erreur fournisseurs:', error);
    }
    
    console.log('\n2. Test endpoint catégories (api/categories.php?action=list):');
    
    try {
        const response = await fetch('api/categories.php?action=list');
        const data = await response.json();
        console.log('✅ Réponse catégories:', {
            success: data.success,
            count: data.data?.length || 0,
            sample: data.data?.slice(0, 2) || []
        });
    } catch (error) {
        console.log('❌ Erreur catégories:', error);
    }
    
    console.log('\n3. Test sélecteurs DOM:');
    
    const container = document.querySelector('#achats-enregistrements-content');
    console.log('Container DOM:', container ? '✅ Trouvé' : '❌ Non trouvé');
    
    if (container) {
        const selects = container.querySelectorAll('select');
        console.log('Selects trouvés:', selects.length);
        
        selects.forEach((select, index) => {
            const label = select.closest('div').querySelector('label')?.textContent || `Select ${index + 1}`;
            console.log(`   ${index + 1}. ${label}:`, {
                optionsCount: select.options.length,
                firstOption: select.options[0]?.textContent || 'vide',
                type: select.type || 'select-one'
            });
        });
    }
    
    console.log('\n4. Test fonctions globales:');
    console.log('loadFilterData:', typeof window.loadFilterData);
    console.log('populateFournisseursFilter:', typeof window.populateFournisseursFilter);
    console.log('populateCategoriesFilter:', typeof window.populateCategoriesFilter);
    
    console.log('\n📋 INSTRUCTIONS:');
    console.log('1. Si les endpoints répondent: les filtres se chargeront automatiquement');
    console.log('2. Si erreurs: vérifier la configuration des endpoints');
    console.log('3. Les sélecteurs DOM doivent être disponibles');
    
    // Instructions pour l'utilisateur
    console.log('\n💡 Pour lancer le test: copier-coller ce code dans la console (F12)');
}