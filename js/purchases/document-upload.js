/**
 * 🎯 SYSTÈME D'UPLOAD DE DOCUMENTS - VERSION ROBUSTE
 * 
 * Script JavaScript pour gérer l'upload de documents de manière sécurisée
 * Compatible avec l'ancien et le nouveau backend
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

class DocumentUploadManager {
    constructor() {
        this.uploadConfig = {
            maxFileSize: 20 * 1024 * 1024, // 20MB
            allowedTypes: [
                'application/pdf',
                'image/jpeg', 'image/jpg', 'image/png', 'image/gif',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'text/plain', 'application/zip',
                'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet'
            ],
            allowedExtensions: ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'odt', 'ods'],
            apiEndpoint: 'documents.php',
            transactionFieldName: 'transaction_id'
        };
        
        this.init();
    }

    init() {
        console.log('🎯 Initialisation du gestionnaire d\'upload de documents...');
        this.bindEvents();
        this.createUploadZone();
        console.log('✅ Gestionnaire d\'upload initialisé');
    }

    /**
     * Lier les événements
     */
    bindEvents() {
        // Gestion du drag & drop
        document.addEventListener('dragover', (e) => this.handleDragOver(e));
        document.addEventListener('drop', (e) => this.handleDrop(e));
        document.addEventListener('dragleave', (e) => this.handleDragLeave(e));
        
        // Événements de clic
        document.addEventListener('click', (e) => {
            if (e.target.closest('#file-upload-button') || e.target.closest('.upload-zone')) {
                this.openFileDialog();
            }
        });
    }

    /**
     * Créer la zone d'upload
     */
    createUploadZone() {
        if (document.getElementById('upload-zone')) return;

        const uploadHTML = `
            <div id="upload-zone" class="upload-zone" style="display: none;">
                <div class="upload-content">
                    <i class="fas fa-cloud-upload-alt upload-icon"></i>
                    <h3>Glissez-déposez vos fichiers ici</h3>
                    <p>ou <button type="button" id="file-upload-button" class="btn btn-primary">parcourir les fichiers</button></p>
                    <small>Formats acceptés: PDF, images, documents Office. Taille max: 20 MB</small>
                </div>
                <input type="file" id="file-input" multiple style="display: none;" accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx,.txt,.zip,.odt,.ods">
            </div>
            
            <div id="uploaded-files" class="uploaded-files" style="display: none;">
                <h4><i class="fas fa-paperclip"></i> Documents téléchargés</h4>
                <ul id="file-list"></ul>
            </div>
        `;

        // Insérer la zone d'upload dans le modal d'achat
        const modalBody = document.querySelector('#achatModal .modal-body');
        if (modalBody) {
            modalBody.insertAdjacentHTML('beforeend', uploadHTML);
        }

        // Lier l'input fichier
        const fileInput = document.getElementById('file-input');
        if (fileInput) {
            fileInput.addEventListener('change', (e) => this.handleFileSelect(e));
        }
    }

    /**
     * Afficher la zone d'upload
     */
    showUploadZone() {
        const uploadZone = document.getElementById('upload-zone');
        const uploadedFiles = document.getElementById('uploaded-files');
        
        if (uploadZone) uploadZone.style.display = 'block';
        if (uploadedFiles) uploadedFiles.style.display = 'block';
        
        // Marquer la zone comme active
        if (uploadZone) uploadZone.classList.add('has-files');
    }

    /**
     * Cacher la zone d'upload
     */
    hideUploadZone() {
        const uploadZone = document.getElementById('upload-zone');
        const uploadedFiles = document.getElementById('uploaded-files');
        
        if (uploadZone) uploadZone.style.display = 'none';
        if (uploadedFiles) uploadedFiles.style.display = 'none';
        
        // Enlever la classe active
        if (uploadZone) uploadZone.classList.remove('has-files');
    }

    /**
     * Ouvrir la boîte de dialogue de sélection de fichiers
     */
    openFileDialog() {
        const fileInput = document.getElementById('file-input');
        if (fileInput) {
            fileInput.click();
        }
    }

    /**
     * Gestion du dragover
     */
    handleDragOver(e) {
        e.preventDefault();
        const uploadZone = document.getElementById('upload-zone');
        if (uploadZone) {
            uploadZone.classList.add('drag-over');
        }
    }

    /**
     * Gestion du dragleave
     */
    handleDragLeave(e) {
        e.preventDefault();
        const uploadZone = document.getElementById('upload-zone');
        if (uploadZone && !uploadZone.contains(e.relatedTarget)) {
            uploadZone.classList.remove('drag-over');
        }
    }

    /**
     * Gestion du drop
     */
    handleDrop(e) {
        e.preventDefault();
        const uploadZone = document.getElementById('upload-zone');
        if (uploadZone) {
            uploadZone.classList.remove('drag-over');
        }

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            this.handleFileUpload(files);
        }
    }

    /**
     * Gestion de la sélection de fichiers
     */
    handleFileSelect(e) {
        const files = e.target.files;
        if (files.length > 0) {
            this.handleFileUpload(files);
        }
    }

    /**
     * Valider un fichier
     */
    validateFile(file) {
        const errors = [];

        // Vérifier la taille
        if (file.size > this.uploadConfig.maxFileSize) {
            errors.push(`Le fichier "${file.name}" est trop volumineux (${this.formatFileSize(file.size)}). Taille maximale: ${this.formatFileSize(this.uploadConfig.maxFileSize)}`);
        }

        // Vérifier l'extension
        const extension = file.name.split('.').pop().toLowerCase();
        if (!this.uploadConfig.allowedExtensions.includes(extension)) {
            errors.push(`Le fichier "${file.name}" a un format non autorisé. Formats acceptés: ${this.uploadConfig.allowedExtensions.join(', ')}`);
        }

        // Vérifier le type MIME
        if (!this.uploadConfig.allowedTypes.includes(file.type) && !file.type.startsWith('image/')) {
            errors.push(`Le fichier "${file.name}" a un type MIME non autorisé: ${file.type}`);
        }

        return errors;
    }

    /**
     * Gérer l'upload de fichiers
     */
    async handleFileUpload(files) {
        console.log('📁 Upload de', files.length, 'fichier(s)');

        // Vérifier s'il y a une transaction active
        const transactionId = this.getCurrentTransactionId();
        if (!transactionId) {
            this.showNotification('Impossible d\'uploader: aucune transaction active', 'error');
            return;
        }

        // Valider tous les fichiers
        const validFiles = [];
        const allErrors = [];

        for (let file of files) {
            const errors = this.validateFile(file);
            if (errors.length === 0) {
                validFiles.push(file);
            } else {
                allErrors.push(...errors);
            }
        }

        // Afficher les erreurs de validation
        if (allErrors.length > 0) {
            this.showNotification(allErrors.join('<br>'), 'error');
        }

        if (validFiles.length === 0) return;

        // Afficher la zone d'upload
        this.showUploadZone();

        // Uploader chaque fichier
        for (let file of validFiles) {
            try {
                await this.uploadFile(file, transactionId);
                this.showNotification(`Fichier "${file.name}" uploadé avec succès`, 'success');
            } catch (error) {
                console.error('Erreur upload:', error);
                this.showNotification(`Erreur upload "${file.name}": ${error.message}`, 'error');
            }
        }

        // Recharger la liste des documents
        this.loadUploadedFiles(transactionId);
    }

    /**
     * Uploader un fichier
     */
    async uploadFile(file, transactionId) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('transaction_id', transactionId);
        formData.append('action', 'upload');

        console.log('📤 Upload de:', file.name);

        const response = await fetch(this.uploadConfig.apiEndpoint, {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            const errorData = await response.json();
            throw new Error(errorData.message || `Erreur HTTP: ${response.status}`);
        }

        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || 'Erreur inconnue');
        }

        return result;
    }

    /**
     * Charger la liste des fichiers uploadés
     */
    async loadUploadedFiles(transactionId) {
        try {
            const response = await fetch(`${this.uploadConfig.apiEndpoint}?action=list&transaction_id=${transactionId}`);
            const result = await response.json();

            if (result.success) {
                this.displayUploadedFiles(result.data);
            }
        } catch (error) {
            console.error('Erreur chargement fichiers:', error);
            this.showNotification('Erreur lors du chargement des documents', 'error');
        }
    }

    /**
     * Afficher la liste des fichiers uploadés
     */
    displayUploadedFiles(files) {
        const fileList = document.getElementById('file-list');
        if (!fileList) return;

        fileList.innerHTML = '';

        if (files.length === 0) {
            fileList.innerHTML = '<li class="no-files">Aucun document uploadé</li>';
            return;
        }

        files.forEach(file => {
            const li = document.createElement('li');
            li.className = 'uploaded-file';
            
            li.innerHTML = `
                <div class="file-info">
                    <i class="fas ${this.getFileIcon(file.mime_type)}"></i>
                    <div class="file-details">
                        <span class="file-name">${file.original_name}</span>
                        <small class="file-size">${this.formatFileSize(file.file_size)}</small>
                    </div>
                </div>
                <div class="file-actions">
                    <a href="${file.download_url}" target="_blank" class="btn btn-sm btn-outline-primary" title="Télécharger">
                        <i class="fas fa-download"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="documentUploadManager.deleteFile('${file.id}')" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            fileList.appendChild(li);
        });
    }

    /**
     * Supprimer un fichier
     */
    async deleteFile(fileId) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer ce document ?')) {
            return;
        }

        try {
            const response = await fetch(`${this.uploadConfig.apiEndpoint}?action=delete&id=${fileId}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            
            if (result.success) {
                this.showNotification('Document supprimé avec succès', 'success');
                
                // Recharger la liste
                const transactionId = this.getCurrentTransactionId();
                if (transactionId) {
                    this.loadUploadedFiles(transactionId);
                }
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            console.error('Erreur suppression:', error);
            this.showNotification(`Erreur suppression: ${error.message}`, 'error');
        }
    }

    /**
     * Obtenir l'ID de la transaction actuelle
     */
    getCurrentTransactionId() {
        // Tenter de récupérer l'ID depuis différents emplacements
        return window.currentTransactionId || 
               document.getElementById('transaction-id')?.value || 
               null;
    }

    /**
     * Obtenir l'icône appropriée pour le type de fichier
     */
    getFileIcon(mimeType) {
        if (mimeType?.includes('pdf')) return 'fa-file-pdf';
        if (mimeType?.includes('image/')) return 'fa-file-image';
        if (mimeType?.includes('word') || mimeType?.includes('document')) return 'fa-file-word';
        if (mimeType?.includes('excel') || mimeType?.includes('sheet')) return 'fa-file-excel';
        if (mimeType?.includes('zip') || mimeType?.includes('archive')) return 'fa-file-archive';
        return 'fa-file';
    }

    /**
     * Formater la taille de fichier
     */
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Afficher une notification
     */
    showNotification(message, type = 'info') {
        // Utiliser la fonction de notification existante si disponible
        if (typeof showNotification === 'function') {
            showNotification(message, type);
            return;
        }

        // Fallback : console.log
        console.log(`[${type.toUpperCase()}] ${message}`);

        // Créer une notification simple si nécessaire
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas ${this.getNotificationIcon(type)}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    /**
     * Obtenir l'icône de notification
     */
    getNotificationIcon(type) {
        switch (type) {
            case 'success': return 'fa-check-circle';
            case 'error': return 'fa-exclamation-circle';
            case 'warning': return 'fa-exclamation-triangle';
            default: return 'fa-info-circle';
        }
    }
}

// Styles CSS pour l'upload
const uploadStyles = document.createElement('style');
uploadStyles.textContent = `
/* === SYSTÈME D'UPLOAD DE DOCUMENTS === */

.upload-zone {
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    padding: 40px 20px;
    text-align: center;
    transition: all 0.3s ease;
    background: #f8f9fa;
    margin: 20px 0;
    cursor: pointer;
}

.upload-zone:hover,
.upload-zone.drag-over {
    border-color: #667eea;
    background: #f0f4ff;
}

.upload-zone.has-files {
    border-style: solid;
    border-color: #28a745;
    background: #f0fff4;
}

.upload-content h3 {
    color: #495057;
    margin: 10px 0;
    font-size: 1.1rem;
}

.upload-content p {
    color: #6c757d;
    margin: 10px 0;
}

.upload-icon {
    font-size: 3rem;
    color: #667eea;
    margin-bottom: 10px;
}

.uploaded-files {
    margin-top: 20px;
}

.uploaded-files h4 {
    color: #495057;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.1rem;
}

#file-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.uploaded-file {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 12px;
    margin-bottom: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.2s ease;
}

.uploaded-file:hover {
    border-color: #667eea;
    box-shadow: 0 2px 8px rgba(102, 126, 234, 0.1);
}

.file-info {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
}

.file-info i {
    font-size: 1.5rem;
    color: #667eea;
}

.file-details {
    display: flex;
    flex-direction: column;
}

.file-name {
    font-weight: 500;
    color: #495057;
}

.file-size {
    color: #6c757d;
    font-size: 0.85rem;
}

.file-actions {
    display: flex;
    gap: 8px;
}

.file-actions .btn {
    padding: 6px 10px;
    font-size: 0.85rem;
}

.no-files {
    text-align: center;
    color: #6c757d;
    font-style: italic;
    padding: 20px;
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 12px 20px;
    border-radius: 6px;
    color: white;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    animation: slideInRight 0.3s ease-out;
}

.notification-success {
    background: #28a745;
}

.notification-error {
    background: #dc3545;
}

.notification-warning {
    background: #ffc107;
    color: #212529;
}

.notification-info {
    background: #17a2b8;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
`;

document.head.appendChild(uploadStyles);

// Initialiser le gestionnaire d'upload
let documentUploadManager;

document.addEventListener('DOMContentLoaded', function() {
    documentUploadManager = new DocumentUploadManager();
    console.log('🚀 Système d\'upload de documents initialisé');
});

// Export pour usage global
window.documentUploadManager = documentUploadManager;