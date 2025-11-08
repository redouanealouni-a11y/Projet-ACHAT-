/**
 * 🔍 DIAGNOSTIC ERREUR SAUVEGARDE - SCRIPT JAVASCRIPT
 * 
 * Ce script s'intègre automatiquement au système de sauvegarde pour
 * capturer et diagnostiquer l'erreur "Erreur lors de la sauvegarde"
 * 
 * UTILISATION:
 * 1. Ouvrir les outils développeur (F12)
 * 2. Console: Copier-coller ce script
 * 3. Effectuer une modification d'achat
 * 4. Observer les logs de diagnostic
 */

// 🔧 INSTRUMENTATION DIAGNOSTIC
console.log('🔍 DIAGNOSTIC SAUVEGARDE ACTIVÉ');

// Hook dans la fonction saveAchat() existante
const originalSaveAchat = window.saveAchat;
if (originalSaveAchat) {
    window.saveAchat = function(...args) {
        console.log('🔍 DIAGNOSTIC: Début saveAchat avec args:', args);
        
        // Wrapper asynchrone pour capturer les erreurs
        return originalSaveAchat.apply(this, args).then(result => {
            console.log('🔍 DIAGNOSTIC: Succès saveAchat:', result);
            return result;
        }).catch(error => {
            console.error('🔍 DIAGNOSTIC: Erreur saveAchat capturée:', error);
            console.error('🔍 DIAGNOSTIC: Stack trace:', error.stack);
            
            // Afficher diagnostic détaillé
            showDiagnosticError(error);
            return { success: false, message: error.message };
        });
    };
    console.log('✅ DIAGNOSTIC: saveAchat instrumentée');
}

// Hook dans l'API call
const originalApiCall = window.apiCall;
if (originalApiCall) {
    window.apiCall = function(url, options) {
        console.log('🔍 DIAGNOSTIC API: URL:', url);
        console.log('🔍 DIAGNOSTIC API: Options:', options);
        console.log('🔍 DIAGNOSTIC API: Method:', options?.method);
        console.log('🔍 DIAGNOSTIC API: Body:', options?.body);
        
        if (url.includes('update_achat')) {
            console.log('🔍 DIAGNOSTIC API: 🟥 APPEL UPDATE_ACHAT DÉTECTÉ');
            console.log('🔍 DIAGNOSTIC API: 🔄 Début instrumentation...');
        }
        
        return originalApiCall.apply(this, arguments).then(response => {
            if (url.includes('update_achat')) {
                console.log('🔍 DIAGNOSTIC API: 🟩 Réponse update_achat:', response);
            }
            return response;
        }).catch(error => {
            if (url.includes('update_achat')) {
                console.error('🔍 DIAGNOSTIC API: 🟥 Erreur update_achat:', error);
                console.error('🔍 DIAGNOSTIC API: 🔍 Response text:', error.responseText);
                console.error('🔍 DIAGNOSTIC API: 📊 Status:', error.status);
                console.error('🔍 DIAGNOSTIC API: 📄 Headers:', error.getAllResponseHeaders());
            }
            throw error;
        });
    };
    console.log('✅ DIAGNOSTIC: apiCall instrumentée');
}

