jQuery(document).ready(function($) {
    var currentStep = 1;
    var totalSteps = $('.oomp-step').length;

    function showStep(step) {
        $('.oomp-step').removeClass('active');
        $('.step-' + step).addClass('active');
        currentStep = step;
    }

    // Next button
    $('.oomp-next-btn').on('click', function() {
        var nextStep = $(this).data('next');
        if (nextStep <= totalSteps) {
            showStep(nextStep);
        }
    });

    // Previous button
    $('.oomp-prev-btn').on('click', function() {
        var prevStep = $(this).data('prev');
        if (prevStep >= 1) {
            showStep(prevStep);
        }
    });

    // Form submission
    $('#oomp-multistep-form').on('submit', function(e) {
        e.preventDefault();

        var formData = $(this).serialize();

        $.ajax({
            url: oomp_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Hide form and show success message
                    $('.oomp-step').hide();
                    $('.oomp-success-message').show();
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });

    // Schedule a visit button (in success message)
    $('.oomp-schedule-btn').on('click', function() {
        // You can redirect to a scheduling page or open a modal, etc.
        alert('Schedule a visit functionality would go here.');
    });
});