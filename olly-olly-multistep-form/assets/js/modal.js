/**
 * Modal functionality for Olly Olly Multi-step Form
 * Simple and reliable version
 */

(function($) {
    'use strict';
    
    let oompModal = null;
    
    class OllyOllyModal {
        constructor() {
            this.modal = $('#olly-olly-modal');
            this.modalContent = this.modal.find('.modal-content');
            this.isOpen = false;
            this.formInstance = null;
            this.init();
        }
        
        init() {
            this.bindEvents();
            console.log('OllyOllyModal initialized');
            
            // DEBUG: Verificar se os objetos estão disponíveis
            console.log('oomp_ajax object:', window.oomp_ajax);
            console.log('oomp_modal object:', window.oomp_modal);
        }
        
        bindEvents() {
            const self = this;
            
            // Open modal when clicking on links with #olly-form
            $(document).on('click', 'a[href="#olly-form"], button[data-modal="olly-form"]', function(e) {
                e.preventDefault();
                console.log('Modal trigger clicked');
                self.open();
            });
            
            // Close modal events
            $(document).on('click', '.modal-close, .modal-overlay', function(e) {
                e.preventDefault();
                self.close();
            });
            
            // Prevent closing when clicking inside modal content
            $(document).on('click', '.modal-container', function(e) {
                e.stopPropagation();
            });
            
            // Close on Escape key
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && self.isOpen) {
                    self.close();
                }
            });
        }
        
        open() {
            if (this.isOpen) return;
            
            console.log('Opening modal...');
            this.isOpen = true;
            
            // Add active class to show modal
            this.modal.fadeIn(300);
            $('body').addClass('modal-open').css('overflow', 'hidden');
            
            // Load form via AJAX
            this.loadForm();
        }
        
        close() {
            if (!this.isOpen) return;
            
            console.log('Closing modal...');
            this.isOpen = false;
            this.modal.fadeOut(300);
            $('body').removeClass('modal-open').css('overflow', '');
            
            // Clear content and form instance after closing
            setTimeout(() => {
                this.modalContent.html('<div class="modal-loader">Loading form...</div>');
                this.formInstance = null;
            }, 300);
        }
        
        loadForm() {
            const self = this;
            
            // Show loader
            this.modalContent.html(`
                <div class="modal-loader">
                    <div class="loader-spinner"></div>
                    <p>Loading form...</p>
                </div>
            `);
            
            // CORREÇÃO: Usar o objeto correto e nonce correto
            const ajaxUrl = window.oomp_ajax?.ajax_url || window.ajaxurl || '/wp-admin/admin-ajax.php';
            const nonce = window.oomp_ajax?.get_form_nonce || ''; // CORRIGIDO: usar get_form_nonce
            
            console.log('Loading form from:', ajaxUrl);
            console.log('Using nonce:', nonce);
            console.log('oomp_ajax object:', window.oomp_ajax);
            
            if (!nonce) {
                console.error('No nonce available for modal form');
                this.showError('Form configuration error. Please refresh the page.');
                return;
            }
            
            console.log('AJAX Payload:', {
                action: 'olly_olly_get_form',
                nonce: nonce,
                is_modal: '1'
            });
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'olly_olly_get_form',
                    nonce: nonce,
                    is_modal: '1'
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Form response:', response);
                    
                    if (response && response.success && response.data && response.data.form) {
                        self.modalContent.html(response.data.form);
                        self.initializeForm();
                    } else {
                        let errorMessage = 'Failed to load form';
                        if (response && response.data && response.data.message) {
                            errorMessage = response.data.message;
                        }
                        self.showError(errorMessage);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading form:', error);
                    console.error('Status:', status);
                    console.error('XHR response:', xhr.responseText);
                    
                    let errorMessage = 'Network error. Please try again.';
                    if (xhr.responseText) {
                        try {
                            const errorResponse = JSON.parse(xhr.responseText);
                            if (errorResponse.data && errorResponse.data.message) {
                                errorMessage = errorResponse.data.message;
                            }
                        } catch (e) {
                            // Não é JSON
                        }
                    }
                    
                    self.showError(errorMessage);
                }
            });
        }
        
        initializeForm() {
            const $formContainer = this.modal.find('.olly-olly-form-container');
            
            if ($formContainer.length) {
                console.log('Form container found in modal, initializing...');
                
                if (window.OllyOllyForm) {
                    // Create new form instance for modal
                    this.formInstance = new window.OllyOllyForm($formContainer, { 
                        isModal: true 
                    });
                    console.log('Form initialized successfully in modal');
                    
                    // Store reference for debugging
                    $formContainer.data('ollyOllyForm', this.formInstance);
                    
                    // Focus on first input
                    setTimeout(() => {
                        this.modal.find('#form-email').focus();
                    }, 100);
                } else {
                    console.error('OllyOllyForm class not found');
                    this.showError('Form initialization failed');
                }
            } else {
                console.error('Form container not found in modal');
                this.showError('Form container not found');
            }
        }
        
        showError(message) {
            this.modalContent.html(`
                <div class="modal-error">
                    <div class="error-icon">⚠️</div>
                    <h3>Error</h3>
                    <p>${message}</p>
                    <button class="btn-retry" onclick="window.oompModal.loadForm()">
                        Try Again
                    </button>
                    <button class="btn-close" onclick="window.oompModal.close()">
                        Close
                    </button>
                </div>
            `);
        }
    }
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        // Check if modal exists on page
        if ($('#olly-olly-modal').length) {
            console.log('Modal element found, initializing...');
            oompModal = new OllyOllyModal();
            window.oompModal = oompModal; // Make available globally
            
            // Debug: Verificar se há triggers
            const triggers = $('a[href="#olly-form"], button[data-modal="olly-form"]');
            console.log('Found', triggers.length, 'modal trigger(s) on page');
            
            // Se houver triggers, adicionar estilo visual
            if (triggers.length) {
                triggers.css({
                    'cursor': 'pointer',
                    'text-decoration': 'underline'
                });
            }
        } else {
            console.warn('Modal element #olly-olly-modal not found on page');
        }
    });
    
})(jQuery);