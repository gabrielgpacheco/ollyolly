<?php
/**
 * Step 2 - Name Collection
 * 
 * @package OllyOllyMultiStepForm
 */

// Get step 2 settings
$step_title = get_option('oomp_step2_title', 'Tell us about yourself');
$step_subtitle = get_option('oomp_step2_subtitle', 'We need your name to personalize your experience.');
$name_label = get_option('oomp_name_label', 'First and last name*');
$name_placeholder = get_option('oomp_name_placeholder', 'Enter your full name');
$next_button_text = get_option('oomp_next_button_text_step2', 'Next');
$back_button_text = get_option('oomp_back_button_text', 'Go back');
?>

<div class="form-step step-2" data-step="2">
    <!-- Step Title -->
    <div class="step-title-wrapper">
        <h2 class="step-title"><?php echo esc_html($step_title); ?></h2>
        <p class="step-subtitle"><?php echo esc_html($step_subtitle); ?></p>
    </div>

    <!-- Name Input -->
    <div class="form-group name-field-group">
        <label for="form-name" class="form-label">
            <?php echo esc_html($name_label); ?>
        </label>
        <input 
            type="text" 
            id="form-name" 
            name="full_name" 
            class="form-control name-input" 
            placeholder="<?php echo esc_attr($name_placeholder); ?>"
            required
            autocomplete="name"
            data-validation="text"
        >
        <div class="form-hint"></div>
    </div>

    <!-- Navigation Buttons -->
    <div class="form-actions step-2-actions">
        <button type="button" class="btn-back btn-step-2-back">
            <span class="btn-text"><?php echo esc_html($back_button_text); ?></span>
        </button>
        
        <button type="button" class="btn-next btn-step-2" data-next="3">
            <span class="btn-text"><?php echo esc_html($next_button_text); ?></span>
        </button>
    </div>

    <!-- Progress Dots com linha horizontal -->
    <div class="progress-indicator step-2-progress">
        <div class="progress-line-container">
            <div class="progress-line">
                <div class="progress-line-fill"></div>
            </div>
        </div>
        <div class="progress-dots">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="progress-dot <?php echo $i === 2 ? 'active' : ''; ?>" 
                     data-step="<?php echo $i; ?>"
                     title="<?php printf(esc_attr__('Step %d', 'olly-olly'), $i); ?>">
                   
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>