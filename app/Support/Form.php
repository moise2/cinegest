<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Générateur de champs de formulaire (valeur ancienne + message d'erreur automatiques).
 */
final class Form
{
    private static function attrs(array $attrs): string
    {
        $html = '';
        foreach ($attrs as $key => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $html .= $value === true ? ' ' . e($key) : ' ' . e($key) . '="' . e($value) . '"';
        }
        return $html;
    }

    private static function wrap(string $name, string $label, string $control, array $opts): string
    {
        $error = error($name);
        $required = !empty($opts['required']) ? ' <span class="req">*</span>' : '';
        $help = isset($opts['help']) ? '<div class="form-help">' . e($opts['help']) . '</div>' : '';
        $col = isset($opts['col']) ? ' ' . e($opts['col']) : '';
        return '<div class="form-group' . $col . '">'
            . ($label !== '' ? '<label class="form-label" for="f-' . e($name) . '">' . e($label) . $required . '</label>' : '')
            . $control
            . ($error ? '<div class="invalid-feedback">' . e($error) . '</div>' : $help)
            . '</div>';
    }

    public static function input(string $name, string $label, mixed $value = null, string $type = 'text', array $opts = []): string
    {
        $attrs = [
            'type'        => $type,
            'name'        => $name,
            'id'          => 'f-' . $name,
            'class'       => 'form-control' . (error($name) ? ' is-invalid' : ''),
            'value'       => $type === 'password' ? null : (string) old($name, $value ?? ''),
            'placeholder' => $opts['placeholder'] ?? null,
            'required'    => !empty($opts['required']),
        ] + ($opts['attrs'] ?? []);
        return self::wrap($name, $label, '<input' . self::attrs($attrs) . '>', $opts);
    }

    public static function textarea(string $name, string $label, mixed $value = null, array $opts = []): string
    {
        $attrs = [
            'name'        => $name,
            'id'          => 'f-' . $name,
            'rows'        => $opts['rows'] ?? 4,
            'class'       => 'form-control' . (error($name) ? ' is-invalid' : ''),
            'placeholder' => $opts['placeholder'] ?? null,
            'required'    => !empty($opts['required']),
        ];
        return self::wrap($name, $label, '<textarea' . self::attrs($attrs) . '>' . e(old($name, $value ?? '')) . '</textarea>', $opts);
    }

    public static function select(string $name, string $label, array $options, mixed $selected = null, array $opts = []): string
    {
        $current = (string) old($name, $selected ?? '');
        $html = '';
        if (array_key_exists('placeholder', $opts)) {
            $html .= '<option value="">' . e($opts['placeholder']) . '</option>';
        }
        foreach ($options as $value => $text) {
            $sel = (string) $value === $current ? ' selected' : '';
            $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($text) . '</option>';
        }
        $attrs = [
            'name'     => $name,
            'id'       => 'f-' . $name,
            'class'    => 'form-select' . (error($name) ? ' is-invalid' : ''),
            'required' => !empty($opts['required']),
        ] + ($opts['attrs'] ?? []);
        return self::wrap($name, $label, '<select' . self::attrs($attrs) . '>' . $html . '</select>', $opts);
    }

    public static function toggle(string $name, string $label, bool $checked = false, ?string $help = null): string
    {
        $old = old($name, null);
        $isChecked = $old !== null ? (bool) $old : $checked;
        return '<label class="switch"><input type="hidden" name="' . e($name) . '" value="0">'
            . '<input type="checkbox" name="' . e($name) . '" value="1"' . ($isChecked ? ' checked' : '') . '>'
            . '<span class="switch-track"></span><span class="switch-label">' . e($label)
            . ($help ? '<small>' . e($help) . '</small>' : '') . '</span></label>';
    }

    public static function file(string $name, string $label, ?string $current = null, array $opts = []): string
    {
        // Zone de dépôt : glisser-déposer ou clic, aperçu immédiat et nom du fichier choisi
        $id = 'f-' . $name;
        $preview = $current
            ? '<img src="' . e(url($current)) . '" alt="" class="file-preview">'
            : '<span class="file-preview placeholder">' . icon('image') . '</span>';
        $control = '<label class="dropzone' . (error($name) ? ' is-invalid' : '') . '" for="' . e($id) . '" data-file-input>'
            . $preview
            . '<span class="dropzone-text">'
            . '<strong data-file-name>' . ($current ? 'Remplacer l\'image' : 'Glissez une image ici') . '</strong>'
            . '<small>ou <u>parcourez vos fichiers</u> · JPG, PNG, WEBP – 4 Mo max.</small>'
            . '</span>'
            . '<span class="dropzone-btn">' . icon('upload') . ' Choisir</span>'
            . '<input type="file" name="' . e($name) . '" id="' . e($id) . '" accept="image/jpeg,image/png,image/webp,image/gif" class="dropzone-input">'
            . '</label>';
        return self::wrap($name, $label, $control, $opts);
    }
}
