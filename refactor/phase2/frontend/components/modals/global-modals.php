<!-- ========== MODALS GLOBALES ========== -->

<!-- Modal Transaction -->
<?php include 'transaction-modal.php'; ?>

<!-- Modal Confirmation -->
<div id="confirmModal" class="modal" style="display: none;">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-question-circle mr-2 text-yellow-600"></i>Confirmation</h2>
        </div>
        <div class="modal-body">
            <p id="confirmMessage">Êtes-vous sûr de vouloir effectuer cette action ?</p>
        </div>
        <div class="modal-footer">
            <button type="button" onclick="closeConfirmModal()" class="btn btn-outline">Annuler</button>
            <button type="button" id="confirmButton" class="btn btn-danger">Confirmer</button>
        </div>
    </div>
</div>

<!-- Modal Chargement -->
<div id="loadingModal" class="modal" style="display: none;">
    <div class="modal-content modal-sm">
        <div class="modal-body text-center">
            <div class="mb-4">
                <i class="fas fa-spinner fa-spin text-4xl text-blue-600"></i>
            </div>
            <p id="loadingMessage">Chargement en cours...</p>
        </div>
    </div>
</div>
