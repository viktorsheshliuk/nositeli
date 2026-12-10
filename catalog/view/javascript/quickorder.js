$(document).ready(function () {
    var $modal = $('#quickorder-modal');

    if (!$modal.length) {
        return;
    }

    var $form = $('#quickorder-form');
    var $name = $('#quickorder-input-name');
    var $phone = $('#quickorder-input-phone');
    var $alert = $('#quickorder-alert');
    var $submit = $('#quickorder-submit');
    var $success = $('#quickorder-success');

    var $nameGroup = $('#quickorder-name-group');
    var $phoneGroup = $('#quickorder-phone-group');
    var $nameError = $('#quickorder-name-error');
    var $phoneError = $('#quickorder-phone-error');

    var warning = $form.data('error-warning') || '';

    // Маска телефона
    var phoneMask = null;

    if (typeof IMask !== 'undefined') {
        phoneMask = IMask($phone[0], {
            mask: '+{38} (000) 000-00-00',
            lazy: false,
            placeholderChar: '_'
        });
    }

    // Сброс формы при закрытии окна
    $modal.on('hidden.bs.modal', function () {
        $form.show();
        $success.hide().text('');
        $alert.hide().text('');
        clearFieldError($nameGroup, $nameError);
        clearFieldError($phoneGroup, $phoneError);
        $name.val('');

        if (phoneMask) {
            phoneMask.value = '';
        } else {
            $phone.val('');
        }
        $submit.prop('disabled', false).find('i').removeClass('fa-spinner fa-pulse').addClass('fa-paper-plane');
    });

    function showError(message) {
        if (!message) {
            $alert.hide().text('');

            return;
        }

        $alert.text(message).show();
    }

    function setFieldError($group, $error, message) {
        $group.removeClass('has-success').addClass('has-error');
        $error.text(message || $error.data('error') || '').show();
    }

    function clearFieldError($group, $error) {
        $group.removeClass('has-error has-success');
        $error.text('').hide();
    }

    function validateName(value) {
        value = $.trim(value);

        return value.length >= 2 && value.length <= 32 && !/[0-9]/.test(value);
    }

    function getPhoneDigits() {
        if (phoneMask) {
            return (phoneMask.unmaskedValue || '').replace(/\D/g, '');
        }

        return ($phone.val() || '').replace(/\D/g, '');
    }

    function validatePhone() {
        var digits = getPhoneDigits();

        // Полный номер с кодом страны: 380XXXXXXXXX
        if (digits.length === 12 && digits.indexOf('38') === 0) {
            digits = digits.substring(2);
        }

        // Номер без кода страны: 0XXXXXXXXX
        return digits.length === 10 && digits.charAt(0) === '0';
    }

    // Ошибка поля исчезает, как только пользователь начал его исправлять
    $name.on('input change', function () {
        if ($nameGroup.hasClass('has-error')) {
            clearFieldError($nameGroup, $nameError);
        }
    });

    $phone.on('input change', function () {
        if ($phoneGroup.hasClass('has-error')) {
            clearFieldError($phoneGroup, $phoneError);
        }
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        var errors = false;

        showError('');

        if (validateName($name.val())) {
            $nameGroup.removeClass('has-error');//.addClass('has-success');
            $nameError.text('').hide();
        } else {
            setFieldError($nameGroup, $nameError);
            errors = true;
        }

        if (validatePhone()) {
            $phoneGroup.removeClass('has-error');//.addClass('has-success');
            $phoneError.text('').hide();
        } else {
            setFieldError($phoneGroup, $phoneError);
            errors = true;
        }

        if (errors) {
            showError(warning);

            return;
        }

        var $icon = $submit.find('i');

        $submit.prop('disabled', true);
        $icon.removeClass('fa-paper-plane').addClass('fa-spinner fa-pulse');

        $.ajax({
            type: 'post',
            url: $form.attr('action'),
            data: $form.serialize(),
            dataType: 'json',
            success: function (json) {
                if (json['success']) {
                    $form.hide();
                    showError('');
                    $success.text(json['success']).show();
                    return;
                }

                if (json['error']) {
                    if (json['error']['name']) {
                        setFieldError($nameGroup, $nameError, json['error']['name']);
                    }

                    if (json['error']['phone']) {
                        setFieldError($phoneGroup, $phoneError, json['error']['phone']);
                    }

                    showError(json['error']['warning'] || json['error']['name'] || json['error']['phone'] || warning);
                }
            },
            error: function (xhr, ajaxOptions, thrownError) {
                showError(thrownError + "\r\n" + xhr.statusText + "\r\n" + xhr.responseText);
            },
            complete: function () {
                $submit.prop('disabled', false);
                $icon.removeClass('fa-spinner fa-pulse').addClass('fa-paper-plane');
            }
        });
    });
});

