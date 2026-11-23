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
