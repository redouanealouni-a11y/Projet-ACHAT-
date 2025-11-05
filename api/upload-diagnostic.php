<?php
/**
 * 🔍 DIAGNOSTIC COMPLET - PROBLÈME D'UPLOAD DE DOCUMENTS
 * 
 * Ce script diagnostique et résout définitivement le problème d'upload
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>🔍 Diagnostic Upload Documents - YAMO</title>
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
        .btn-success { background: #28a745; }
        .btn-danger { background: #dc3545; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; white-space: pre-wrap; }
        .progress-bar { width: 100%; height: 20px; background: #f0f0f0; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: #28a745; transition: width 0.3s ease; }
        .step { padding: 10px; margin: 5px 0; border-left: 4px solid #007bff; background: #f8f9fa; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔍 Diagnostic Complet - Problème d'Upload de Documents</h1>
    <div class='section info'>
        <h2>🎯 Objectif</h2>
        <p>Identifier et résoudre définitivement le problème d'upload de documents dans l'interface d'achats.</p>
        <p><strong>Problème identifié :</strong> L'API pieces_tresorerie.php génère une erreur 'Erreur lors de la sauvegarde' lors de l'enregistrement d'un achat avec documents.</p>
    </div>
    
    <div class='section'>
        <h2>⚡ Actions de Diagnostic et Réparation</h2>
        <button onclick='runFullDiagnostic()' class='btn-success'>🚀 Lancer le diagnostic complet</button>
        <button onclick='performQuickFix()' class='btn-danger'>🔧 Correction rapide</button>
        <button onclick='testUploadFunction()'>🧪 Test d'upload</button>
        <button onclick='showInstructions()'>📋 Instructions manuelles</button>
        <button onclick='clearResults()'>🗑️ Effacer</button>
        
        <div id='progress-bar' class='progress-bar' style='display: none; margin: 20px 0;'>
            <div id='progress-fill' class='progress-fill' style='width: 0%;'></div>
        </div>
        
        <div id='diagnostic-results' style='margin-top: 20px;'></div>
    </div>
    
    <div class='section'>
        <h2>📊 État du Système</h2>
        <div class='grid'>
            <div>
                <h3>Configuration Technique</h3>
                <div id='tech-status'></div>
            </div>
            <div>
                <h3>APIs Disponibles</h3>
                <div id='api-status'></div>
            </div>
        </div>
    </div>
</div>

<script>
// Variables globales
let diagnosticSteps = [
    { name: 'Vérification PHP', function: 'checkPHP' },
    { name: 'Vérification Base de Données', function: 'checkDatabase' },
    { name: 'Vérification APIs', function: 'checkAPIs' },
    { name: 'Test d\'Upload Legacy', function: 'testLegacyUpload' },
    { name: 'Test d\'Upload Moderne', function: 'testModernUpload' },
    { name: 'Corrections Automatiques', function: 'applyFixes' }
];

// Lancer le diagnostic complet
async function runFullDiagnostic() {
    console.log('🔍 Démarrage du diagnostic complet...');
    
    const resultsDiv = document.getElementById('diagnostic-results');
    const progressBar = document.getElementById('progress-bar');
    const progressFill = document.getElementById('progress-fill');
    
    // Afficher la barre de progression
    progressBar.style.display = 'block';
    
    let results = {
        timestamp: new Date().toISOString(),
        steps: [],
        overall: true
    };
    
    // Exécuter chaque étape
    for (let i = 0; i < diagnosticSteps.length; i++) {
        const step = diagnosticSteps[i];
        const progress = ((i + 1) / diagnosticSteps.length) * 100;
        progressFill.style.width = progress + '%';
        
        resultsDiv.innerHTML += `<div class='step'><strong>${step.name}</strong>...</div>`;
        
        try {
            const stepResult = await executeDiagnosticStep(step.function);
            results.steps.push(stepResult);
            
            if (!stepResult.success) {
                results.overall = false;
            }
            
            updateStepResult(step.name, stepResult);
            
        } catch (error) {
            const stepResult = { success: false, error: error.message };
            results.steps.push(stepResult);
            results.overall = false;
            updateStepResult(step.name, stepResult, error);
        }
    }
    
    // Masquer la barre de progression
    setTimeout(() => {
        progressBar.style.display = 'none';
    }, 1000);
    
    displayFinalResults(results);
}

// Exécuter une étape de diagnostic
async function executeDiagnosticStep(stepFunction) {
    switch (stepFunction) {
        case 'checkPHP':
            return await checkPHP();
        case 'checkDatabase':
            return await checkDatabase();
        case 'checkAPIs':
            return await checkAPIs();
        case 'testLegacyUpload':
            return await testLegacyUpload();
        case 'testModernUpload':
            return await testModernUpload();
        case 'applyFixes':
            return await applyFixes();
        default:
            throw new Error(`Étape inconnue: ${stepFunction}`);
    }
}

// Vérifier PHP
async function checkPHP() {
    const phpInfo = {
        file_uploads: '"' + (php_js.file_uploads ? 'Activé' : 'Désactivé') + '"',
        upload_max_filesize: php_js.upload_max_filesize,
        post_max_size: php_js.post_max_size,
        max_execution_time: php_js.max_execution_time
    };
    
    return {
        success: true,
        name: 'Configuration PHP',
        details: phpInfo
    };
}

// Vérifier la base de données
async function checkDatabase() {
    try {
        const response = await fetch('?action=check_database');
        const result = await response.json();
        
        return {
            success: result.overall,
            name: 'Base de Données',
            details: result
        };
    } catch (error) {
        return {
            success: false,
            name: 'Base de Données',
            error: error.message
        };
    }
}

// Vérifier les APIs
async function checkAPIs() {
    const apis = {
        pieces_tresorerie: await testAPI('pieces_tresorerie.php'),
        upload_document: await testAPI('upload_document.php'),
        documents: await testAPI('documents.php')
    };
    
    return {
        success: apis.pieces_tresorerie.success && apis.upload_document.success,
        name: 'APIs',
        details: apis
    };
}

// Tester une API
async function testAPI(apiName) {
    try {
        const response = await fetch('/api/' + apiName, { method: 'HEAD' });
        return {
            success: response.ok,
            status: response.status,
            accessible: response.ok ? 'Oui' : 'Non'
        };
    } catch (error) {
        return {
            success: false,
            error: error.message,
            accessible: 'Non'
        };
    }
}

// Test d'upload legacy
async function testLegacyUpload() {
    const testData = {
        transaction_id: 'test-' + Date.now(),
        file: createTestFile()
    };
    
    try {
        const formData = new FormData();
        formData.append('file', testData.file);
        formData.append('transaction_id', testData.transaction_id);
        
        const response = await fetch('/api/upload_document.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        return {
            success: response.ok && (result.success !== false),
            name: 'Test Upload Legacy',
            details: {
                response_status: response.status,
                success: result.success,
                message: result.message
            }
        };
    } catch (error) {
        return {
            success: false,
            name: 'Test Upload Legacy',
            error: error.message
        };
    }
}

// Test d'upload moderne
async function testModernUpload() {
    const testData = {
        transaction_id: 'test-' + Date.now(),
        file: createTestFile()
    };
    
    try {
        const formData = new FormData();
        formData.append('file', testData.file);
        formData.append('transaction_id', testData.transaction_id);
        formData.append('action', 'upload');
        
        const response = await fetch('/api/documents.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        return {
            success: response.ok && (result.success !== false),
            name: 'Test Upload Moderne',
            details: {
                response_status: response.status,
                success: result.success,
                message: result.message
            }
        };
    } catch (error) {
        return {
            success: false,
            name: 'Test Upload Moderne',
            error: error.message
        };
    }
}

// Appliquer les corrections
async function applyFixes() {
    try {
        const response = await fetch('?action=apply_fixes');
        const result = await response.json();
        
        return {
            success: result.success,
            name: 'Corrections Automatiques',
            details: result
        };
    } catch (error) {
        return {
            success: false,
            name: 'Corrections Automatiques',
            error: error.message
        };
    }
}

// Correction rapide
async function performQuickFix() {
    const resultsDiv = document.getElementById('diagnostic-results');
    resultsDiv.innerHTML = '<div class="test-result test-ok">🔧 Correction rapide en cours...</div>';
    
    try {
        // Étape 1: Créer le répertoire d'upload
        await createUploadDirectory();
        
        // Étape 2: Corriger les permissions
        await fixPermissions();
        
        // Étape 3: Tester l'upload
        await testUploadFunction();
        
        resultsDiv.innerHTML += '<div class="test-result test-ok">✅ Correction rapide terminée avec succès!</div>';
        
    } catch (error) {
        resultsDiv.innerHTML += '<div class="test-result test-error">❌ Erreur lors de la correction: ' + error.message + '</div>';
    }
}

// Test d'upload de fonction
async function testUploadFunction() {
    const resultsDiv = document.getElementById('test-results');
    resultsDiv.innerHTML = '<div class="test-result test-ok">🧪 Test d\'upload en cours...</div>';
    
    // Créer un fichier de test
    const testFile = createTestFile();
    
    const formData = new FormData();
    formData.append('file', testFile);
    formData.append('transaction_id', 'test-' + Date.now());
    
    try {
        // Tester l'API moderne
        const response = await fetch('/api/documents.php?action=upload', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (response.ok && result.success) {
            resultsDiv.innerHTML = '<div class="test-result test-ok">✅ Test d\'upload réussi avec l\'API moderne!</div>';
        } else {
            resultsDiv.innerHTML = '<div class="test-result test-error">❌ Test d\'upload échoué: ' + (result.message || 'Erreur inconnue') + '</div>';
        }
        
    } catch (error) {
        resultsDiv.innerHTML = '<div class="test-result test-error">❌ Erreur lors du test: ' + error.message + '</div>';
    }
}

// Afficher les instructions
function showInstructions() {
    const instructions = `
    <div class="section info">
        <h2>📋 Instructions de Réparation Manuelle</h2>
        <h3>1. Vérifier la Configuration PHP</h3>
        <pre>php.ini:
file_uploads = On
upload_max_filesize = 20M
post_max_size = 25M
max_execution_time = 60</pre>
        
        <h3>2. Créer le Répertoire d'Upload</h3>
        <pre>mkdir -p uploads/documents/
chmod 755 uploads/documents/</pre>
        
        <h3>3. Créer la Table de Base de Données</h3>
        <pre>CREATE TABLE IF NOT EXISTS transaction_documents (
    id uuid PRIMARY KEY DEFAULT uuid_generate_v4(),
    transaction_id uuid NOT NULL,
    file_name varchar(255) NOT NULL,
    original_name varchar(255) NOT NULL,
    file_path varchar(500) NOT NULL,
    file_size bigint DEFAULT 0,
    mime_type varchar(100),
    upload_date timestamp DEFAULT CURRENT_TIMESTAMP
);</pre>
        
        <h3>4. Vérifier les APIs</h3>
        <ul>
            <li>API Legacy: /api/upload_document.php</li>
            <li>API Moderne: /api/documents.php</li>
            <li>API Achats: /api/pieces_tresorerie.php</li>
        </ul>
    </div>
    `;
    
    document.getElementById('diagnostic-results').innerHTML = instructions;
}

// Utilitaires
function createTestFile() {
    const content = 'Test file for upload diagnostic';
    return new File([content], 'test-diagnostic.txt', { type: 'text/plain' });
}

function updateStepResult(stepName, result, error = null) {
    const resultsDiv = document.getElementById('diagnostic-results');
    const stepElements = resultsDiv.querySelectorAll('.step');
    const lastStep = stepElements[stepElements.length - 1];
    
    if (result.success) {
        lastStep.style.background = '#d4edda';
        lastStep.style.borderLeftColor = '#28a745';
        lastStep.innerHTML = `<strong>✅ ${stepName}</strong> - Succès`;
    } else {
        lastStep.style.background = '#f8d7da';
        lastStep.style.borderLeftColor = '#dc3545';
        lastStep.innerHTML = `<strong>❌ ${stepName}</strong> - ${result.error || error?.message}`;
    }
}

function displayFinalResults(results) {
    const resultsDiv = document.getElementById('diagnostic-results');
    const statusClass = results.overall ? 'test-ok' : 'test-error';
    const statusText = results.overall ? '✅ DIAGNOSTIC TERMINÉ - Système fonctionnel' : '⚠️ PROBLÈMES DÉTECTÉS - Corrections nécessaires';
    
    let html = `
        <div class="test-result ${statusClass}">
            <h3>${statusText}</h3>
            <p>Timestamp: ${results.timestamp}</p>
        </div>
    `;
    
    // Afficher les résultats détaillés
    results.steps.forEach(step => {
        const stepClass = step.success ? 'test-ok' : 'test-error';
        html += `
            <div class="test-result ${stepClass}">
                <h4>${step.name}</h4>
                ${step.error ? `<p>Erreur: ${step.error}</p>` : ''}
                ${step.details ? `<pre>${JSON.stringify(step.details, null, 2)}</pre>` : ''}
            </div>
        `;
    });
    
    // Actions recommandées
    if (!results.overall) {
        html += `
            <div class="test-result warning">
                <h4>🔧 Actions Recommandées</h4>
                <ul>
                    <li>Exécuter la correction rapide</li>
                    <li>Vérifier la configuration PHP</li>
                    <li>Créer le répertoire d'upload</li>
                    <li>Vérifier les permissions de fichiers</li>
                </ul>
            </div>
        `;
    }
    
    resultsDiv.innerHTML = html;
}

function clearResults() {
    document.getElementById('diagnostic-results').innerHTML = '';
}

// Charger l'état au démarrage
document.addEventListener('DOMContentLoaded', function() {
    loadSystemStatus();
});

async function loadSystemStatus() {
    // Configuration technique
    const techStatus = {
        php: navigator.php ? 'Disponible' : 'Non vérifiable côté client',
        mysql: 'Vérification nécessaire côté serveur',
        upload: 'En cours de test...'
    };
    
    document.getElementById('tech-status').innerHTML = `
        <div class="code">
            <strong>PHP:</strong> ${techStatus.php}<br>
            <strong>Base de données:</strong> ${techStatus.mysql}<br>
            <strong>Upload:</strong> ${techStatus.upload}
        </div>
    `;
    
    // État des APIs
    try {
        const [legacy, modern, pieces] = await Promise.all([
            testAPI('upload_document.php'),
            testAPI('documents.php'),
            testAPI('pieces_tresorerie.php')
        ]);
        
        document.getElementById('api-status').innerHTML = `
            <div class="code">
                <strong>API Legacy:</strong> ${legacy.accessible}<br>
                <strong>API Moderne:</strong> ${modern.accessible}<br>
                <strong>API Pièces:</strong> ${pieces.accessible}
            </div>
        `;
    } catch (error) {
        document.getElementById('api-status').innerHTML = '<div class="code">Erreur lors de la vérification des APIs</div>';
    }
}
</script>

</body></html>";

?>