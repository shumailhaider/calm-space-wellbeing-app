<?php
/**
 * Form helpers for showing validation errors accessibly (presentation tier).
 * The error text is linked to its input with aria-describedby, and the input
 * is marked aria-invalid, so screen readers announce the problem.
 */

declare(strict_types=1);

/** Attributes to add to an <input> that may have an error. */
function field_attrs(array $errors, string $name): string
{
    return isset($errors[$name])
        ? 'aria-invalid="true" aria-describedby="' . e($name) . '-error"'
        : '';
}

/** The error message under a field, or nothing. */
function field_error(array $errors, string $name): string
{
    return isset($errors[$name])
        ? '<p class="field-error" id="' . e($name) . '-error">' . e($errors[$name]) . '</p>'
        : '';
}
