// Test des filtres d'achats - Version JavaScript pur
console.log('🔍 DIAGNOSTIC DES FILTRES D\'ACHATS');
console.log('=====================================');

async function testFilters() {
    console.log('\n1. Test de l\'API enregistrements:');
    
    try {
        const response = await fetch('api/pieces_tresorerie.php?action=get_enregistrements');
        const data = await response.json();
        console.log('Response:', data);
        
        if (data.success && data.data) {
            console.log('✅ Enregistrements trouvés:', data.data.length);
            if (data.data.length > 0) {
                console.log('Exemple d\'enregistrement:', data.data[0]);
            }
        } else {
            console.log('⚠️ Aucun enregistrement ou erreur:', data.message);
        }
    } catch (error) {
        console.log('❌ Erreur API enregistrements:', error);
    }
    
    console.log('\n2. Test de l\'API fournisseurs:');
    
    try {
        const response = await fetch('api/pieces_tresorerie.php?action=get_fournisseurs');
        const data = await response.json();
        console.log('Response:', data);
        
        if (data.success && data.data) {
            console.log('✅ Fournisseurs trouvés:', data.data.length);
        } else {
            console.log('⚠️ Aucun fournisseur ou erreur:', data.message);
        }
    } catch (error) {
        console.log('❌ Erreur API fournisseurs:', error);
    }
    
    console.log('\n3. Test de l\'API catégories:');
    
    try {
        const response = await fetch('api/pieces_tresorerie.php?action=get_categories');
        const data = await response.json();
        console.log('Response:', data);
        
        if (data.success && data.data) {
            console.log('✅ Catégories trouvées:', data.data.length);
        } else {
            console.log('⚠️ Aucune catégorie ou erreur:', data.message);
        }
    } catch (error) {
        console.log('❌ Erreur API catégories:', error);
    }
    
    console.log('\n4. Test des éléments DOM:');
    
    const container = document.querySelector('#achats-enregistrements-content');
    console.log('Container DOM:', container ? '✅ Trouvé' : '❌ Non trouvé');
    
    if (container) {
        const selects = container.querySelectorAll('select');
        console.log('Selects trouvés:', selects.length);
        
        selects.forEach((select, index) => {
            console.log(`Select ${index + 1}:`, {
                id: select.id,
                name: select.name,
                className: select.className,
                optionsCount: select.options.length,
                firstOptionText: select.options[0]?.textContent || 'vide'
            });
        });
    }
    
    console.log('\n5. Test des fonctions globales:');
    console.log('loadFilterData:', typeof window.loadFilterData);
    console.log('applyPurchaseFilters:', typeof window.applyPurchaseFilters);
    
    console.log('\n📋 Actions recommandées:');
    console.log('1. Si l\'API ne répond pas: vérifier la configuration de la base de données');
    console.log('2. Si aucune donnée: créer des données de test');
    console.log('3. Si DOM non trouvé: vérifier que la page est complètement chargée');
    console.log('4. Si fonctions manquantes: vérifier que les scripts sont chargés');
}

// Pour utiliser dans la console du navigateur:
// 1. Allez sur votre page
// 2. Appuyez sur F12 pour ouvrir les outils de développement
// 3. Allez dans l'onglet Console
// 4. Collez ce code et appuyez sur Entrée

if (typeof document !== 'undefined') {
    console.log('📝 Instructions: Copiez ce code dans la console du navigateur (F12)');
    console.log('Collez puis appuyez sur Entrée pour exécuter le diagnostic');
    
    // Si on est sur la page des achats, lancer automatiquement
    if (window.location.href.includes('index.php') || document.querySelector('#achats-enregistrements-content')) {
        console.log('\n🚀 Page des achats détectée - Lancement automatique du diagnostic...');
        setTimeout(testFilters, 2000);
    }
}