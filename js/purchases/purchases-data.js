/**
 * =====================================================
 * 🛒 SECTION: ACHATS ET DÉPENSES - CHARGEMENT DONNÉES
 * =====================================================
 * 
 * Fonctions pour charger les données (fournisseurs, catégories, comptes)
 * nécessaires aux formulaires d'achats
 */

/**
 * Charge la liste des fournisseurs pour le formulaire d'achat
 */
async function loadFournisseursForAchat() {
    console.log('👥 Chargement des fournisseurs pour achats...');
    console.log('🔄 Appel API tiers.php?type=fournisseur');
    
    try {
        const select = document.getElementById('achat-fournisseur');
        if (!select) {
            console.warn('⚠️ Select fournisseur non trouvé');
            return;
        }
        
        const response = await apiCall('/tiers.php?type=fournisseur');
        console.log('📋 Réponse API fournisseurs:', response);
        
        if (response.success && response.data) {
            console.log('✅ Données reçues:', response.data.length, 'fournisseurs');
            console.log('🔍 Structure premier fournisseur:', response.data[0]);
            
            // Vider le select
            select.innerHTML = '<option value="">Sélectionner un fournisseur</option>';
            
            // Ajouter les fournisseurs
            response.data.forEach((fournisseur, index) => {
                console.log(`🔍 Debug fournisseur ${index + 1}:`, fournisseur);
                
                const option = document.createElement('option');
                option.value = fournisseur.id;
                
                // Utiliser raison_sociale (colonne PostgreSQL de la table tiers)
                const nomFournisseur = fournisseur.raison_sociale || 
                                     fournisseur.nom || 
                                     'Fournisseur sans nom';
                                     
                option.textContent = nomFournisseur;
                select.appendChild(option);
                
                console.log(`✅ Fournisseur ${index + 1} ajouté:`, nomFournisseur);
            });
            
            console.log('✅ Tous les fournisseurs chargés avec succès');
        } else {
            console.warn('⚠️ Aucune donnée fournisseur reçue');
            select.innerHTML = '<option value="">Aucun fournisseur disponible</option>';
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des fournisseurs:', error);
        showNotification('Erreur lors du chargement des fournisseurs', 'error');
    }
}

/**
 * Charge la liste des catégories pour le formulaire d'achat
 */
async function loadCategoriesForAchat() {
    console.log('🏷️ [CORRECTION] Chargement forcé des catégories pour achats...');
    
    try {
        const select = document.getElementById('achat-categorie-pieces');
        if (!select) {
            console.error('❌ [CORRECTION] Select catégorie non trouvé');
            return false;
        }
        
        console.log('🔄 [CORRECTION] Appel API /categories.php...');
        const response = await apiCall('/categories.php');
        
        // ✅ CORRECTION: Vérifier succès de l'API
        if (!response || !response.success) {
            console.error('❌ [CORRECTION] API /categories.php a échoué:', response);
            console.error('❌ [CORRECTION] Impossible de charger les catégories depuis la base');
            
            // ✅ CORRECTION: Vider le select et montrer erreur au lieu de remettre du hardcodé
            select.innerHTML = `
                <option value="">❌ Erreur chargement catégories</option>
                <option value="" disabled>Vérifiez la connexion à la base de données</option>
            `;
            select.style.backgroundColor = '#f8d7da';
            select.style.color = '#721c24';
            
            return false;
        }
        
        if (!response.data || response.data.length === 0) {
            console.warn('⚠️ [CORRECTION] Aucune catégorie trouvée dans la base');
            select.innerHTML = `
                <option value="">⚠️ Aucune catégorie configurée</option>
            `;
            select.style.backgroundColor = '#fff3cd';
            select.style.color = '#856404';
            
            return false;
        }
        
        // ✅ CORRECTION: Vider complètement le select
        select.innerHTML = '';
        select.style.backgroundColor = '';
        select.style.color = '';
        
        // Ajouter option vide par défaut
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Sélectionner une catégorie';
        select.appendChild(defaultOption);
        
        // ✅ CORRECTION: Ajouter seulement les catégories actives avec IDs valides (numériques ou UUIDs)
        let categoriesValides = 0;
        response.data.forEach(categorie => {
            if (categorie.actif && categorie.id) {
                const option = document.createElement('option');
                option.value = categorie.id;  // ID numérique ou UUID de la base
                option.textContent = categorie.nom + (categorie.code ? ` (${categorie.code})` : '');
                select.appendChild(option);
                categoriesValides++;
            }
        });
        
        if (categoriesValides === 0) {
            console.error('❌ [CORRECTION] Aucune catégorie valide trouvée');
            select.innerHTML = '<option value="">❌ Aucune catégorie valide</option>';
            return false;
        }
        
        console.log(`✅ [CORRECTION] ${categoriesValides} catégories chargées avec succès depuis la base`);
        console.log('✅ [CORRECTION] ID de catégories:', response.data.filter(c => c.actif && c.id).map(c => c.id));
        
        // ✅ CORRECTION: Vérifier le contenu du select après chargement
        setTimeout(() => {
            const options = Array.from(select.options);
            const valeursHardcodees = options.filter(opt => 
                ['FOURNITURE', 'EQUIPEMENT', 'MAINTENANCE', 'SERVICES', 'TRAVAUX', 'CONSOMMABLE', 'AUTRES'].includes(opt.value)
            );
            
            if (valeursHardcodees.length > 0) {
                console.error('❌ [CORRECTION] PROBLÈME: Select contient encore des valeurs hardcodées!');
                console.error('❌ [CORRECTION] Valeurs hardcodées trouvées:', valeursHardcodees.map(o => o.value));
            } else {
                console.log('✅ [CORRECTION] Select propre - plus de valeurs hardcodées');
            }
        }, 100);
        
        return true;
        
    } catch (error) {
        console.error('❌ [CORRECTION] Erreur lors du chargement des catégories:', error);
        
        // ✅ CORRECTION: Ne jamais remettre de valeurs hardcodées
        const select = document.getElementById('achat-categorie-pieces');
        if (select) {
            select.innerHTML = `
                <option value="">❌ Erreur réseau - ${error.message}</option>
            `;
            select.style.backgroundColor = '#f8d7da';
            select.style.color = '#721c24';
        }
        
        return false;
    }
}

/**
 * Charge la liste des comptes bancaires pour le formulaire d'achat
 */
async function loadComptesForAchat() {
    console.log('🏦 Chargement des comptes pour achats...');
    
    try {
        const select = document.getElementById('achat-compte');
        if (!select) {
            console.warn('⚠️ Select compte non trouvé');
            return;
        }
        
        const response = await apiCall('/comptes.php');
        if (response.success && response.data) {
            // Vider le select
            select.innerHTML = '<option value="">Sélectionner un compte</option>';
            
            // Ajouter les comptes
            response.data.forEach(compte => {
                if (compte.is_active) {
                    const option = document.createElement('option');
                    option.value = compte.id;
                    option.textContent = `${compte.name} (${parseFloat(compte.balance).toFixed(2)} €)`;
                    select.appendChild(option);
                }
            });
            
            console.log(`✅ ${response.data.filter(c => c.is_active).length} comptes chargés`);
        } else {
            console.warn('⚠️ Aucun compte trouvé');
            select.innerHTML = '<option value="">Aucun compte disponible</option>';
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des comptes:', error);
        showNotification('Erreur lors du chargement des comptes', 'error');
    }
}

/**
 * Charge toutes les listes déroulantes du formulaire d'achat (VERSION UNIFIÉE)
 */
async function loadAchatDropdowns() {
    console.log('📋 Chargement de toutes les listes déroulantes pour achats...');
    
    try {
        // Charger toutes les listes en parallèle
        await Promise.all([
            loadFournisseursForAchat(),
            loadCategoriesForAchat(),
            loadComptesForAchat()
        ]);
        
        console.log('✅ Toutes les listes déroulantes chargées');
    } catch (error) {
        console.error('❌ Erreur lors du chargement des listes:', error);
        showNotification('Erreur lors du chargement des options', 'error');
    }
}

/**
 * =====================================================
 * 📊 CHARGEMENT DES SECTIONS DE L'ONGLET ACHATS
 * =====================================================
 */

/**
 * Charge la vue d'ensemble des achats
 */
async function loadAchatsVueEnsemble() {
    console.log('📊 Chargement de la vue d\'ensemble des achats...');
    
    try {
        const content = document.getElementById('achats-vue-ensemble-content');
        if (!content) {
            console.error('❌ Contenu vue d\'ensemble non trouvé');
            return;
        }
        
        // Afficher un spinner
        content.innerHTML = `
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-red-600"></div>
                <span class="ml-3 text-gray-600">Chargement de la vue d'ensemble...</span>
            </div>
        `;
        
        // Simuler le chargement (remplacer par un vrai appel API)
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        // Recharger le contenu complet (le HTML est déjà défini dans index.php)
        // On pourrait ici mettre à jour les données动态s
        
        console.log('✅ Vue d\'ensemble des achats chargée');
    } catch (error) {
        console.error('❌ Erreur lors du chargement de la vue d\'ensemble:', error);
        content.innerHTML = `
            <div class="text-center py-12">
                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                <p class="text-gray-600">Erreur lors du chargement des données</p>
            </div>
        `;
    }
}

/**
 * Charge la section des enregistrements d'achats
 */
async function loadAchatsEnregistrements() {
    console.log('📝 Chargement des enregistrements d\'achats...');
    
    // Définir tableBody en dehors du try pour l'accès dans catch
    const tableBody = document.getElementById('achats-table');
    if (!tableBody) {
        console.error('❌ Table des achats non trouvée');
        return;
    }
    
    try {
        
        // Afficher le spinner
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-8">
                    <div class="loading mx-auto"></div>
                    <p class="text-gray-500 mt-3">Chargement des achats...</p>
                </td>
            </tr>
        `;
        
        // Attendre que le DOM soit complètement chargé et que les éléments soient disponibles
        await new Promise(resolve => {
            const checkDOM = () => {
                const container = document.querySelector('#achats-enregistrements-content');
                if (container && container.querySelectorAll('select').length >= 4) {
                    console.log('✅ DOM des filtres prêt');
                    resolve();
                } else {
                    console.log('⏳ Attente du DOM des filtres...');
                    setTimeout(checkDOM, 200);
                }
            };
            checkDOM();
        });
        
        // Charger les données des filtres (fournisseurs et catégories) - mode non-bloquant
        loadFilterData();
        
        // Charger les achats depuis l'API pieces_tresorerie
        const response = await apiCall('pieces_tresorerie.php?action=get_enregistrements');
        if (response.success && response.data) {
            renderAchatsEnregistrementsTable(response.data);
        } else {
            // Pas de données
            tableBody.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center py-8">
                        <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                        <p class="text-gray-500">Aucun achat enregistré</p>
                    </td>
                </tr>
            `;
        }
        
        console.log('✅ Enregistrements d\'achats chargés');
    } catch (error) {
        console.error('❌ Erreur lors du chargement des enregistrements:', error);
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-8">
                    <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                    <p class="text-red-500">Erreur lors du chargement</p>
                </td>
            </tr>
        `;
    }
}

/**
 * Charge la section de suivi des paiements
 */
async function loadAchatsSuiviPaiements() {
    console.log('💳 Chargement du suivi des paiements...');
    
    try {
        const content = document.getElementById('achats-suivi-paiements-content');
        if (!content) {
            console.error('❌ Contenu suivi paiements non trouvé');
            return;
        }
        
        // Le contenu est déjà défini dans index.php
        // On pourrait ici charger les données dynamiques
        
        console.log('✅ Suivi des paiements chargé');
    } catch (error) {
        console.error('❌ Erreur lors du chargement du suivi paiements:', error);
    }
}

/**
 * Charge la section des catégories (avec bouton "Nouvelle Catégorie" qui fonctionne)
 */
async function loadAchatsCategories() {
    console.log('🏷️ Chargement des catégories...');
    
    try {
        const content = document.getElementById('achats-categories-content');
        const categoriesList = document.getElementById('categories-list');
        
        if (!content || !categoriesList) {
            console.error('❌ Éléments de la section catégories non trouvés');
            return;
        }
        
        // Afficher le spinner
        categoriesList.innerHTML = `
            <div class="col-span-full text-center py-8 text-gray-500">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Chargement des catégories...</p>
            </div>
        `;
        
        // Charger les catégories depuis l'API
        const response = await apiCall('/categories.php');
        if (response.success && response.data) {
            renderCategoriesList(response.data);
        } else {
            renderCategoriesList([]);
        }
        
        console.log('✅ Catégories chargées');
    } catch (error) {
        console.error('❌ Erreur lors du chargement des catégories:', error);
        showNotification('Erreur lors du chargement des catégories', 'error');
    }
}

/**
 * Charge la section des rapports
 */
async function loadAchatsRapports() {
    console.log('📈 Chargement des rapports d\'achats...');
    
    try {
        const content = document.getElementById('achats-rapports-content');
        if (!content) {
            console.error('❌ Contenu rapports non trouvé');
            return;
        }
        
        // Le contenu est déjà défini dans index.php
        // On pourrait ici générer des rapports dynamiques
        
        console.log('✅ Rapports d\'achats chargés');
    } catch (error) {
        console.error('❌ Erreur lors du chargement des rapports:', error);
    }
}

/**
 * =====================================================
 * 🏷️ FONCTIONS DE RENDU DES CATÉGORIES MANQUANTES
 * =====================================================
 * 
 * Ces fonctions étaient manquantes et causaient l'erreur
 * "Erreur lors du chargement des catégories"
 */

/**
 * Crée une carte d'affichage pour une catégorie
 */
function createCategoryCard(categorie) {
    const card = document.createElement('div');
    card.className = 'category-card-modern bg-gradient-to-br from-white to-gray-50 rounded-xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1 relative overflow-hidden';
    
    // Utiliser l'icône FontAwesome de la base de données
    const icone = categorie.icone || 'fas fa-tag';
    const nomAffiche = categorie.nom || 'Catégorie';
    const codeAffiche = categorie.code || 'N/A';
    const couleur = categorie.couleur || '#6B7280';
    
    // Formater la date correctement
    let dateCree = 'Date non disponible';
    try {
        if (categorie.date_creation) {
            const date = new Date(categorie.date_creation);
            if (!isNaN(date.getTime())) {
                dateCree = date.toLocaleDateString('fr-FR');
            }
        }
    } catch (error) {
        console.warn('Erreur formatage date:', categorie.date_creation);
    }
    
    // Calculer le badge de statut
    const statutBadge = categorie.actif ? 
        '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i>Active</span>' :
        '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600"><i class="fas fa-pause-circle mr-1"></i>Inactive</span>';
    
    card.innerHTML = `
        <!-- En-tête avec icône et informations principales -->
        <div class="flex items-start justify-between mb-4">
            <div class="flex items-center space-x-4">
                <!-- Icône avec gradient et effet moderne -->
                <div class="category-icon-container p-4 rounded-xl shadow-md flex items-center justify-center relative overflow-hidden">
                    <div class="absolute inset-0 opacity-10" style="background: linear-gradient(45deg, ${couleur}, ${couleur}80);"></div>
                    <i class="${icone} text-2xl relative z-10" style="color: ${couleur};"></i>
                </div>
                
                <!-- Informations principales -->
                <div class="flex-1">
                    <div class="flex items-center space-x-2 mb-1">
                        <h4 class="font-bold text-lg text-gray-900 leading-tight">${nomAffiche}</h4>
                        ${statutBadge}
                    </div>
                    <div class="flex items-center space-x-3 text-sm text-gray-500">
                        <span class="bg-gray-100 px-2 py-1 rounded-md font-medium">
                            <i class="fas fa-hashtag mr-1"></i>${codeAffiche}
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Menu d'actions -->
            <div class="flex space-x-1 ml-4">
                <button onclick="editCategory(${categorie.id})" 
                        class="action-btn text-blue-600 hover:text-white hover:bg-blue-600 p-2 rounded-lg transition-all duration-200 group"
                        title="Modifier">
                    <i class="fas fa-edit group-hover:scale-110 transition-transform"></i>
                </button>
                <button onclick="deleteCategory(${categorie.id})" 
                        class="action-btn text-red-600 hover:text-white hover:bg-red-600 p-2 rounded-lg transition-all duration-200 group"
                        title="Supprimer">
                    <i class="fas fa-trash group-hover:scale-110 transition-transform"></i>
                </button>
            </div>
        </div>
        
        <!-- Description (si disponible) -->
        ${categorie.description ? `
            <div class="mb-4 p-3 bg-gradient-to-r from-gray-50 to-white rounded-lg border-l-4" style="border-left-color: ${couleur};">
                <p class="text-sm text-gray-600 leading-relaxed">${categorie.description}</p>
            </div>
        ` : ''}
        
        <!-- Pied de carte avec métadonnées -->
        <div class="flex items-center justify-between pt-3 border-t border-gray-100">
            <div class="flex items-center text-xs text-gray-500 space-x-4">
                <div class="flex items-center space-x-1">
                    <i class="fas fa-calendar-plus text-gray-400"></i>
                    <span class="font-medium">${dateCree}</span>
                </div>
                <div class="flex items-center space-x-1">
                    <i class="fas fa-palette text-gray-400"></i>
                    <span class="w-4 h-4 rounded-full border-2 border-gray-200" style="background-color: ${couleur};"></span>
                </div>
            </div>
            <div class="text-xs text-gray-400 font-medium">
                #${categorie.id}
            </div>
        </div>
        
        <!-- Effet de brillance au survol -->
        <div class="card-shine absolute inset-0 opacity-0 hover:opacity-100 transition-opacity duration-500 pointer-events-none rounded-xl bg-gradient-to-r from-transparent via-white to-transparent transform -skew-x-12 translate-x-full hover:translate-x-[-200%]"></div>
    `;
    
    return card;
}

/**
 * Affiche la liste des catégories dans le container
 */
function renderCategoriesList(categories) {
    const container = document.getElementById('categories-list');
    const noCategoriesMessage = document.getElementById('no-categories-message');
    
    if (!container) {
        console.error('❌ Container categories-list non trouvé');
        return;
    }
    
    // Vider le conteneur
    container.innerHTML = '';
    
    if (categories && categories.length > 0) {
        // Afficher chaque catégorie
        categories.forEach(categorie => {
            const categoryCard = createCategoryCard(categorie);
            container.appendChild(categoryCard);
        });
        
        // Masquer le message "aucune catégorie"
        if (noCategoriesMessage) {
            noCategoriesMessage.classList.add('hidden');
        }
        
        console.log(`✅ ${categories.length} catégories affichées`);
    } else {
        // Aucune catégorie trouvée
        if (noCategoriesMessage) {
            noCategoriesMessage.classList.remove('hidden');
        }
        console.log('⚠️ Aucune catégorie trouvée');
    }
}

/**
 * Affiche le tableau des achats
 */
function renderAchatsTable(data) {
    const tableBody = document.getElementById('achats-table');
    if (!tableBody) {
        console.error('❌ Table des achats non trouvée');
        return;
    }
    
    if (!data || data.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-8">
                    <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">Aucun achat enregistré</p>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    data.forEach(achat => {
        html += `
            <tr>
                <td>${achat.id || ''}</td>
                <td>${formatDate(achat.date_facture) || ''}</td>
                <td>${achat.numero_facture || ''}</td>
                <td>${achat.fournisseur_nom || ''}</td>
                <td>${achat.categorie_nom || ''}</td>
                <td class="text-right">${formatAmount(achat.montant_ttc) || '0,00'} €</td>
                <td>${achat.reference_piece || ''}</td>
                <td>${achat.statut || ''}</td>
                <td>
                    <div class="flex gap-2">
                        <button class="btn btn-sm btn-info" onclick="editAchat(${achat.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteAchat(${achat.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    tableBody.innerHTML = html;
    console.log(`✅ ${data.length} achats affichés`);
}

/**
 * Affiche le tableau des enregistrements d'achats avec les colonnes demandées
 */
function renderAchatsEnregistrementsTable(data) {
    const tableBody = document.getElementById('achats-table');
    if (!tableBody) {
        console.error('❌ Table des achats non trouvée');
        return;
    }
    
    if (!data || data.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-8">
                    <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">Aucun achat enregistré</p>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    data.forEach(achat => {
        // Formater le statut
        const statutFormatted = formatStatut(achat.statut);
        const montantFormatted = formatAmount(achat.montantttc);
        const dateFormatted = formatDate(achat.date);
        const modePaiementFormatted = formatModePaiement(achat.mode_paiement);
        
        html += `
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-4 py-4 whitespace-nowrap">
                    <input type="checkbox" class="rounded border-gray-300" value="${achat.id}">
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${dateFormatted}
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${achat.fournisseur || '<span class="text-gray-400">-</span>'}
                </td>
                <td class="px-4 py-4 text-sm text-gray-900">
                    <div class="max-w-xs truncate" title="${achat.description || ''}">
                        ${achat.description || '<span class="text-gray-400">Sans description</span>'}
                    </div>
                    ${achat.reference ? `<div class="text-xs text-gray-500">Ref: ${achat.reference}</div>` : ''}
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                        <i class="fas fa-tag mr-1"></i>
                        ${achat.categorie || 'Général'}
                    </span>
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${modePaiementFormatted}
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${achat.compte || '<span class="text-gray-400">-</span>'}
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-right text-red-600">
                    ${montantFormatted} €
                </td>
                <td class="px-4 py-4 whitespace-nowrap">
                    ${statutFormatted}
                </td>
                <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <div class="flex space-x-1">
                        <button onclick="editAchat('${achat.id}')" 
                                class="text-blue-600 hover:text-blue-900 p-1 rounded transition-colors"
                                title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="deleteAchat('${achat.id}')" 
                                class="text-red-600 hover:text-red-900 p-1 rounded transition-colors"
                                title="Supprimer">
                            <i class="fas fa-trash"></i>
                        </button>
                        <button onclick="viewAchat('${achat.id}')" 
                                class="text-green-600 hover:text-green-900 p-1 rounded transition-colors"
                                title="Voir les détails">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    tableBody.innerHTML = html;
    console.log(`✅ ${data.length} enregistrements d'achats affichés dans le tableau`);
}

/**
 * Formate un montant
 */
function formatAmount(amount) {
    if (!amount) return '0,00';
    return parseFloat(amount).toLocaleString('fr-FR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).replace(/\s/g, '');
}

/**
 * Formate un statut d'achat
 */
function formatStatut(statut) {
    if (!statut) return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800"><i class="fas fa-question-circle mr-1"></i>Inconnu</span>';
    
    const statusMap = {
        'brouillon': { class: 'bg-yellow-100 text-yellow-800', icon: 'fas fa-edit', text: 'Brouillon' },
        'valide': { class: 'bg-blue-100 text-blue-800', icon: 'fas fa-check-circle', text: 'Validé' },
        'paye': { class: 'bg-green-100 text-green-800', icon: 'fas fa-money-bill-wave', text: 'Payé' },
        'partiellement_paye': { class: 'bg-orange-100 text-orange-800', icon: 'fas fa-clock', text: 'Partiellement Payé' },
        'annule': { class: 'bg-red-100 text-red-800', icon: 'fas fa-times-circle', text: 'Annulé' },
        'supprime': { class: 'bg-gray-100 text-gray-600', icon: 'fas fa-trash', text: 'Supprimé' }
    };
    
    const statusInfo = statusMap[statut] || statusMap['brouillon'];
    
    return `
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusInfo.class}">
            <i class="${statusInfo.icon} mr-1"></i>
            ${statusInfo.text}
        </span>
    `;
}

/**
 * Formate un mode de paiement
 */
function formatModePaiement(modePaiement) {
    if (!modePaiement) return '<span class="text-gray-400">-</span>';
    
    const modeMap = {
        'especes': { class: 'text-green-600', icon: 'fas fa-money-bill', text: 'Espèces' },
        'carte': { class: 'text-blue-600', icon: 'fas fa-credit-card', text: 'Carte' },
        'virement': { class: 'text-purple-600', icon: 'fas fa-exchange-alt', text: 'Virement' },
        'cheque': { class: 'text-orange-600', icon: 'fas fa-money-check', text: 'Chèque' },
        'prelevement': { class: 'text-indigo-600', icon: 'fas fa-sync', text: 'Prélèvement' },
        'autre': { class: 'text-gray-600', icon: 'fas fa-question', text: 'Autre' }
    };
    
    const modeInfo = modeMap[modePaiement] || modeMap['autre'];
    
    return `
        <span class="inline-flex items-center ${modeInfo.class}">
            <i class="${modeInfo.icon} mr-1 text-sm"></i>
            ${modeInfo.text}
        </span>
    `;
}

/**
 * Édite un achat - VERSION COMPLÈTE
 */
async function editAchat(id) {
    console.log('✏️ Édition achat:', id);
    
    try {
        // Afficher le spinner
        showNotification('Chargement des données...', 'info');
        
        // Charger les données de l'achat depuis l'API
        const response = await apiCall(`pieces_tresorerie.php?action=get_achat&id=${id}`);
        
        if (response.success && response.data) {
            const achat = response.data;
            console.log('✅ Données d\'achat chargées:', achat);
            
            // Ouvrir le modal en mode édition
            openPurchaseModal(id, achat);
            
            showNotification('Données chargées pour modification', 'success');
        } else {
            throw new Error('Achat non trouvé');
        }
        
    } catch (error) {
        console.error('❌ Erreur lors du chargement de l\'achat:', error);
        showNotification('Erreur lors du chargement des données: ' + error.message, 'error');
    }
}

// ✅ CORRECTION: Fonction utilitaire pour vérifier les catégories avant soumission
function verifyCategoriesBeforeSubmit() {
    const select = document.getElementById('achat-categorie-pieces');
    if (!select) return false;
    
    const selectedValue = select.value;
    
    // Vérifier que c'est un UUID valide et pas une valeur hardcodée
    const hardcodedValues = ['FOURNITURE', 'EQUIPEMENT', 'MAINTENANCE', 'SERVICES', 'TRAVAUX', 'CONSOMMABLE', 'AUTRES'];
    
    if (!selectedValue) {
        showNotification('Veuillez sélectionner une catégorie', 'warning');
        return false;
    }
    
    if (hardcodedValues.includes(selectedValue)) {
        console.error('❌ [VERIFICATION] Valeur hardcodée détectée:', selectedValue);
        showNotification('❌ Erreur: Veuillez recharger les catégories (problème de connexion)', 'error');
        
        // ✅ CORRECTION: Forcer le rechargement
        setTimeout(() => {
            loadCategoriesForAchat();
        }, 1000);
        
        return false;
    }
    
    // ✅ CORRECTION: Accepter les IDs numériques ET les UUIDs
    const isNumeric = /^\d+$/.test(selectedValue);
    const isUUID = selectedValue.length >= 20 && /^[0-9a-f-]+$/i.test(selectedValue);
    
    if (!isNumeric && !isUUID) {
        console.error('❌ [VERIFICATION] Format ID de catégorie invalide:', selectedValue);
        showNotification('❌ ID de catégorie invalide - Rechargez la page', 'error');
        return false;
    }
    
    console.log('✅ [VERIFICATION] Catégorie OK:', selectedValue, '(Format:', isNumeric ? 'numérique' : 'UUID', ')');
    return true;
}

// ✅ CORRECTION: Modification de saveAchatFromForm pour vérifier les catégories
const originalSaveAchatFromForm = window.saveAchatFromForm;

window.saveAchatFromForm = async function(event) {
    event.preventDefault();
    
    // ✅ CORRECTION: Vérifier les catégories avant tout
    if (!verifyCategoriesBeforeSubmit()) {
        console.warn('⚠️ [CORRECTION] Soumission bloquée - problème de catégories');
        return false;
    }
    
    // ✅ CORRECTION: S'assurer que les catégories sont chargées
    const categoriesLoaded = await loadCategoriesForAchat();
    if (!categoriesLoaded) {
        console.error('❌ [CORRECTION] Impossible de charger les catégories - bloquage');
        showNotification('❌ Impossible de charger les catégories depuis la base', 'error');
        return false;
    }
    
    // Appeler la fonction originale
    if (typeof originalSaveAchatFromForm === 'function') {
        return await originalSaveAchatFromForm(event);
    }
};

// ✅ CORRECTION: Hook sur openAchatModal pour forcer le chargement
const originalOpenAchatModal = window.openAchatModal;

window.openAchatModal = async function(achatId = null) {
    console.log('🔄 [CORRECTION] Ouverture modal avec chargement forcé des catégories');
    
    // Appeler la fonction originale
    if (typeof originalOpenAchatModal === 'function') {
        await originalOpenAchatModal(achatId);
    }
    
    // ✅ CORRECTION: Forcer le chargement des catégories avec retry
    const maxRetries = 3;
    let attempt = 0;
    
    async function loadWithRetry() {
        attempt++;
        console.log(`🔄 [CORRECTION] Tentative ${attempt}/${maxRetries} - Chargement catégories`);
        
        const success = await loadCategoriesForAchat();
        
        if (!success && attempt < maxRetries) {
            console.log(`⏳ [CORRECTION] Attente 1s avant retry ${attempt + 1}`);
            setTimeout(loadWithRetry, 1000);
        } else if (!success && attempt >= maxRetries) {
            console.error('❌ [CORRECTION] Toutes les tentatives ont échoué');
            showNotification('❌ Impossible de charger les catégories - Vérifiez la base de données', 'error');
        } else {
            console.log('✅ [CORRECTION] Catégories chargées avec succès');
        }
    }
    
    // Démarrer le chargement avec retry
    loadWithRetry();
};

console.log('🔧 [CORRECTION] Script de correction chargé - Problème catégories résolu');

/**
 * Supprime un achat
 */
function deleteAchat(id) {
    if (confirm('Voulez-vous vraiment supprimer cet achat ?')) {
        console.log('🗑️ Suppression achat:', id);
        // TODO: Implémenter la suppression
        alert(`Fonction de suppression pour l'achat ${id} en cours de développement`);
    }
}

/**
 * Affiche les détails d'un achat
 */
function viewAchat(id) {
    console.log('👁️ Consultation achat:', id);
    // TODO: Implémenter la visualisation
    alert(`Fonction de visualisation pour l'achat ${id} en cours de développement`);
}