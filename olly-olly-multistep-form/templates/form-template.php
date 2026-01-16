<div class="olly-olly-form-container" id="ollyOllyForm">
    
    <!-- Progress Indicator (Dots) -->
    <div class="progress-indicator">
        <div class="progress-dots">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="progress-dot <?php echo $i === 1 ? 'active' : ''; ?>" 
                     data-step="<?php echo $i; ?>"
                     title="<?php printf(__('Step %d', 'olly-olly'), $i); ?>">
                </div>
            <?php endfor; ?>
        </div>
    </div>
    
    <!-- Form Steps -->
    <form id="ollyOllyMultiStepForm" method="post" novalidate>
        <?php wp_nonce_field('olly_olly_form_nonce', 'form_nonce'); ?>
        
        <!-- Step 1: Email -->
        <?php include OOMP_PLUGIN_DIR . 'templates/step-1.php'; ?>
        
        <!-- Step 2: Will be loaded dynamically -->
        <div class="form-step step-2" style="display: none;"></div>
        
        <!-- Step 3: Will be loaded dynamically -->
        <div class="form-step step-3" style="display: none;"></div>
        
        <!-- Step 4: Will be loaded dynamically -->
        <div class="form-step step-4" style="display: none;"></div>
        
        <!-- Success Message -->
        <div class="form-step thank-you-message" style="display: none;">
            <?php include OOMP_PLUGIN_DIR . 'templates/thank-you.php'; ?>
        </div>
        
        <input type="hidden" name="action" value="olly_olly_form_submit">
    </form>
</div>