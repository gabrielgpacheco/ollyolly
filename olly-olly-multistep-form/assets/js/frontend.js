/**
 * Olly Olly Multi-step Form - Frontend JavaScript
 * Simple and working version for modal and page forms
 */

(function($) {
    'use strict';
    
    // Global configuration
    const OOMP_CONFIG = {
        ajaxUrl: window.oomp_ajax?.ajax_url || '/wp-admin/admin-ajax.php',
        getFormNonce: window.oomp_ajax?.get_form_nonce || '',
        saveStepNonce: window.oomp_ajax?.save_step_nonce || '',
        submitFormNonce: window.oomp_ajax?.submit_form_nonce || '',
        isModal: false
    };
    
    console.log('OOMP_CONFIG loaded:', OOMP_CONFIG);
    
    // Main Form Class
    class OllyOllyForm {
        constructor(formContainer, options = {}) {
            this.formContainer = formContainer;
            this.options = options || {};
            this.currentStep = 1;
            this.isLoading = false;
            this.init();
        }
        
        init() {
            console.log('Form initialized with options:', this.options);
            OOMP_CONFIG.isModal = this.options.isModal || false;
            
            // Store the current step from data attribute
            const activeStep = this.formContainer.find('.form-step.active');
            if (activeStep.length) {
                this.currentStep = parseInt(activeStep.data('step')) || 1;
            } else {
                // Se nenhum step estiver ativo, ativar o primeiro
                const $firstStep = this.formContainer.find('.form-step').first();
                if ($firstStep.length) {
                    $firstStep.addClass('active');
                    this.currentStep = parseInt($firstStep.data('step')) || 1;
                    console.log('No active step found, activating first step');
                }
            }
            
            this.bindEvents();
            this.setupPhoneMask();
            
            console.log('Current step set to:', this.currentStep);
        }
        
        bindEvents() {
            const self = this;
            
            // Next buttons - event delegation for dynamically loaded content
            this.formContainer.on('click', '.btn-next', function(e) {
                e.preventDefault();
                const $button = $(this);
                const step = $button.closest('.form-step').data('step') || self.currentStep;
                self.handleNext(step, $button);
            });
            
            // Back buttons
            this.formContainer.on('click', '.btn-back', function(e) {
                e.preventDefault();
                const $button = $(this);
                const step = $button.closest('.form-step').data('step') || self.currentStep;
                self.handleBack(step, $button);
            });
            
            // Restart button
            this.formContainer.on('click', '.restart-form', function(e) {
                e.preventDefault();
                self.restartForm();
            });
            
            // Real-time validation
            this.formContainer.on('blur', 'input[required]', function() {
                self.validateField($(this));
            });
            
            // Enter key to submit
            this.formContainer.on('keypress', 'input', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    $(this).closest('.form-step').find('.btn-next').click();
                }
            });
        }
        
        setupPhoneMask() {
            const $phoneField = this.formContainer.find('#form-phone');
            if ($phoneField.length) {
                $phoneField.on('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    
                    if (value.length > 10) {
                        value = value.substring(0, 10);
                    }
                    
                    if (value.length >= 6) {
                        value = `(${value.substring(0, 3)}) ${value.substring(3, 6)} - ${value.substring(6)}`;
                    } else if (value.length >= 3) {
                        value = `(${value.substring(0, 3)}) ${value.substring(3)}`;
                    } else if (value.length > 0) {
                        value = `(${value}`;
                    }
                    
                    e.target.value = value;
                });
            }
        }
        
    async handleNext(step, $button) {
    if (this.isLoading) return;
    
    console.log('Moving from step', step, 'to step', step + 1);
    
    // Validate current step
    if (!this.validateStep(step)) {
        return;
    }
    
    this.isLoading = true;
    this.showLoading($button);
    
    try {
        // Save current step data
        await this.saveStepData(step);
        
        // Se for o step 3, validar o formulário COMPLETO antes de submeter
        if (step === 3) {
            console.log('Step 3 completed, validating entire form...');
            
            // Validar todos os campos do formulário usando sessionStorage
            const validation = this.validateFinalForm();
            
            if (!validation.valid) {
                throw new Error('Form validation failed: ' + validation.errors.join('<br>'));
            }
            
            console.log('Form validated, submitting final form...');
            const submitResult = await this.submitFinalForm();
            
            if (!submitResult.success) {
                throw new Error('Form submission failed: ' + (submitResult.data?.message || 'Unknown error'));
            }
            
            console.log('Form submitted successfully:', submitResult);
        }
        
        // Load next step
        const nextStep = step + 1;
        await this.loadStep(nextStep);
        
    } catch (error) {
        console.error('Error advancing step:', error);
        
        // Mostrar erros de forma amigável
        if (error.message.includes('Form validation failed')) {
            // Extrair apenas as mensagens de erro (remover o prefixo)
            const errorMessage = error.message.replace('Form validation failed: ', '');
            this.showError(errorMessage);
        } else if (error.message.includes('Form submission failed')) {
            this.showError('Failed to submit form. Please try again.');
        } else {
            this.showError('An error occurred. Please try again.');
        }
    } finally {
        this.isLoading = false;
        this.hideLoading($button);
    }
}
        
        async handleBack(step, $button) {
            if (this.isLoading) return;
            
            console.log('Moving back from step', step, 'to step', step - 1);
            
            this.isLoading = true;
            this.showLoading($button, true);
            
            try {
                const prevStep = step - 1;
                await this.loadStep(prevStep);
            } catch (error) {
                console.error('Error going back:', error);
                this.showError('An error occurred. Please try again.');
            } finally {
                this.isLoading = false;
                this.hideLoading($button, true);
            }
        }
        
        validateStep(step) {
            let isValid = true;
            const $step = this.formContainer.find(`.step-${step}`);
            
            // Check all required fields
            $step.find('input[required]').each((index, input) => {
                if (!this.validateField($(input))) {
                    isValid = false;
                }
            });
            
            return isValid;
        }
        
        validateField($input) {
            const value = $input.val().trim();
            const fieldName = $input.attr('name') || $input.attr('id') || '';
            
            // Clear previous error
            this.clearFieldError($input);
            
            // Check if empty
            if (!value) {
                this.showFieldError($input, 'This field is required');
                return false;
            }
            
            // Email validation
            if ($input.attr('type') === 'email' || fieldName.includes('email')) {
                if (!this.isValidEmail(value)) {
                    this.showFieldError($input, 'Please enter a valid email address');
                    return false;
                }
            }
            
            // Name validation
            if (fieldName.includes('name') && value.length < 2) {
                this.showFieldError($input, 'Name must be at least 2 characters');
                return false;
            }
            
            // Phone validation
            if (fieldName.includes('phone')) {
                const cleanPhone = value.replace(/\D/g, '');
                if (cleanPhone.length < 10) {
                    this.showFieldError($input, 'Phone number must have at least 10 digits');
                    return false;
                }
            }
            
            return true;
        }
        
        isValidEmail(email) {
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return regex.test(email);
        }
        
        showFieldError($input, message) {
            $input.addClass('error');
            const $hint = $input.siblings('.form-hint');
            if ($hint.length) {
                $hint.text(message);
            } else {
                $input.after(`<div class="form-hint">${message}</div>`);
            }
        }
        
        clearFieldError($input) {
            $input.removeClass('error');
            $input.siblings('.form-hint').text('');
        }
        
        async saveStepData(step) {
    const $step = this.formContainer.find(`.step-${step}`);
    const data = {};
    
    // Collect all input values from this step
    $step.find('input, textarea, select').each((index, element) => {
        const $element = $(element);
        const name = $element.attr('name');
        if (name) {
            data[name] = $element.val().trim();
        }
    });
    
    console.log('Saving step', step, 'data:', data);
    
    // Save to session storage
    try {
        sessionStorage.setItem(`oomp_step${step}`, JSON.stringify(data));
        console.log('Saved to sessionStorage:', `oomp_step${step}`, data);
    } catch (e) {
        console.warn('Could not save to sessionStorage:', e);
    }
    
    // Also save to a global object for easy access
    if (!window.oompFormData) {
        window.oompFormData = {};
    }
    window.oompFormData[`step${step}`] = data;
    
    // Send to server
    return $.ajax({
        url: OOMP_CONFIG.ajaxUrl,
        type: 'POST',
        data: {
            action: 'olly_olly_save_step_data',
            nonce: OOMP_CONFIG.saveStepNonce,
            step: step,
            data: data
        },
        dataType: 'json'
    });
}

        
        async loadStep(step) {
            console.log('Loading step', step);
            
            try {
                const response = await $.ajax({
                    url: OOMP_CONFIG.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: `olly_olly_get_step${step}`,
                        nonce: OOMP_CONFIG.getFormNonce, // CORRIGIDO: usar getFormNonce
                        is_modal: OOMP_CONFIG.isModal ? '1' : '0'
                    },
                    dataType: 'json'
                });
                
                console.log('AJAX response for step', step, ':', response);
                
                if (response.success && response.data && response.data.html) {
                    // REMOVER TODOS OS STEPS EXISTENTES
                    this.formContainer.find('.form-step').remove();
                    
                    // ADICIONAR O NOVO STEP
                    this.formContainer.append(response.data.html);
                    
                    // ATUALIZAR O STEP ATUAL
                    this.currentStep = step;
                    
                    // ATIVAR O STEP
                    this.activateCurrentStep(step);
                    
                    // CARREGAR DADOS SALVOS
                    this.loadSavedData(step);
                    
                    console.log('Step', step, 'loaded successfully');
                    
                } else {
                    console.error('Invalid response format:', response);
                    throw new Error('Invalid response from server');
                }
            } catch (error) {
                console.error('Error in loadStep:', error);
                console.error('Error status:', error.status);
                console.error('Error response:', error.responseText);
                
                // Parse error message if available
                let errorMessage = 'Session expired. Please refresh the page and try again.';
                
                try {
                    const errorResponse = JSON.parse(error.responseText);
                    if (errorResponse.data && errorResponse.data.message) {
                        errorMessage = errorResponse.data.message;
                    } else if (errorResponse.message) {
                        errorMessage = errorResponse.message;
                    }
                } catch (e) {
                    // Not JSON
                }
                
                // Tratamento específico para erro 400
                if (error.status === 400) {
                    this.showError(errorMessage);
                    
                    // Tentar recarregar o nonce
                    try {
                        const nonceResponse = await $.ajax({
                            url: OOMP_CONFIG.ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'olly_olly_refresh_nonce',
                                get_nonce: '1'
                            },
                            dataType: 'json'
                        });
                        
                        if (nonceResponse.success && nonceResponse.data && nonceResponse.data.nonce) {
                            OOMP_CONFIG.getFormNonce = nonceResponse.data.nonce;
                            console.log('Nonce refreshed to:', OOMP_CONFIG.getFormNonce);
                            return this.loadStep(step); // Tentar novamente
                        }
                    } catch (nonceError) {
                        console.error('Failed to refresh nonce:', nonceError);
                    }
                } else if (error.status === 0) {
                    this.showError('Network error. Please check your connection.');
                } else {
                    this.showError('Failed to load form step. Please try again.');
                }
                
                throw error;
            }
        }
        
        async submitFinalForm() {
    console.log('Submitting final form...');
    
    // Primeiro validar o formulário
    const validation = this.validateFinalForm();
    
    if (!validation.valid) {
        throw new Error('Form validation failed: ' + validation.errors.join('<br>'));
    }
    
    // Usar os dados já coletados da validação
    const formData = validation.formData;
    
    console.log('Final form data to submit:', formData);
    
    // DEBUG: Log do payload
    const payload = {
        action: 'olly_olly_form_submit',
        nonce: OOMP_CONFIG.submitFormNonce,
        olly_olly_form_nonce: OOMP_CONFIG.submitFormNonce,
        email: formData.email || '',
        full_name: formData.full_name || formData.name || '',
        phone: formData.phone || '',
        is_modal: OOMP_CONFIG.isModal ? '1' : '0'
    };
    
    console.log('AJAX Payload:', payload);
    
    try {
        const response = await $.ajax({
            url: OOMP_CONFIG.ajaxUrl,
            type: 'POST',
            data: payload,
            dataType: 'json'
        });
        
        console.log('Form submission response:', response);
        return response;
        
    } catch (error) {
        console.error('Error submitting form:', error);
        console.error('Error status:', error.status);
        console.error('Error response:', error.responseText);
        throw error;
    }
}

