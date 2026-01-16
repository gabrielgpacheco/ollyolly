<?php
/**
 * Thank You Step
 * 
 * @package OllyOllyMultiStepForm
 */

// Get thank you settings
$thank_you_title = get_option('oomp_thank_you_title', 'Thank you!');
$thank_you_text = get_option('oomp_thank_you_text', 'We\'ve received your information and we\'ll get back to you soon.');
$restart_button_text = get_option('oomp_restart_button_text', 'Submit Another Response');

// Recuperar dados da sessão para exibir resumo se necessário
$session_data = [];
if (session_id()) {
    $session_data = isset($_SESSION['ollyolly_form_data']) ? $_SESSION['ollyolly_form_data'] : [];
}
?>

<div class="form-step step-4 thank-you-step" data-step="4">
    <div class="thank-you-content">
        <!-- Success Icon -->
        <div class="thank-you-icon">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M32 58.6666C46.7276 58.6666 58.6667 46.7275 58.6667 31.9999C58.6667 17.2723 46.7276 5.33325 32 5.33325C17.2724 5.33325 5.33337 17.2723 5.33337 31.9999C5.33337 46.7275 17.2724 58.6666 32 58.6666Z" fill="#22B712" fill-opacity="0.1"/>
                <path d="M26.6666 32L31.9999 37.3333L45.3333 24" stroke="#22B712" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <!-- Title -->
        <h2 class="thank-you-title"><?php echo esc_html($thank_you_title); ?></h2>
        
        <!-- Message -->
        <p class="thank-you-text"><?php echo esc_html($thank_you_text); ?></p>
        
        <!-- Optional: Show submitted data -->
        <?php if (!empty($session_data) && get_option('oomp_show_summary', false)): ?>
        <div class="submission-summary">
            <h3>Your Information:</h3>
            <ul>
                <?php if (!empty($session_data['email'])): ?>
                <li><strong>Email:</strong> <?php echo esc_html($session_data['email']); ?></li>
                <?php endif; ?>
                <?php if (!empty($session_data['full_name'])): ?>
                <li><strong>Name:</strong> <?php echo esc_html($session_data['full_name']); ?></li>
                <?php endif; ?>
                <?php if (!empty($session_data['phone'])): ?>
                <li><strong>Phone:</strong> <?php echo esc_html($session_data['phone']); ?></li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <!-- Restart Button -->
        <button type="button" class="restart-form btn">
            <span class="btn-text"><?php echo esc_html($restart_button_text); ?></span>
        </button>
        
    </div>
</div>