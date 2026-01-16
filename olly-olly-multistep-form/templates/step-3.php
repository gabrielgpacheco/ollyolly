<?php
/**
 * Step 3 - Phone Number Collection
 * 
 * @package OllyOllyMultiStepForm
 */

// Get step 3 settings
$step_title = get_option('oomp_step3_title', 'How can we reach you?');
$step_subtitle = get_option('oomp_step3_subtitle', 'We need your phone number to contact you.');
$phone_label = get_option('oomp_phone_label', 'Phone number*');
$phone_placeholder = get_option('oomp_phone_placeholder', '(000) 000 - 0000');
$next_button_text = get_option('oomp_next_button_text_step3', 'Next');
$back_button_text = get_option('oomp_back_button_text', 'Go back');

// Recuperar dados da sessão se existirem
$phone_value = '';
if (isset($_SESSION['ollyolly_form_data']['phone'])) {
    $phone_value = esc_attr($_SESSION['ollyolly_form_data']['phone']);
}
?>

<div class="form-step step-3" data-step="3">
    <!-- Step Title -->
    <div class="step-title-wrapper">
        <h2 class="step-title"><?php echo esc_html($step_title); ?></h2>
        <p class="step-subtitle"><?php echo esc_html($step_subtitle); ?></p>
    </div>

    <!-- Phone Input -->
    <div class="form-group phone-field-group">
        <label for="form-phone" class="form-label">
            <?php echo esc_html($phone_label); ?>
        </label>
        <input 
            type="tel" 
            id="form-phone" 
            name="phone" 
            class="form-control phone-input" 
            placeholder="<?php echo esc_attr($phone_placeholder); ?>"
            value="<?php echo $phone_value; ?>"
            required
            autocomplete="tel"
            data-validation="phone"
            data-mask="(000) 000 - 0000"
        >
        <div class="form-hint">Enter your phone number with area code</div>
    </div>

    <!-- Navigation Buttons -->
    <div class="form-actions step-3-actions">
        <button type="button" class="btn-back btn-step-3-back">
            <span class="btn-text"><?php echo esc_html($back_button_text); ?></span>
        </button>
        
        <button type="button" class="btn-next btn-step-3" data-next="4">
            <span class="btn-text"><?php echo esc_html($next_button_text); ?></span>
        </button>
    </div>

    <!-- Progress Dots com linha horizontal -->
    <div class="progress-indicator step-3-progress">
        <div class="progress-line-container">
            <div class="progress-line">
                <div class="progress-line-fill"></div>
            </div>
        </div>
        <div class="progress-dots">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="progress-dot <?php echo $i === 3 ? 'active' : ''; ?>" 
                     data-step="<?php echo $i; ?>"
                     title="<?php printf(esc_attr__('Step %d', 'olly-olly'), $i); ?>">
                   
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>