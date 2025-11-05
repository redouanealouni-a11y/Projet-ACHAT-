<!-- ========== MODAL NOUVELLE TRANSACTION ========== -->
<div id="transactionModal" class="modal" style="display: none;">
    <div class="modal-content modal-lg">
        <!-- Header -->
        <div class="modal-header">
            <h2><i class="fas fa-plus-circle mr-2"></i>Nouvelle Transaction</h2>
            <button class="modal-close" onclick="closeTransactionModal()">&times;</button>
        </div>
        
        <!-- Body -->
        <div class="modal-body">
            <form id="transactionForm" class="form-grid form-grid-2">
                <!-- Type de transaction -->
                <div class="form-group">
                    <label class="form-label">Type de transaction</label>
                    <select id="transaction-type" class="form-input form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <option value="recette">Recette</option>
                        <option value="depense">Dépense</option>
                        <option value="achat">Achat</option>
                    </select>
                </div>
                
                <!-- Compte -->
                <div class="form-group">
                    <label class="form-label">Compte</label>
                    <select id="transaction-account" class="form-input form-select">
                        <option value="">-- Sélectionner un compte --</option>
                    </select>
                </div>
                
                <!-- Description -->
                <div class="form-group col-span-2">
                    <label class="form-label">Description</label>
                    <input type="text" id="transaction-description" class="form-input" required placeholder="Description de la transaction">
                </div>
                
                <!-- Montant -->
                <div class="form-group">
                    <label class="form-label">Montant (€)</label>
                    <input type="number" id="transaction-amount" class="form-input" step="0.01" min="0" required placeholder="0.00">
                </div>
                
                <!-- Date -->
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" id="transaction-date" class="form-input" required>
                </div>
                
                <!-- Tiers -->
                <div class="form-group">
                    <label class="form-label">Tiers (optionnel)</label>
                    <select id="transaction-tiers" class="form-input form-select">
                        <option value="">-- Aucun --</option>
                    </select>
                </div>
                
                <!-- Référence -->
                <div class="form-group">
                    <label class="form-label">Référence (optionnel)</label>
                    <input type="text" id="transaction-reference" class="form-input" placeholder="Numéro de référence">
                </div>
                
                <!-- Notes -->
                <div class="form-group col-span-2">
                    <label class="form-label">Notes (optionnel)</label>
                    <textarea id="transaction-notes" class="form-input form-textarea" rows="3" placeholder="Notes complémentaires..."></textarea>
                </div>
            </form>
        </div>
        
        <!-- Footer -->
        <div class="modal-footer">
            <button type="button" onclick="closeTransactionModal()" class="btn btn-outline">
                <i class="fas fa-times mr-2"></i>Annuler
            </button>
            <button type="button" onclick="saveTransaction()" class="btn btn-primary">
                <i class="fas fa-save mr-2"></i>Enregistrer
            </button>
        </div>
    </div>
</div>
