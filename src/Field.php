<?php
declare(strict_types=1);

namespace Zi;

/** Native controls with associated labels, help and server-side validation messages. */
final class Field
{
    public static function render(string $type, string $name, string $label, array $options = []): string
    {
        $id = $options['id'] ?? $name;
        if (!is_string($id) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/D', $id)) {
            throw new \InvalidArgumentException('Supply a unique HTML id for this field');
        }
        $e = static fn($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $help = $options['help'] ?? '';
        $error = $options['error'] ?? '';
        $value = (string) ($options['value'] ?? '');
        $described = implode(' ', array_filter([$help !== '' ? "$id-help" : '', $error !== '' ? "$id-error" : '']));
        $attrs = ' id="' . $id . '" name="' . $e($name) . '"';
        if ($described !== '') {
            $attrs .= ' aria-describedby="' . $described . '"';
        }
        if ($error !== '') {
            $attrs .= ' aria-invalid="true"';
        }
        foreach (['required', 'disabled'] as $key) {
            if ($options[$key] ?? false) {
                $attrs .= ' ' . $key;
            }
        }
        switch ($type) {
            case 'select':
                $control = '<select' . $attrs . '>';
                foreach ($options['choices'] ?? [] as $key => $text) {
                    $control .= '<option value="' . $e($key) . '"' . ((string) $key === $value ? ' selected' : '')
                        . '>' . $e($text) . '</option>';
                }
                $control .= '</select>';
                break;
            case 'textarea':
                $control = '<textarea rows="3"' . $attrs . '>' . $e($value) . '</textarea>';
                break;
            case 'checkbox':
                $control = '<input type="checkbox" value="1"' . $attrs . (($options['checked'] ?? false) ? ' checked' : '') . '>';
                break;
            case 'file':
                $accept = isset($options['accept']) ? ' accept="' . $e($options['accept']) . '"' : '';
                $control = '<input type="file"' . $attrs . $accept . '>';
                break;
            case 'tel':
            case 'text':
            case 'email':
            case 'date':
            case 'number':
            case 'url':
            case 'search':
            case 'time':
                $extra = $type === 'tel' ? ' dir="ltr" autocomplete="tel" inputmode="tel"' : '';
                $control = '<input type="' . $type . '"' . $attrs . $extra . ' value="' . $e($value) . '">';
                break;
            default:
                throw new \InvalidArgumentException("Unknown field type $type");
        }
        $caption = '<label for="' . $id . '">' . $e($label) . '</label>';
        return '<div class="field field-' . $type . '">' . ($type === 'checkbox' ? $control . $caption : $caption . $control)
            . ($help !== '' ? '<small id="' . $id . '-help">' . $e($help) . '</small>' : '')
            . ($error !== '' ? '<small class="field-error" id="' . $id . '-error">' . $e($error) . '</small>' : '') . '</div>';
    }
}
