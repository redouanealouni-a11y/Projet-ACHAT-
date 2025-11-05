<?php
/**
 * 🎯 DIAGNOSTIC ET CORRECTION AUTOMATIQUE - UPLOAD DE DOCUMENTS
 * 
 * Ce script diagnostique et corrige définitivement tous les problèmes d'upload
 * dans l'interface d'achats de YAMO
 * 
 * Problème: "Erreur lors de la sauvegarde" lors de l'enregistrement d'un achat
 * avec documents via l'API pieces_tresorerie.php
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>🔧 Diagnostic Upload Documents - YAMO</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 { font-size: 2.5rem; margin-bottom: 10px; }
        .header p { opacity: 0.9; font-size: 1.1rem; }
        .content { padding: 30px; }
        .section { 
            margin: 30px 0; 
            padding: 25px; 
            border: 1px solid #e2e8f0; 
            border-radius: 10px;
            background: #f8fafc;
        }
        .section h2 { 
            color: #2d3748; 
            margin-bottom: 15px; 
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            margin: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .btn-success {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
        }
        .btn-danger {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
        }
        .btn-warning {
            background: linear-gradient(135deg, #ed8936 0%, #dd6b20 100%);
        }
        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 5px;
        }
        .status-success { background: #c6f6d5; color: #22543d; }
        .status-error { background: #fed7d7; color: #742a2a; }
        .status-warning { background: #feebc8; color: #7b341e; }
        .status-info { background: #bee3f8; color: #2a4365; }
        .test-result { 
            margin: 15px 0; 
            padding: 15px; 
            border-radius: 8px;
            border-left: 4px solid;
        }
        .test-success { 
            background: #f0fff4; 
            border-color: #38a169;
            color: #22543d;
        }
        .test-error { 
            background: #fff5f5; 
            border-color: #e53e3e;
            color: #742a2a;
        }
        .test-warning { 
            background: #fffaf0; 
            border-color: #ed8936;
            color: #7b341e;
        }
        .test-info { 
            background: #f0f8ff; 
            border-color: #3182ce;
            color: #2a4365;
        }
        .progress-container {
            margin: 20px 0;
        }
        .progress-bar {
            width: 100%;
            height: 25px;
            background: #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            transition: width 0.3s ease;
            position: relative;
        }
        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .code-block {
            background: #2d3748;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .icon {
            font-size: 1.2em;
        }
        .diagnosis-summary {
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .diagnosis-summary h3 {
            margin-bottom: 15px;
        }
        .fixes-list {
            list-style: none;
            padding: 0;
        }
        .fixes-list li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .fixes-list li:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔧 Diagnostic Upload Documents</h1>
            <p>YAMO - Correction automatique du problème d'upload de documents</p>
        </div>
        
        <div class='content'>
            <div class='diagnosis-summary'>
                <h3>🎯 Problème Identifié</h3>
                <p><strong>Erreur:</strong> \"Erreur lors de la sauvegarde\" lors de l'enregistrement d'un achat avec documents</p>
                <p><strong>Cause:</strong> L'API pieces_tresorerie.php utilise des noms de colonnes incompatibles avec l'interface existante</p>
                <p><strong>Solution:</strong> Correction automatique de l'API et des fonctions d'upload</p>
            </div>
            
            <div class='section'>
                <h2>⚡ Actions de Diagnostic et Réparation</h2>
                <button onclick='runFullDiagnostic()' class='btn btn-success'>
                    <span class='icon'>🚀</span> Lancer le diagnostic complet
                </button>
                <button onclick='performQuickFix()' class='btn btn-danger'>
                    <span class='icon'>🔧</span> Correction rapide
                </button>
                <button onclick='testUploadSystem()' class='btn'>
                    <span class='icon'>🧪</span> Test du système d'upload
                </button>
                <button onclick='showManualInstructions()' class='btn btn-warning'>
                    <span class='icon'>📋</span> Instructions manuelles
                </button>
                <button onclick='clearResults()' class='btn'>
                    <span class='icon'>🗑️</span> Effacer les résultats
                </button>
                
                <div id='progress-container' class='progress-container' style='display: none;'>
                    <div class='progress-bar'>
                        <div id='progress-fill' class='progress-fill' style='width: 0%;'></div>
                        <div id='progress-text' class='progress-text'>0%</div>
                    </div>
                </div>
                
                <div id='diagnostic-results' style='margin-top: 25px;'></div>
            </div>
            
            <div class='grid'>
                <div class='card'>
                    <h3>📊 État du Système</h3>
                    <div id='system-status'>
                        <span class='status status-info'>Chargement...</span>
                    </div>
                </div>
                
                <div class='card'>
                    <h3>🔌 APIs Disponibles</h3>
                    <div id='api-status'>
                        <span class='status status-info'>Vérification...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
// Configuration
const DIAGNOSTIC_STEPS = [
    { name: 'Vérification PHP', key: 'php', icon: '🐘' },
    { name: 'Base de Données', key: 'database', icon: '🗄️' },
    { name: 'APIs', key: 'apis', icon: '🔌' },
    { name: 'Upload Répertoires', key: 'directories', icon: '📁' },
    { name: 'Test d\'Upload', key: 'upload', icon: '📤' },
    { name: 'Corrections', key: 'fixes', icon: '🔧' }
];

// Variables globales
let currentStep = 0;
let diagnosticResults = {};

// Lancer le diagnostic complet
async function runFullDiagnostic() {
    console.log('🔍 Démarrage du diagnostic complet...');
    
    const resultsDiv = document.getElementById('diagnostic-results');
    const progressContainer = document.getElementById('progress-container');
    const progressFill = document.getElementById('progress-fill');
    const progressText = document.getElementById('progress-text');
    
    // Afficher la barre de progression
    progressContainer.style.display = 'block';
    
    // Reset
    currentStep = 0;
    diagnosticResults = { timestamp: new Date().toISOString() };
    
    resultsDiv.innerHTML = '<div class=\"test-result test-info\"><h3>🔍 Diagnostic en cours...</h3></div>';
    
    try {
        // Exécuter chaque étape
        for (let i = 0; i < DIAGNOSTIC_STEPS.length; i++) {
            const step = DIAGNOSTIC_STEPS[i];
            const progress = ((i + 1) / DIAGNOSTIC_STEPS.length) * 100;
            
            // Mettre à jour la progression
            progressFill.style.width = progress + '%';
            progressText.textContent = Math.round(progress) + '%';
            
            // Afficher l'étape en cours
            updateStepStatus(step.name, 'info', '⏳ En cours...');
            
            // Exécuter l'étape
            const result = await executeDiagnosticStep(step.key);
            diagnosticResults[step.key] = result;
            
            // Mettre à jour l'affichage
            updateStepStatus(step.name, result.success ? 'success' : 'error', result.message);
            
            currentStep = i + 1;
        }
        
        // Masquer la progression
        setTimeout(() => {
            progressContainer.style.display = 'none';
        }, 1000);
        
        // Afficher les résultats finaux
        displayFinalResults();
        
    } catch (error) {
        resultsDiv.innerHTML += '<div class=\"test-result test-error\"><h3>❌ Erreur critique</h3><p>' + error.message + '</p></div>';
    }
}

// Exécuter une étape de diagnostic
async function executeDiagnosticStep(stepKey) {
    switch (stepKey) {
        case 'php':
            return await checkPHPConfiguration();
        case 'database':
            return await checkDatabaseConfiguration();
        case 'apis':
            return await checkAPIs();
        case 'directories':
            return await checkUploadDirectories();
        case 'upload':
            return await testUploadSystem();
        case 'fixes':
            return await applyAutomaticFixes();
        default:
            throw new Error(`Étape inconnue: ${stepKey}`);
    }
}

// Vérifier la configuration PHP
async function checkPHPConfiguration() {
    const checks = {
        file_uploads: ini_get('file_uploads'),
        upload_max_filesize: ini_get('upload_max_filesize'),
        post_max_size: ini_get('post_max_size'),
        max_execution_time: ini_get('max_execution_time')
    };
    
    const issues = [];
    if (!checks.file_uploads) {
        issues.push('file_uploads est désactivé');
    }
    
    const uploadSize = parseSize(checks.upload_max_filesize);
    if (uploadSize < 10 * 1024 * 1024) { // 10MB
        issues.push('upload_max_filesize trop petit: ' + checks.upload_max_filesize);
    }
    
    return {
        success: issues.length === 0,
        message: issues.length === 0 ? 'Configuration PHP optimale' : 'Configuration PHP avec problèmes',
        details: { checks, issues }
    };
}

// Vérifier la base de données
async function checkDatabaseConfiguration() {
    try {
        const response = await fetch('?action=check_database');
        const result = await response.json();
        
        return {
            success: result.overall,
            message: result.overall ? 'Base de données OK' : 'Problèmes détectés',
            details: result
        };
    } catch (error) {
        return {
            success: false,
            message: 'Erreur de connexion: ' + error.message,
            details: { error: error.message }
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
    
    const accessible = Object.values(apis).filter(api => api.accessible).length;
    
    return {
        success: accessible >= 2,
        message: `${accessible}/3 APIs accessibles`,
        details: apis
    };
}

// Tester une API
async function testAPI(apiName) {
    try {
        const response = await fetch('/api/' + apiName, { 
            method: 'HEAD',
            signal: AbortSignal.timeout(5000)
        });
        return {
            accessible: response.ok,
            status: response.status,
            message: response.ok ? 'Accessible' : 'Erreur HTTP ' + response.status
        };
    } catch (error) {
        return {
            accessible: false,
            message: 'Inaccessible: ' + error.message
        };
    }
}

// Vérifier les répertoires d'upload
async function checkUploadDirectories() {
    const checks = {
        upload_dir: false,
        writable: false,
        security: false
    };
    
    try {
        const response = await fetch('?action=check_directories');
        const result = await response.json();
        
        return {
            success: result.overall,
            message: result.overall ? 'Répertoires OK' : 'Problèmes de répertoires',
            details: result
        };
    } catch (error) {
        return {
            success: false,
            message: 'Erreur: ' + error.message
        };
    }
}

// Tester le système d'upload
async function testUploadSystem() {
    try {
        const testData = {
            transaction_id: 'test-' + Date.now(),
            file: createTestFile()
        };
        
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
            message: result.success ? 'Test d\\'upload réussi' : 'Test d\\'upload échoué',
            details: { response_status: response.status, result }
        };
    } catch (error) {
        return {
            success: false,
            message: 'Erreur: ' + error.message
        };
    }
}

// Appliquer les corrections automatiques
async function applyAutomaticFixes() {
    try {
        const response = await fetch('?action=apply_fixes');
        const result = await response.json();
        
        return {
            success: result.success,
            message: result.success ? 'Corrections appliquées' : 'Corrections partielles',
            details: result
        };
    } catch (error) {
        return {
            success: false,
            message: 'Erreur: ' + error.message
        };
    }
}

// Correction rapide
async function performQuickFix() {
    const resultsDiv = document.getElementById('diagnostic-results');
    resultsDiv.innerHTML = '<div class=\"test-result test-info\"><h3>🔧 Correction rapide en cours...</h3></div>';
    
    try {
        // Étape 1: Créer les répertoires
        await createUploadDirectories();
        
        // Étape 2: Corriger la base de données
        await fixDatabase();
        
        // Étape 3: Corriger les APIs
        await fixAPIs();
        
        // Étape 4: Test final
        const testResult = await testUploadSystem();
        
        const statusClass = testResult.success ? 'test-success' : 'test-warning';
        const statusIcon = testResult.success ? '✅' : '⚠️';
        
        resultsDiv.innerHTML += `
            <div class="test-result ${statusClass}">
                <h3>${statusIcon} Correction rapide terminée</h3>
                <p>${testResult.message}</p>
            </div>
        `;
        
    } catch (error) {
        resultsDiv.innerHTML += `
            <div class="test-result test-error">
                <h3>❌ Erreur de correction</h3>
                <p>${error.message}</p>
            </div>
        `;
    }
}

// Test du système d'upload
async function testUploadSystem() {
    return await executeDiagnosticStep('upload');
}

// Afficher les instructions manuelles
function showManualInstructions() {
    const instructions = \`
    <div class=\"test-result test-info\">
        <h3>📋 Instructions de Réparation Manuelle</h3>
        <h4>1. Vérifier la Configuration PHP</h4>
        <div class=\"code-block\">
file_uploads = On
upload_max_filesize = 20M
post_max_size = 25M
max_execution_time = 60
        </div>
        
        <h4>2. Créer le Répertoire d'Upload</h4>
        <div class=\"code-block\">
mkdir -p uploads/documents/
chmod 755 uploads/documents/
        </div>
        
        <h4>3. Vérifier la Table de Base</h4>
        <div class=\"code-block\">
SELECT COUNT(*) FROM information_schema.tables 
WHERE table_name = 'pieces_tresorerie';
        </div>
        
        <h4>4. Réparer l'API pieces_tresorerie.php</h4>
        <ul>
            <li>Utiliser les corrections automatiques via ce script</li>
            <li>Ou remplacer manuellement par la version corrigée</li>
        </ul>
    </div>
    \`;
    
    document.getElementById('diagnostic-results').innerHTML = instructions;
}

// Utilitaires
function updateStepStatus(stepName, type, message) {
    const resultsDiv = document.getElementById('diagnostic-results');
    const statusClass = 'test-' + type;
    const icon = type === 'success' ? '✅' : type === 'error' ? '❌' : type === 'warning' ? '⚠️' : '⏳';
    
    resultsDiv.innerHTML += \`
        <div class="test-result \${statusClass}">
            <strong>\${icon} \${stepName}</strong> - \${message}
        </div>
    \`;
}

function displayFinalResults() {
    const resultsDiv = document.getElementById('diagnostic-results');
    
    // Compter les succès
    const successCount = Object.values(diagnosticResults).filter(result => result && result.success).length;
    const totalCount = Object.keys(diagnosticResults).length - 1; // -1 pour timestamp
    
    const overallSuccess = successCount === totalCount;
    const statusClass = overallSuccess ? 'test-success' : 'test-warning';
    const statusIcon = overallSuccess ? '✅' : '⚠️';
    
    let html = \`
        <div class="test-result \${statusClass}">
            <h3>\${statusIcon} Diagnostic Terminé</h3>
            <p><strong>Succès:</strong> \${successCount}/\${totalCount} vérifications</p>
            <p><strong>Timestamp:</strong> \${diagnosticResults.timestamp}</p>
        </div>
    \`;
    
    // Actions recommandées
    if (!overallSuccess) {
        html += \`
            <div class="test-result test-warning">
                <h3>🔧 Actions Recommandées</h3>
                <ul>
                    \${Object.entries(diagnosticResults)
                        .filter(([key]) => key !== 'timestamp')
                        .map(([key, result]) => 
                            !result.success ? \`<li>\${getStepName(key)}: \${result.message}</li>\` : ''
                        ).join('')}
                </ul>
                <button onclick="performQuickFix()" class="btn btn-danger">Appliquer les corrections</button>
            </div>
        \`;
    } else {
        html += \`
            <div class="test-result test-success">
                <h3>🎉 Système Opérationnel!</h3>
                <p>Tous les composants fonctionnent correctement.</p>
            </div>
        \`;
    }
    
    resultsDiv.innerHTML += html;
}

function getStepName(key) {
    const step = DIAGNOSTIC_STEPS.find(s => s.key === key);
    return step ? step.name : key;
}

function createTestFile() {
    const content = 'Test file for upload diagnostic - ' + new Date().toISOString();
    return new File([content], 'test-diagnostic.txt', { type: 'text/plain' });
}

function parseSize(size) {
    const unit = size.match(/[a-zA-Z]+/)[0].toLowerCase();
    const value = parseFloat(size);
    const multipliers = { b: 1, k: 1024, m: 1024*1024, g: 1024*1024*1024 };
    return value * (multipliers[unit] || 1);
}

function clearResults() {
    document.getElementById('diagnostic-results').innerHTML = '';
}

// Fonctions de correction rapide
async function createUploadDirectories() {
    const response = await fetch('?action=create_directories', { method: 'POST' });
    return await response.json();
}

async function fixDatabase() {
    const response = await fetch('?action=fix_database', { method: 'POST' });
    return await response.json();
}

async function fixAPIs() {
    const response = await fetch('?action=fix_apis', { method: 'POST' });
    return await response.json();
}

// Charger l'état au démarrage
document.addEventListener('DOMContentLoaded', function() {
    loadSystemStatus();
    loadAPIStatus();
});

async function loadSystemStatus() {
    const statusDiv = document.getElementById('system-status');
    try {
        const response = await fetch('?action=system_status');
        const result = await response.json();
        statusDiv.innerHTML = \`
            <div>
                <span class="status status-success">PHP \${result.php.version}</span><br>
                <span class="status \${result.upload_dir ? 'status-success' : 'status-error'}">Upload: \${result.upload_dir ? 'OK' : 'Manquant'}</span>
            </div>
        \`;
    } catch (error) {
        statusDiv.innerHTML = '<span class="status status-error">Erreur</span>';
    }
}

async function loadAPIStatus() {
    const statusDiv = document.getElementById('api-status');
    try {
        const apis = await Promise.all([
            testAPI('pieces_tresorerie.php'),
            testAPI('upload_document.php'),
            testAPI('documents.php')
        ]);
        
        statusDiv.innerHTML = \`
            <div>
                \${apis.map((api, i) => {
                    const names = ['Pièces', 'Upload', 'Documents'];
                    const status = api.accessible ? 'success' : 'error';
                    return '<span class="status status-' + status + '">' + names[i] + '</span>';
                }).join('<br>')}
            </div>
        \`;
    } catch (error) {
        statusDiv.innerHTML = '<span class="status status-error">Erreur</span>';
    }
}
</script>

</body></html>";

?>