// 📊 FONCTION DIAGNOSTIC
function showDiagnosticError(error) {
    console.log('=== 🔍 DIAGNOSTIC ERREUR SAUVEGARDE ===');
    
    // 1. Type d'erreur
    console.log('📋 Type d\'erreur:', error.name);
    console.log('📋 Message:', error.message);
    console.log('📋 Stack:', error.stack);
    
    // 2. État du formulaire
    console.log('📝 État formulaire:');
    const formFields = [
        'achat-label', 'achat-date', 'achat-montant-ttc', 
        'achat-fournisseur', 'achat-categorie-pieces'
    ];
    
    formFields.forEach(fieldId => {
        const element = document.getElementById(fieldId);
        if (element) {
            console.log(`📝 ${fieldId}:`, element.value);
        }
    });
    
    // 3. État editingId
    console.log('🔑 editingId:', window.editingId);
    
    // 4. Données dernières collectées
    console.log('📊 Dernières données collectées:');
    const lastDataElement = document.querySelector('[data-last-collected]');
    if (lastDataElement) {
        console.log('📊 Dernières données:', lastDataElement.getAttribute('data-last-collected'));
    }
    
    // 5. Réseau - si erreur HTTP
    if (error.response) {
        console.log('🌐 Erreur HTTP:', {
            status: error.status,
            statusText: error.statusText,
            responseText: error.responseText
        });
    }
    
    // 6. Suggestions de correction
    console.log('🛠️ Suggestions:');
    const suggestions = [];
    
    if (!window.editingId) {
        suggestions.push('❌ editingId est null - Le modal n\'a pas été ouvert en mode édition');
    }
    
    if (error.message.includes('iledocument') || error.message.includes('ID')) {
        suggestions.push('❌ Problème d\'ID - Vérifiez que l\'ID est transmis correctement');
    }
    
    if (error.message.includes('required') || error.message.includes('obligatoire')) {
        suggestions.push('❌ Champ requis manquant - Vérifiez les champs obligatoires');
    }
    
    if (error.response && error.response.status === 500) {
        suggestions.push('❌ Erreur serveur (500) - Consultez les logs PHP');
    }
    
    suggestions.forEach(suggestion => {
        console.log('🛠️ ' + suggestion);
    });
    
    // 7. Afficher modal diagnostic
    if (error.message || error.responseText) {
        const diagnosticModal = `
        <div style="position: fixed; top: 20px; right: 20px; background: #f8d7da; color: #721c24; 
                    padding: 15px; border-radius: 8px; border: 1px solid #f5c6cb; 
                    max-width: 400px; z-index: 9999; font-size: 12px; max-height: 80vh; overflow-y: auto;">
            <h4 style="margin: 0 0 10px 0;">🔍 Diagnostic Erreur Sauvegarde</h4>
            <div><strong>Erreur:</strong> ${error.message || 'Erreur inconnue'}</div>
            <div style="margin-top: 10px;">
                <strong>Étapes de diagnostic:</strong><br>
                1. Ouvrez F12 Console pour les logs détaillés<br>
                2. Vérifiez l'onglet Network pour la réponse API<br>
                3. Consultez diagnostic-update-achat.php sur le serveur<br>
                4. Vérifiez les logs PHP
            </div>
            <button onclick="this.parentElement.remove()" style="margin-top: 10px; background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 4px;">Fermer</button>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', diagnosticModal);
        
        // Auto-remove après 10 secondes
        setTimeout(() => {
            const modal = document.querySelector('div[style*="position: fixed"][style*="top: 20px"]');
            if (modal) modal.remove();
        }, 10000);
    }
}

// 🔧 HOOK DANS LE FORMULAIRE
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('achat-form');
    if (form) {
        form.addEventListener('submit', function(event) {
            console.log('🔍 DIAGNOSTIC: Formulaire soumis');
            
            // Stocker les données pour diagnostic
            const formData = new FormData(this);
            const data = {};
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }
            console.log('🔍 DIAGNOSTIC: Données formulaire:', data);
            
            // Marquer les données
            const dataDiv = document.createElement('div');
            dataDiv.setAttribute('data-last-collected', JSON.stringify(data));
            dataDiv.style.display = 'none';
            document.body.appendChild(dataDiv);
        });
    }
});

// 📡 MONITORING RÉSEAU
const originalFetch = window.fetch;
window.fetch = function(url, options) {
    if (url.includes('update_achat')) {
        console.log('🔍 DIAGNOSTIC NETWORK: 🟥 Debut fetch update_achat');
        console.log('🔍 DIAGNOSTIC NETWORK: URL:', url);
        console.log('🔍 DIAGNOSTIC NETWORK: Options:', options);
    }
    
    return originalFetch.apply(this, arguments).then(response => {
        if (url.includes('update_achat')) {
            console.log('🔍 DIAGNOSTIC NETWORK: 🟩 Réponse update_achat reçue');
            console.log('🔍 DIAGNOSTIC NETWORK: Status:', response.status);
            console.log('🔍 DIAGNOSTIC NETWORK: OK:', response.ok);
        }
        return response;
    }).catch(error => {
        if (url.includes('update_achat')) {
            console.error('🔍 DIAGNOSTIC NETWORK: 🟥 Erreur update_achat:', error);
        }
        throw error;
    });
};

console.log('✅ DIAGNOSTIC SAUVEGARDE - INSTRUMENTATION TERMINÉE');
console.log('🔍 Maintenant, effectuez une modification d\'achat et observez les logs');
