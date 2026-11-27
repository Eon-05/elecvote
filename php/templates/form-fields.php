<?php
// helpers that print a form field with its label, hint and error line
// every field has <p id="error-NAME">, which the server and js/validation.js both fill in
// options: type, optional, no_marker, hint, before, after (trusted html), maxlength, autocomplete,
// inputmode, placeholder, max, min, readonly, placeholder (select)

function field_label(string $name, string $label, array $opts): void
{
    echo '<label for="' . e($name) . '">' . e($label);
    if (!empty($opts['no_marker'])) {
        // calculated fields have no marker
    } elseif (!empty($opts['optional'])) {
        echo ' <span class="optional">optional</span>';
    } else {
        echo ' <span class="required" aria-hidden="true">*</span>';
    }
    echo '</label>';
}

function field_footer(string $name, array $errors, array $opts): void
{
    if (!empty($opts['hint'])) {
        echo '<p class="field-hint">' . e($opts['hint']) . '</p>';
    }
    echo '<p class="field-error" id="error-' . e($name) . '">' . e($errors[$name] ?? '') . '</p>';
}

function render_input(string $name, string $label, array $values, array $errors, array $opts = []): void
{
    $type = $opts['type'] ?? 'text';
    $has_error = !empty($errors[$name]);

    echo '<div class="field">';
    field_label($name, $label, $opts);
    echo $opts['before'] ?? '';

    echo '<input class="input' . ($has_error ? ' is-invalid' : '') . '"';
    echo ' type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '"';
    // passwords are never printed back
    if ($type !== 'password') {
        echo ' value="' . e($values[$name] ?? '') . '"';
    }
    foreach (['maxlength', 'autocomplete', 'inputmode', 'placeholder', 'max', 'min'] as $attribute) {
        if (isset($opts[$attribute])) {
            echo ' ' . $attribute . '="' . e($opts[$attribute]) . '"';
        }
    }
    if (!empty($opts['readonly'])) {
        echo ' readonly tabindex="-1"';
    }
    echo ' aria-describedby="error-' . e($name) . '"' . ($has_error ? ' aria-invalid="true"' : '') . '>';

    echo $opts['after'] ?? '';
    field_footer($name, $errors, $opts);
    echo '</div>';
}

function render_select(string $name, string $label, array $options, array $values, array $errors, array $opts = []): void
{
    $current = (string) ($values[$name] ?? '');
    $has_error = !empty($errors[$name]);

    echo '<div class="field">';
    field_label($name, $label, $opts);
    echo '<select class="input' . ($has_error ? ' is-invalid' : '') . '" id="' . e($name) . '" name="' . e($name) . '"';
    echo ' aria-describedby="error-' . e($name) . '"' . ($has_error ? ' aria-invalid="true"' : '') . '>';
    // the placeholder shows in the box, but it is not in the list and cannot be chosen
    echo '<option value=""' . ($current === '' ? ' selected' : '') . ' disabled hidden>' . e($opts['placeholder'] ?? 'Select an option') . '</option>';
    foreach ($options as $value => $text) {
        $selected = ((string) $value === $current) ? ' selected' : '';
        echo '<option value="' . e($value) . '"' . $selected . '>' . e($text) . '</option>';
    }
    echo '</select>';
    field_footer($name, $errors, $opts);
    echo '</div>';
}

function render_textarea(string $name, string $label, array $values, array $errors, array $opts = []): void
{
    $has_error = !empty($errors[$name]);

    echo '<div class="field">';
    field_label($name, $label, $opts);
    echo '<textarea class="input' . ($has_error ? ' is-invalid' : '') . '" id="' . e($name) . '" name="' . e($name) . '"';
    echo ' rows="' . e($opts['rows'] ?? 4) . '"';
    foreach (['maxlength', 'placeholder'] as $attribute) {
        if (isset($opts[$attribute])) {
            echo ' ' . $attribute . '="' . e($opts[$attribute]) . '"';
        }
    }
    echo ' aria-describedby="error-' . e($name) . '"' . ($has_error ? ' aria-invalid="true"' : '') . '>';
    echo e($values[$name] ?? '') . '</textarea>';
    field_footer($name, $errors, $opts);
    echo '</div>';
}

// file field with a dashed box. The form needs enctype="multipart/form-data"
// opts: kind ('image' or 'image_or_pdf'), label_text (label of the error message), title, hint, optional
// js/ui.js checks the type and size in the browser. The server checks again in php/core/upload.php
function render_upload(string $name, string $label, array $errors, array $opts = []): void
{
    require_once ROOT_PATH . '/php/core/upload.php';

    $kind      = $opts['kind'] ?? 'image';
    $has_error = !empty($errors[$name]);
    $title     = $opts['title'] ?? ($kind === 'image' ? 'Choose an image' : 'Choose a file');
    $hint      = $opts['hint'] ?? ($kind === 'image' ? 'PNG, JPG or WebP. Up to 2 MB.' : 'Images or PDF. Up to 2 MB.');
    $accept    = implode(',', array_keys(UPLOAD_KINDS[$kind]));
    $message   = upload_error_text($kind, $opts['label_text'] ?? 'File');

    echo '<div class="field upload-field" data-upload data-types="' . e($accept) . '" data-max="' . UPLOAD_MAX_BYTES . '" data-message="' . e($message) . '">';
    field_label($name, $label, $opts);
    echo '<input class="upload-input" type="file" id="' . e($name) . '" name="' . e($name) . '" accept="' . e($accept) . '"';
    echo ' aria-describedby="error-' . e($name) . '"' . ($has_error ? ' aria-invalid="true"' : '') . '>';
    echo '<label class="upload-drop" for="' . e($name) . '"><span class="upload-title">' . e($title) . '</span><span class="upload-hint">' . e($hint) . '</span></label>';
    echo '<div class="upload-file" hidden><span class="upload-badge"></span><span class="upload-meta"><strong class="upload-name"></strong><small class="upload-size"></small></span>';
    echo '<button class="btn btn-outline btn-sm upload-remove" type="button">Remove</button></div>';
    echo '<p class="field-error" id="error-' . e($name) . '">' . e($errors[$name] ?? '') . '</p>';
    echo '</div>';
}
