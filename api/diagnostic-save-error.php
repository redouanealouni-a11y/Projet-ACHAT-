<?php
/**
 * 🎯 DIAGNOSTIC: Problème "Erreur lors de la sauvegarde"
 * 
 * Ce script diagnostique tous les problèmes potentiels qui causent
 * l'erreur "Erreur lors de la sauvegarde" dans l'API pieces_tresorerie.php
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔍 Diagnostic - Erreur Sauvegarde Achat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .test-result { border-left: 4px solid #ccc; padding-left: 15px; margin: 10px 0; }
        .test-passed { border-color: #28a745; background-color: #d4edda; }
        .test-failed { border-color: #dc3545; background-color: #f8d7da; }
        .test-warning { border-color: #ffc107; background-color: #fff3cd; }
        .code-block { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h2><i class="fas fa-stethoscope"></i> Diagnostic - Erreur "Erreur lors de la sauvegarde"</h2>
                        <p class="mb-0">Analyse complète de l'API pieces_tresorerie.php</p>
                    </div>
                    <div class="card-body">
                        <div id="diagnostic-results"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        async function runDiagnostic() {
            const results = document.getElementById('diagnostic-results');
            results.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Diagnostic en cours...</div>';

            try {
                // Test 1: Vérifier l'accès à l'API
                const apiTest = await testApiAccess();
                addTestResult('api-access', 'Accès à l\'API pieces_tresorerie.php', apiTest);

                // Test 2: Tester la création d'un achat (envoi de données de test)
                const createTest = await testCreateAchat();
                addTestResult('create-achat', 'Création d\'un achat (données de test)', createTest);

                // Test 3: Vérifier les fonctionnalités de l'API
                const functionTest = await testApiFunctions();
                addTestResult('api-functions', 'Fonctionnalités API', functionTest);

                // Test 4: Vérifier la base de données
                const dbTest = await testDatabaseConnection();
                addTestResult('database', 'Connexion à la base de données', dbTest);

                // Test 5: Vérifier les permissions de fichiers
                const permTest = await testFilePermissions();
                addTestResult('permissions', 'Permissions de fichiers', permTest);

                // Test 6: Vérifier la configuration
                const configTest = await testConfiguration();
                addTestResult('configuration', 'Configuration système', configTest);

            } catch (error) {
                console.error('Erreur lors du diagnostic:', error);
                addTestResult('global-error', 'Erreur générale du diagnostic', {
                    status: 'error',
                    message: error.message,
                    details: 'Impossible d\'exécuter le diagnostic complet'
                });
            }
        }

        async function testApiAccess() {
            try {
                const response = await fetch('pieces_tresorerie.php');
                if (!response.ok) {
                    return {
                        status: 'failed',
                        message: `Erreur HTTP ${response.status}`,
                        details: 'L\'API n\'est pas accessible',
                        solution: 'Vérifiez que le serveur web fonctionne et que le fichier pieces_tresorerie.php existe'
                    };
                }
                
                const data = await response.json();
                if (data.error) {
                    return {
                        status: 'warning',
                        message: 'API accessible mais retourne une erreur',
                        details: data.message,
                        solution: 'Vérifiez la configuration de l\'API'
                    };
                }
                
                return {
                    status: 'passed',
                    message: 'API accessible et fonctionnelle',
                    details: 'Réponse OK: ' + JSON.stringify(data)
                };
            } catch (error) {
                return {
                    status: 'failed',
                    message: 'Impossible d\'accéder à l\'API',
                    details: error.message,
                    solution: 'Vérifiez que le serveur web fonctionne et que le fichier pieces_tresorerie.php existe'
                };
            }
        }

        async function testCreateAchat() {
            try {
                const testData = {
                    cletypedocument: 'facture_achat',
                    cletiers: 1,
                    clecompte: 1,
                    label: 'Test Diagnostic - ' + new Date().toISOString(),
                    date: '2025-11-04',
                    montantht: 350.00,
                    tauxtva: 19,
                    totaltva: 66.50,
                    montantttc: 416.50,
                    reference: 'TEST-001',
                    note: 'Achat de test pour diagnostic',
                    payement: 'especes',
                    cleetatdocument: 'brouillon'
                };

                const response = await fetch('pieces_tresorerie.php?action=create_achat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(testData)
                });

                if (!response.ok) {
                    const errorText = await response.text();
                    return {
                        status: 'failed',
                        message: 'Échec de la création d\'achat',
                        details: `HTTP ${response.status}: ${errorText}`,
                        solution: 'Vérifiez la logique de la fonction createAchat() dans pieces_tresorerie.php'
                    };
                }

                const data = await response.json();
                if (data.success) {
                    return {
                        status: 'passed',
                        message: 'Création d\'achat réussie',
                        details: `ID créé: ${data.data?.id}`,
                        data: data
                    };
                } else {
                    return {
                        status: 'failed',
                        message: 'Création d\'achat échouée',
                        details: data.message,
                        solution: 'Vérifiez les données envoyées et la logique de l\'API'
                    };
                }
            } catch (error) {
                return {
                    status: 'failed',
                    message: 'Erreur lors du test de création',
                    details: error.message,
                    solution: 'Vérifiez que l\'API est accessible et que les données sont correctement formatées'
                };
            }
        }

        async function testApiFunctions() {
            try {
                // Test GET
                const getResponse = await fetch('pieces_tresorerie.php?action=list_achats');
                const getData = await getResponse.json();
                
                return {
                    status: 'passed',
                    message: 'Fonctionnalités API testées',
                    details: {
                        get: getResponse.ok ? 'OK' : 'KO',
                        data: getData
                    }
                };
            } catch (error) {
                return {
                    status: 'failed',
                    message: 'Erreur lors du test des fonctions',
                    details: error.message,
                    solution: 'Vérifiez l\'implémentation des fonctions handleGet, handlePost, etc.'
                };
            }
        }

        async function testDatabaseConnection() {
            try {
                const response = await fetch('pieces_tresorerie.php?action=health_check');
                const data = await response.json();
                
                if (data.database_connected) {
                    return {
                        status: 'passed',
                        message: 'Connexion base de données',
                        details: 'Base de données accessible'
                    };
                } else {
                    return {
                        status: 'failed',
                        message: 'Problème de connexion base de données',
                        details: data.message || 'Erreur inconnue',
                        solution: 'Vérifiez la configuration de la base de données dans config/database.php'
                    };
                }
            } catch (error) {
                return {
                    status: 'failed',
                    message: 'Impossible de tester la base de données',
                    details: error.message,
                    solution: 'Vérifiez que la base de données fonctionne et que l\'API est accessible'
                };
            }
        }

        async function testFilePermissions() {
            try {
                const requiredFiles = [
                    '../config/database.php',
                    'pieces_tresorerie.php'
                ];
                
                const results = {};
                for (const file of requiredFiles) {
                    try {
                        const response = await fetch(file, { method: 'HEAD' });
                        results[file] = response.ok ? 'Accessible' : 'Non accessible';
                    } catch (e) {
                        results[file] = 'Erreur: ' + e.message;
                    }
                }
                
                const allOk = Object.values(results).every(r => r === 'Accessible');
                
                return {
                    status: allOk ? 'passed' : 'warning',
                    message: 'Test des permissions de fichiers',
                    details: results,
                    solution: allOk ? null : 'Vérifiez que tous les fichiers requis sont accessibles'
                };
            } catch (error) {
                return {
                    status: 'warning',
                    message: 'Test des permissions impossible',
                    details: error.message,
                    solution: 'Vérifiez les permissions des fichiers du projet'
                };
            }
        }

        async function testConfiguration() {
            const config = {
                phpVersion: '<?php echo PHP_VERSION; ?>',
                serverName: '<?php echo $_SERVER["SERVER_NAME"] ?? "Non défini"; ?>',
                requestMethod: '<?php echo $_SERVER["REQUEST_METHOD"]; ?>',
                scriptName: '<?php echo $_SERVER["SCRIPT_NAME"]; ?>',
                documentRoot: '<?php echo $_SERVER["DOCUMENT_ROOT"] ?? "Non défini"; ?>',
                currentTime: '<?php echo date("Y-m-d H:i:s"); ?>',
                timezone: '<?php echo date_default_timezone_get(); ?>'
            };
            
            return {
                status: 'passed',
                message: 'Configuration système',
                details: config,
                solution: null
            };
        }

        function addTestResult(testId, title, result) {
            const results = document.getElementById('diagnostic-results');
            const statusClass = result.status === 'passed' ? 'test-passed' : 
                               result.status === 'failed' ? 'test-failed' : 'test-warning';
            
            const icon = result.status === 'passed' ? 'fas fa-check-circle text-success' : 
                        result.status === 'failed' ? 'fas fa-times-circle text-danger' : 
                        'fas fa-exclamation-triangle text-warning';
            
            const html = `
                <div class="test-result ${statusClass}">
                    <h5><i class="${icon}"></i> ${title}</h5>
                    <p><strong>Statut:</strong> ${result.status.toUpperCase()}</p>
                    <p><strong>Message:</strong> ${result.message}</p>
                    ${result.details ? `<div class="mt-2"><strong>Détails:</strong><div class="code-block">${typeof result.details === 'object' ? JSON.stringify(result.details, null, 2) : result.details}</div></div>` : ''}
                    ${result.solution ? `<div class="mt-2 alert alert-info"><i class="fas fa-lightbulb"></i> <strong>Solution:</strong> ${result.solution}</div>` : ''}
                </div>
            `;
            
            results.innerHTML += html;
        }

        // Lancer le diagnostic au chargement
        runDiagnostic();
    </script>
</body>
</html>