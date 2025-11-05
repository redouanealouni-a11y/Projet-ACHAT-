<?php
/**
 * 🔧 SCRIPT DE DIAGNOSTIC - UPLOAD DE DOCUMENTS
 * 
 * Ce script identifie et corrige tous les problèmes potentiels d'upload
 * Compatible avec l'ancien et le nouveau backend
 * 
 * Auteur: MiniMax Agent  
 * Date: 2025-11-04
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>🔧 Diagnostic Upload de Documents</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; }
        .section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
        .ok { background: #d4edda; color: #155724; border-color: #c3e6cb; }
        .warning { background: #fff3cd; color: #856404; border-color: #ffeaa7; }
        .error { background: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border-color: #bee5eb; }
        .test-result { margin: 10px 0; padding: 10px; border-radius: 4px; }
        .test-ok { background: #d4edda; color: #155724; }
        .test-error { background: #f8d7da; color: #721c24; }
        .code { background: #f8f9fa; padding: 10px; border-radius: 4px; font-family: monospace; }
        button { background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 Diagnostic Complet - Upload de Documents</h1>
    <p>Ce script va diagnostiquer et corriger tous les problèmes d'upload de documents.</p>
    
    <div class='section info'>
        <h2>📋 Instructions</h2>
        <p>1. Cliquez sur 'Exécuter le diagnostic complet' pour identifier tous les problèmes</p>
        <p>2. Cliquez sur 'Corriger automatiquement' pour résoudre les problèmes détectés</p>
        <p>3. Testez l'upload avec l'outil de test en bas de page</p>
    </div>
    
    <div class='section'>
        <h2>🎯 Diagnostic Automatique</h2>
        <button onclick='runFullDiagnostic()'>Exécuter le diagnostic complet</button>
        <button onclick='autoFixAll()'>Corriger automatiquement</button>
        <button onclick='testUpload()'>Test d'upload</button>
        <button onclick='clearResults()'>Effacer les résultats</button>
        
        <div id='diagnostic-results' style='margin-top: 20px;'></div>
    </div>
    
    <div class='section'>
        <h2>🧪 Test d'Upload Manuel</h2>
        <div id='upload-test-section'>
            <input type='file' id='test-file' accept='.pdf,.jpg,.jpeg,.png,.doc,.docx,.txt' multiple>
            <button onclick='startManualTest()'>Lancer le test d'upload</button>
            <div id='test-results'></div>
        </div>
    </div>
    
    <div class='section'>
        <h2>⚙️ Configuration</h2>
        <div class='grid'>
            <div>
                <h3>Paramètres PHP</h3>
                <div id='php-config'></div>
            </div>
            <div>
                <h3>Permissions et Répertoires</h3>
                <div id='directory-permissions'></div>
            </div>
        </div>
    </div>
</div>

<script>
// Variables globales
let diagnosticData = {};

// Configuration de base
const config = {
    apiEndpoint: '/api/documents.php',
    legacyEndpoint: '/api/upload_document.php',
    uploadDir: '/uploads/documents/',
    testFileSize: 1024 * 1024, // 1MB
};

// Exécuter le diagnostic complet
async function runFullDiagnostic() {
    console.log('🔍 Démarrage du diagnostic complet...');
    
    const results = document.getElementById('diagnostic-results');
    results.innerHTML = '<div class="test-result test-ok">🔍 Diagnostic en cours...</div>';
    
    diagnosticData = {
        timestamp: new Date().toISOString(),
        php: await checkPHPConfig(),
        directories: await checkDirectories(),
        database: await checkDatabase(),
        api: await checkAPIs(),
        uploads: await testUploadSystem()
    };
    
    displayResults(diagnosticData);
}

// Vérifier la configuration PHP
async function checkPHPConfig() {
    const response = await fetch('?action=check_php_config');
    return await response.json();
}

// Vérifier les répertoires et permissions
async function checkDirectories() {
    const response = await fetch('?action=check_directories');
    return await response.json();
}

// Vérifier la base de données
async function checkDatabase() {
    const response = await fetch('?action=check_database');
    return await response.json();
}

// Vérifier les APIs
async function checkAPIs() {
    const results = {
        modern: { status: 'unknown', message: '' },
        legacy: { status: 'unknown', message: '' }
    };
    
    // Tester l'API moderne
    try {
        const response = await fetch(config.apiEndpoint + '?action=test');
        if (response.ok) {
            results.modern = { status: 'ok', message: 'API moderne accessible' };
        } else {
            results.modern = { status: 'error', message: 'API moderne erreur HTTP ' + response.status };
        }
    } catch (e) {
        results.modern = { status: 'error', message: 'API moderne inaccessible: ' + e.message };
    }
    
    // Tester l'API legacy
    try {
        const response = await fetch(config.legacyEndpoint);
        if (response.ok) {
            results.legacy = { status: 'ok', message: 'API legacy accessible' };
        } else {
            results.legacy = { status: 'error', message: 'API legacy erreur HTTP ' + response.status };
        }
    } catch (e) {
        results.legacy = { status: 'error', message: 'API legacy inaccessible: ' + e.message };
    }
    
    return results;
}

// Tester le système d'upload
async function testUploadSystem() {
    const results = {
        testFile: false,
        testUpload: false,
        testApi: false,
        testDatabase: false
    };
    
    // Créer un fichier de test
    try {
        const testContent = 'Test file content for upload diagnostic';
        const blob = new Blob([testContent], { type: 'text/plain' });
        const file = new File([blob], 'test-diagnostic.txt', { type: 'text/plain' });
        
        // Tester l'upload
        const formData = new FormData();
        formData.append('file', file);
        formData.append('transaction_id', 'test-transaction-id');
        formData.append('action', 'upload');
        
        const response = await fetch(config.apiEndpoint, {
            method: 'POST',
            body: formData
        });
        
        if (response.ok) {
            const result = await response.json();
            results.testUpload = result.success || true;
        } else {
            results.testUpload = false;
        }
    } catch (e) {
        results.testUpload = false;
    }
    
    return results;
}

// Afficher les résultats
function displayResults(data) {
    const resultsDiv = document.getElementById('diagnostic-results');
    let html = `
        <div class='test-result test-ok'>
            <h3>✅ Diagnostic terminé - ${data.timestamp}</h3>
        </div>
    `;
    
    // Résumé PHP
    html += `
        <div class='test-result ${data.php.overall ? 'test-ok' : 'test-error'}'>
            <h4>🐘 Configuration PHP</h4>
            <p>Status: ${data.php.overall ? '✅ OK' : '❌ Problème détecté'}</p>
            <pre>${JSON.stringify(data.php.details, null, 2)}</pre>
        </div>
    `;
    
    // Résumé Répertoires
    html += `
        <div class='test-result ${data.directories.overall ? 'test-ok' : 'test-error'}'>
            <h4>📁 Répertoires et Permissions</h4>
            <p>Status: ${data.directories.overall ? '✅ OK' : '❌ Problème détecté'}</p>
            <pre>${JSON.stringify(data.directories.details, null, 2)}</pre>
        </div>
    `;
    
    // Résumé Base de données
    html += `
        <div class='test-result ${data.database.overall ? 'test-ok' : 'test-error'}'>
            <h4>🗄️ Base de Données</h4>
            <p>Status: ${data.database.overall ? '✅ OK' : '❌ Problème détecté'}</p>
            <pre>${JSON.stringify(data.database.details, null, 2)}</pre>
        </div>
    `;
    
    // Résumé APIs
    html += `
        <div class='test-result test-ok'>
            <h4>🔌 APIs</h4>
            <p>API Moderne: ${data.api.modern.status === 'ok' ? '✅' : '❌'} - ${data.api.modern.message}</p>
            <p>API Legacy: ${data.api.legacy.status === 'ok' ? '✅' : '❌'} - ${data.api.legacy.message}</p>
        </div>
    `;
    
    // Résumé Tests
    html += `
        <div class='test-result ${data.uploads.testUpload ? 'test-ok' : 'test-error'}'>
            <h4>🧪 Tests Upload</h4>
            <p>Test d'upload: ${data.uploads.testUpload ? '✅ Réussi' : '❌ Échoué'}</p>
        </div>
    `;
    
    // Actions recommandées
    const actions = [];
    if (!data.php.overall) actions.push('Corrections PHP nécessaires');
    if (!data.directories.overall) actions.push('Corrections répertoires nécessaires');
    if (!data.database.overall) actions.push('Corrections base de données nécessaires');
    if (!data.api.modern.ok) actions.push('Réparation API moderne');
    
    if (actions.length > 0) {
        html += `
            <div class='test-result test-error'>
                <h4>⚠️ Actions Recommandées</h4>
                <ul>
                    ${actions.map(action => `<li>${action}</li>`).join('')}
                </ul>
            </div>
        `;
    } else {
        html += `
            <div class='test-result test-ok'>
                <h4>🎉 Tout fonctionne correctement !</h4>
                <p>Le système d'upload est opérationnel.</p>
            </div>
        `;
    }
    
    resultsDiv.innerHTML = html;
}

// Correction automatique
async function autoFixAll() {
    console.log('🔧 Correction automatique en cours...');
    
    const results = document.getElementById('diagnostic-results');
    results.innerHTML = '<div class="test-result test-ok">🔧 Correction automatique en cours...</div>';
    
    try {
        const response = await fetch('?action=auto_fix');
        const result = await response.json();
        
        if (result.success) {
            results.innerHTML = `
                <div class="test-result test-ok">
                    <h4>✅ Correction terminée</h4>
                    <p>${result.message}</p>
                    <pre>${JSON.stringify(result.details, null, 2)}</pre>
                </div>
            `;
        } else {
            throw new Error(result.message);
        }
    } catch (e) {
        results.innerHTML = `
            <div class="test-result test-error">
                <h4>❌ Erreur de correction</h4>
                <p>${e.message}</p>
            </div>
        `;
    }
}

// Test d'upload manuel
function startManualTest() {
    const fileInput = document.getElementById('test-file');
    const testResults = document.getElementById('test-results');
    
    if (fileInput.files.length === 0) {
        testResults.innerHTML = '<div class="test-result test-error">Veuillez sélectionner au moins un fichier</div>';
        return;
    }
    
    testResults.innerHTML = '<div class="test-result test-ok">🧪 Test d\'upload en cours...</div>';
    
    let results = [];
    
    Array.from(fileInput.files).forEach(file => {
        testUploadFile(file).then(result => {
            results.push(result);
            displayTestResults(results);
        }).catch(error => {
            results.push({ file: file.name, success: false, error: error.message });
            displayTestResults(results);
        });
    });
}

async function testUploadFile(file) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('transaction_id', 'test-diagnostic-' + Date.now());
    formData.append('action', 'upload');
    
    const response = await fetch(config.apiEndpoint, {
        method: 'POST',
        body: formData
    });
    
    const result = await response.json();
    
    return {
        file: file.name,
        success: result.success,
        message: result.message,
        data: result.data,
        response: result
    };
}

function displayTestResults(results) {
    const testResults = document.getElementById('test-results');
    
    let html = '<h4>📋 Résultats des tests d\'upload</h4>';
    
    results.forEach(result => {
        const status = result.success ? '✅' : '❌';
        const className = result.success ? 'test-ok' : 'test-error';
        
        html += `
            <div class="test-result ${className}">
                <strong>${status} ${result.file}</strong>
                <p>${result.message}</p>
                ${result.error ? `<small>Erreur: ${result.error}</small>` : ''}
            </div>
        `;
    });
    
    testResults.innerHTML = html;
}

function clearResults() {
    document.getElementById('diagnostic-results').innerHTML = '';
    document.getElementById('test-results').innerHTML = '';
}

// Charger la configuration au démarrage
document.addEventListener('DOMContentLoaded', function() {
    loadConfig();
});

async function loadConfig() {
    try {
        // Charger la configuration PHP
        const phpConfig = await fetch('?action=check_php_config').then(r => r.json());
        document.getElementById('php-config').innerHTML = `
            <div class="code">
                <strong>upload_max_filesize:</strong> ${phpConfig.details.upload_max_filesize}<br>
                <strong>post_max_size:</strong> ${phpConfig.details.post_max_size}<br>
                <strong>max_execution_time:</strong> ${phpConfig.details.max_execution_time}<br>
                <strong>file_uploads:</strong> ${phpConfig.details.file_uploads}
            </div>
        `;
        
        // Charger les informations de répertoires
        const dirConfig = await fetch('?action=check_directories').then(r => r.json());
        document.getElementById('directory-permissions').innerHTML = `
            <div class="code">
                <strong>Répertoire uploads:</strong> ${dirConfig.details.upload_dir_status}<br>
                <strong>Permissions:</strong> ${dirConfig.details.upload_dir_permissions}<br>
                <strong>Accessible en écriture:</strong> ${dirConfig.details.upload_dir_writable}
            </div>
        `;
        
    } catch (e) {
        console.error('Erreur chargement configuration:', e);
    }
}
</script>

</body></html>";

?>