// Adicione este método à classe para coletar dados manualmente
        collectFormData() {
            const data = {};
            
            // Procurar por todos os steps no container
            this.formContainer.find('.form-step').each((index, stepElement) => {
                const $step = $(stepElement);
                
                // Coletar inputs deste step
                $step.find('input').each((i, input) => {
                    const $input = $(input);
                    const name = $input.attr('name');
                    const value = $input.val().trim();
                    
                    if (name && value) {
                        data[name] = value;
                    }
                });
            });
            
            console.log('Collected form data manually:', data);
            return data;
        }
        
        activateCurrentStep(step) {
            console.log('Activating step', step);
            
            // Encontrar todos os steps
            const $allSteps = this.formContainer.find('.form-step');
            console.log('Total steps found:', $allSteps.length);
            
            // Remover a classe active de todos os steps
            $allSteps.removeClass('active');
            
            // Adicionar a classe active ao step atual
            const $currentStep = this.formContainer.find(`.step-${step}`);
            
            if ($currentStep.length) {
                $currentStep.addClass('active');
                console.log(`Step ${step} marked as active`);
            } else {
                console.warn(`Step ${step} element not found, looking for any step...`);
                
                // Ativar o primeiro step como fallback
                const $firstStep = $allSteps.first();
                if ($firstStep.length) {
                    $firstStep.addClass('active');
                    const fallbackStep = $firstStep.data('step') || 1;
                    console.log(`Activated step ${fallbackStep} as fallback`);
                    this.currentStep = fallbackStep;
                }
            }
        }
        
        loadSavedData(step) {
            try {
                const savedData = sessionStorage.getItem(`oomp_step${step}`);
                if (savedData) {
                    const data = JSON.parse(savedData);
                    const $step = this.formContainer.find(`.step-${step}`);
                    
                    Object.keys(data).forEach(key => {
                        const $input = $step.find(`[name="${key}"]`);
                        if ($input.length) {
                            $input.val(data[key]);
                        }
                    });
                }
            } catch (e) {
                console.warn('Could not load saved data:', e);
            }
        }
        
        showLoading($button, isBack = false) {
            $button.prop('disabled', true).addClass('loading');
            const originalText = $button.find('.btn-text').text();
            $button.data('original-text', originalText);
            $button.find('.btn-text').text(isBack ? 'Going back...' : 'Loading...');
        }
        
        hideLoading($button, isBack = false) {
            $button.prop('disabled', false).removeClass('loading');
            const originalText = $button.data('original-text') || (isBack ? 'Go back' : 'Next');
            $button.find('.btn-text').text(originalText);
        }
        
        showError(message) {
            // Simple alert for now - can be replaced with a modal or toast
            alert(message);
        }
        
        restartForm() {
            console.log('Restarting form...');
            
            // Clear all session data
            for (let i = 1; i <= 4; i++) {
                sessionStorage.removeItem(`oomp_step${i}`);
            }
            
            // Clear PHP session via AJAX if needed
            $.ajax({
                url: OOMP_CONFIG.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'olly_olly_clear_session',
                    nonce: OOMP_CONFIG.getFormNonce // CORRIGIDO
                },
                dataType: 'json'
            }).then(() => {
                // Go back to step 1
                this.loadStep(1);
            }).catch((error) => {
                console.error('Error clearing session:', error);
                // Still try to load step 1
                this.loadStep(1);
            });
        }

        // Método para validar o formulário final (usando sessionStorage)
