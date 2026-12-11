$(function () {
    const $form = $('#registrationForm');
    const $formSection = $('#formSection');
    const $resultSection = $('#resultSection');
    const $serverAlert = $('#serverAlert');
    const $serverAlertMessage = $('#serverAlertMessage');
    const $submitBtn = $('#submitBtn');

    // Prevent future dates for Date of Birth
    const todayIso = new Date().toISOString().split('T')[0];
    $('#dob').attr('max', todayIso);

    // Live character counter for Statement of Purpose
    $('#statement').on('input', function () {
        $('#charCount').text($(this).val().length);
    });

    // Live skill counter and visual pill highlight (fallback for browsers without :has)
    $('input[name="skills[]"]').on('change', function () {
        $(this).closest('.choice-pill').toggleClass('selected', this.checked);
        $('#skillCount').text($('input[name="skills[]"]:checked').length);
    });

    $('input[type="radio"]').on('change', function () {
        const groupName = $(this).attr('name');
        $(`input[name="${groupName}"]`).each(function () {
            $(this).closest('.choice-pill').toggleClass('selected', this.checked);
        });
    });

    function showFieldError($input, errorSelector, message) {
        if ($input && $input.length) {
            $input.addClass('input-error');
        }
        $(errorSelector).text(message).stop(true, true).fadeIn(150);
    }

    function clearAllErrors() {
        $form.find('.input-error').removeClass('input-error');
        $form.find('.error-msg').hide().text('');
        $serverAlert.hide();
    }

    function validateForm() {
        clearAllErrors();
        let isValid = true;
        let $firstInvalid = null;

        function fail($el, errId, msg) {
            isValid = false;
            showFieldError($el, errId, msg);
            if (!$firstInvalid && $el && $el.length) {
                $firstInvalid = $el;
            }
        }

        const fullName = $.trim($('#fullName').val());
        if (fullName.length < 2) {
            fail($('#fullName'), '#err-fullName', 'Please enter your full name (at least 2 characters).');
        }

        const email = $.trim($('#email').val());
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            fail($('#email'), '#err-email', 'Please enter a valid email address.');
        }

        const phoneRaw = $.trim($('#phone').val());
        const phoneDigits = phoneRaw.replace(/\D/g, '');
        if (phoneDigits.length < 10 || phoneDigits.length > 15) {
            fail($('#phone'), '#err-phone', 'Please enter a valid 10 to 15 digit phone number.');
        }

        const dob = $('#dob').val();
        if (!dob) {
            fail($('#dob'), '#err-dob', 'Please select your date of birth.');
        } else if (dob > todayIso) {
            fail($('#dob'), '#err-dob', 'Date of birth cannot be in the future.');
        }

        if (!$('input[name="gender"]:checked').length) {
            fail($('input[name="gender"]').first(), '#err-gender', 'Please select your gender.');
        }

        if (!$('#program').val()) {
            fail($('#program'), '#err-program', 'Please choose a program or course.');
        }

        if (!$('#qualification').val()) {
            fail($('#qualification'), '#err-qualification', 'Please select your highest qualification.');
        }

        if (!$.trim($('#score').val())) {
            fail($('#score'), '#err-score', 'Please enter your percentage or CGPA.');
        }

        if (!$('input[name="study_mode"]:checked').length) {
            fail($('input[name="study_mode"]').first(), '#err-studyMode', 'Please select a preferred study mode.');
        }

        if (!$.trim($('#city').val())) {
            fail($('#city'), '#err-city', 'Please enter your city.');
        }

        if (!$.trim($('#state').val())) {
            fail($('#state'), '#err-state', 'Please enter your state or province.');
        }

        if ($.trim($('#address').val()).length < 5) {
            fail($('#address'), '#err-address', 'Please enter your complete mailing address.');
        }

        if (!$('#declaration').is(':checked')) {
            fail($('#declaration'), '#err-declaration', 'You must accept the declaration before submitting.');
        }

        if (!isValid && $firstInvalid) {
            $('html, body').animate({
                scrollTop: Math.max(0, $firstInvalid.offset().top - 90)
            }, 300);
            $firstInvalid.trigger('focus');
        }

        return isValid;
    }

    // Clear individual error as the user edits a field
    $form.on('input change', 'input, select, textarea', function () {
        const $el = $(this);
        $el.removeClass('input-error');
        const id = $el.attr('id');
        if (id) {
            $(`#err-${id}`).fadeOut(120);
        }
        if ($el.attr('name') === 'gender') {
            $('#err-gender').fadeOut(120);
        } else if ($el.attr('name') === 'study_mode') {
            $('#err-studyMode').fadeOut(120);
        }
    });

    function setSubmitting(loading) {
        $submitBtn.prop('disabled', loading);
        $submitBtn.find('.btn-text').toggle(!loading);
        $submitBtn.find('.btn-spinner').toggle(loading);
    }

    function createSummaryItem(label, value, fullWidth) {
        const $item = $('<div>', { class: fullWidth ? 'summary-item full' : 'summary-item' });
        $item.append($('<span>', { class: 'summary-key', text: label }));
        $item.append($('<div>', { class: 'summary-val', text: value || 'Not provided' }));
        return $item;
    }

    function renderSubmittedData(data) {
        $('#out-appId').text(data.application_id);
        $('#out-submittedAt').text(data.submitted_at);

        const $grid = $('#summaryGrid').empty();
        $grid.append(createSummaryItem('Full Name', data.full_name, false));
        $grid.append(createSummaryItem('Email Address', data.email, false));
        $grid.append(createSummaryItem('Phone Number', data.phone, false));
        $grid.append(createSummaryItem('Date of Birth', data.dob, false));
        $grid.append(createSummaryItem('Gender', data.gender, false));
        $grid.append(createSummaryItem('Study Mode', data.study_mode, false));
        $grid.append(createSummaryItem('Program / Course', data.program, true));
        $grid.append(createSummaryItem('Highest Qualification', data.qualification, false));
        $grid.append(createSummaryItem('Percentage / CGPA', data.score, false));
        $grid.append(createSummaryItem('City & State', `${data.city}, ${data.state}`, false));
        $grid.append(createSummaryItem('Declaration', data.declaration, false));
        $grid.append(createSummaryItem('Mailing Address', data.address, true));

        // Render selected skills as styled tags
        const $skillsItem = $('<div>', { class: 'summary-item full' });
        $skillsItem.append($('<span>', { class: 'summary-key', text: 'Technical Skills / Interests' }));
        if (Array.isArray(data.skills) && data.skills.length > 0) {
            const $tags = $('<div>', { class: 'skill-tags' });
            data.skills.forEach(function (skill) {
                $tags.append($('<span>', { class: 'skill-tag', text: skill }));
            });
            $skillsItem.append($tags);
        } else {
            $skillsItem.append($('<div>', { class: 'summary-val', text: 'None selected' }));
        }
        $grid.append($skillsItem);

        if (data.statement) {
            $grid.append(createSummaryItem('Statement of Purpose', data.statement, true));
        }

        $formSection.fadeOut(200, function () {
            $resultSection.fadeIn(250);
            $('html, body').animate({ scrollTop: 0 }, 250);
        });
    }

    // Handle form submission via jQuery AJAX to PHP
    $form.on('submit', function (e) {
        e.preventDefault();
        if (!validateForm()) {
            return;
        }

        setSubmitting(true);

        $.ajax({
            url: $form.attr('action') || 'submit.php',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .done(function (response) {
                if (response && response.success && response.data) {
                    renderSubmittedData(response.data);
                } else {
                    const msg = (response && response.message)
                        ? response.message
                        : 'Validation failed on the server. Please review your entries.';
                    $serverAlertMessage.text(msg);
                    $serverAlert.fadeIn(180);
                }
            })
            .fail(function (xhr, textStatus) {
                let msg = 'Unable to reach submit.php. Make sure the app is running on a PHP-enabled server.';
                if (window.location.protocol === 'file:') {
                    msg = 'You opened index.html directly from your computer (file://). Browsers cannot run PHP files locally—open your live InfinityFree URL or run it through XAMPP (http://localhost/...).';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.status === 405) {
                    msg = 'This local preview server (such as VS Code Live Server) cannot run PHP. Open your hosted InfinityFree URL or use XAMPP/PHP.';
                } else if (xhr.status === 404) {
                    msg = 'submit.php was not found (404). Make sure submit.php is uploaded in the exact same htdocs/ folder as index.html.';
                } else if (textStatus === 'parsererror') {
                    msg = 'submit.php did not return valid JSON (HTTP ' + xhr.status + '). Verify PHP is enabled and submit.php is uploaded cleanly.';
                }
                $serverAlertMessage.text(msg);
                $serverAlert.fadeIn(180);
            })
            .always(function () {
                setSubmitting(false);
            });
    });

    // Reset button cleanup
    $('#resetBtn').on('click', function () {
        setTimeout(function () {
            clearAllErrors();
            $('.choice-pill').removeClass('selected');
            $('#charCount').text('0');
            $('#skillCount').text('0');
        }, 0);
    });

    // Print formatted application
    $('#printBtn').on('click', function () {
        window.print();
    });

    // Return to form for a new application
    $('#newApplicationBtn').on('click', function () {
        $form[0].reset();
        clearAllErrors();
        $('.choice-pill').removeClass('selected');
        $('#charCount').text('0');
        $('#skillCount').text('0');
        $resultSection.fadeOut(200, function () {
            $formSection.fadeIn(250);
            $('html, body').animate({ scrollTop: 0 }, 250);
        });
    });
});
