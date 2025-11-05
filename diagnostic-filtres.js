// Script de diagnostic pour les filtres d'achats
console.log('🔍 DIAGNOSTIC DES FILTRES D\'ACHATS');
console.log('=====================================');

// Test 1: Vérifier si l'API fonctionne
async function testAPI() {
    console.log('\n1. Test des API endpoints:');
    
    try {
        // Test fournisseurs
        console.log('   - Test fournisseurs...');
        const responseFournisseurs = await fetch('api/pieces_tresorerie.php?action=get_fournisseurs');
        const dataFournisseurs = await responseFournisseurs.json();
        console.log('     ✅ Fournisseurs API:', dataFournisseurs);
    } catch (error) {
        console.log('     ❌ Erreur fournisseurs:', error);
    }
    
    try {
        // Test catégories
        console.log('   - Test catégories...');
        const responseCategories = await fetch('api/pieces_tresorerie.php?action=get_categories');
        const dataCategories = await responseCategories.json();
        console.log('     ✅ Catégories API:', dataCategories);
    } catch (error) {
        console.log('     ❌ Erreur catégories:', error);
    }
}

// Test 2: Vérifier les éléments DOM
function testDOM() {
    console.log('\n2. Test des éléments DOM:');
    
    const filtersContainer = document.querySelector('#achats-enregistrements-content');
    console.log('   - Conteneur principal:', filtersContainer ? '✅ Trouvé' : '❌ Non trouvé');
    
    if (filtersContainer) {
        const selects = filtersContainer.querySelectorAll('select');
        console.log('   - Nombre de selects trouvés:', selects.length);
        
        selects.forEach((select, index) => {
            console.log(`     - Select ${index + 1}:`, {
                id: select.id,
                className: select.className,
                optionsCount: select.options.length,
                firstOption: select.options[0]?.textContent || 'N/A'
            });
        });
    }
}

// Test 3: Vérifier les fonctions de filtrage
function testFunctions() {
    console.log('\n3. Test des fonctions de filtrage:');
    console.log('   - loadFilterData:', typeof window.loadFilterData);
    console.log('   - populateFournisseursFilter:', typeof window.populateFournisseursFilter);
    console.log('   - populateCategoriesFilter:', typeof window.populateCategoriesFilter);
}

// Test 4: Exécuter le diagnostic complet
async function runDiagnostic() {
    testDOM();
    testFunctions();
    await testAPI();
    
    console.log('\n📋 RECOMMANDATIONS:');
    console.log('- Vérifiez que les endpoints API sont accessibles');
    console.log('- Vérifiez que le DOM est bien présent');
    console.log('- Assurez-vous que loadFilterData() est appelé au bon moment');
}

// Exécuter le diagnostic
if (typeof window !== 'undefined') {
    runDiagnostic();
}