validateFinalForm() {
    console.log('=== VALIDATING FINAL FORM ===');
    
    const errors = [];
    const formData = {};
    
    // Coletar dados de TODOS os steps do sessionStorage
    for (let i = 1; i <= 3; i++) {
        try {
            const savedData = sessionStorage.getItem(`oomp_step${i}`);
            if (savedData) {
                const stepData = JSON.parse(savedData);
                Object.assign(formData, stepData);
            }
        } catch (e) {
            console.warn(`Could not load step ${i} data:`, e);
        }
    }
    
    console.log('Form data collected from sessionStorage:', formData);
    
    // Verificar email
    if (!formData.email || !formData.email.trim()) {
        errors.push('Email address is required');
    } else if (!this.isValidEmail(formData.email.trim())) {
        errors.push('Please enter a valid email address');
    }
    
    // Verificar nome
    const nameField = formData.full_name || formData.name;
    if (!nameField || !nameField.trim()) {
        errors.push('Full name is required');
    } else if (nameField.trim().length < 2) {
        errors.push('Full name must be at least 2 characters');
    }
    
    // Verificar telefone
    if (!formData.phone || !formData.phone.trim()) {
        errors.push('Phone number is required');
    } else {
        const cleanPhone = formData.phone.replace(/\D/g, '');
        if (cleanPhone.length < 10) {
            errors.push('Phone number must have at least 10 digits');
        }
    }
    
    console.log('Validation result:', { valid: errors.length === 0, errors: errors });
    
    return {
        valid: errors.length === 0,
        errors: errors,
        formData: formData  // Retornar os dados coletados para usar no submit
    };
}
    }
    
    // Initialize forms when DOM is ready
    $(document).ready(function() {
        console.log('Initializing Olly Olly Forms...');
        
        // Initialize page forms (not in modal)
        $('.olly-olly-form-container:not(.modal-form)').each(function() {
            const $container = $(this);
            try {
                new OllyOllyForm($container, { isModal: false });
                console.log('Page form initialized');
            } catch (error) {
                console.error('Error initializing page form:', error);
            }
        });
        
        // Modal forms will be initialized by modal.js when loaded
    });
    
    // Make available globally for modal.js to use
    window.OllyOllyForm = OllyOllyForm;

    
})(jQuery);

   
