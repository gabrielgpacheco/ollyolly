<?php
/**
 * Step 1 - Email Collection
 * Based on Figma Design
 * 
 * @package OllyOllyMultiStepForm
 */

$step_title = get_option('oomp_step1_title', 'Don\'t wait any longer!');
$step_subtitle = get_option('oomp_step1_subtitle', 'Fill out this form and we\'ll create the landscape of your dreams.');
$email_label = get_option('oomp_email_label', 'Email*');
$email_placeholder = get_option('oomp_email_placeholder', 'email@email.com');
$consent_text = get_option('oomp_consent_text', 'By entering your email information, you accept to receive emails from Wonder-land.');
$next_button_text = get_option('oomp_next_button_text', 'Next');
?>

<div class="form-step step-1 active" data-step="1">
    <!-- Step Title -->
    <div class="step-title-wrapper">
        <h2 class="step-title"><?php echo esc_html($step_title); ?></h2>
        <p class="step-subtitle"><?php echo esc_html($step_subtitle); ?></p>
    </div>

    <!-- Email Input -->
    <div class="form-group email-field-group">
        <label for="form-email" class="form-label">
            <?php echo esc_html($email_label); ?>
        </label>
        <input 
            type="email" 
            id="form-email" 
            name="email" 
            class="form-control email-input" 
            placeholder="<?php echo esc_attr($email_placeholder); ?>"
            required
            autocomplete="email"
            data-validation="email"
        >
        <div class="form-hint"></div>
    </div>

    <!-- Consent Text -->
    <div class="consent-text">
        <?php echo wp_kses_post($consent_text); ?>
    </div>

    <!-- Navigation Buttons -->
    <div class="form-actions step-1-actions">
        <button type="button" class="btn-next btn-step-1" data-next="2">
            <span class="btn-text"><?php echo esc_html($next_button_text); ?></span>
           <!--  <span class="btn-icon">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7.5 15L12.5 10L7.5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span> -->
        </button>
    </div>

    <!-- Progress Dots com linha horizontal -->
    <div class="progress-indicator step-1-progress">
        <div class="progress-line-container">
            <div class="progress-line"></div>
        </div>
        <div class="progress-dots">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="progress-dot <?php echo $i === 1 ? 'active' : ''; ?>" 
                     data-step="<?php echo $i; ?>"
                     title="<?php printf(esc_attr__('Step %d', 'olly-olly'), $i); ?>">
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>