<?php
/**
 * Name: HookHelper.php
 * Author: Roger C. Guilherme
 * Created: 2026-12-29
 *
 * Description: Hooks for the plugins in the fields of the data entry form.
 *
 * dataentry_field_actions     HTML at the end of the actions cell (left of the title)
 *      function (string $html, string $tag, string $base): string
 *
 * dataentry_input_attributes  Extra attributes of each input, textarea and select
 *      function (array $attributes, string $tag, string $base, string $subfield): array
 *      $subfield is "" (whole field), the code of the subfield, or I1 / I2 (indicators, type IND).
 *      Used in the form and in the window that edits the subfields (campos.php).
 *      The inputs also receive data-abcd-tag and data-abcd-subfield.
 *
 * The event "abcd:fields-changed" is fired in the document when a row is added
 * and when the window of the subfields is drawn again.
 */
class HookHelper
{
    // Attributes that a plugin may set. The others belong to the form (name, id, value, events...)
    private const ALLOWED = '/^(?:(?:data|aria)-[a-z0-9_-]+|autocomplete|list|placeholder|spellcheck|inputmode)$/';

    private static $cache = [];

    public static function hasInputHook(): bool
    {
        return function_exists('abcd_run_hook') && !empty($GLOBALS['_ABCD_HOOKS']['dataentry_input_attributes']);
    }

    public static function fieldActions(string $tag, string $base): string
    {
        if (!function_exists('abcd_run_hook')) return "";
        return (string) abcd_run_hook('dataentry_field_actions', '', $tag, $base);
    }

    /**
     * Attributes of one input (name => value), or an empty array if no plugin wants this input.
     */
    public static function inputAttributes(string $tag, string $base, string $subfield): array
    {
        $key = $base . "|" . $tag . "|" . $subfield;
        if (isset(self::$cache[$key])) return self::$cache[$key];

        $result = [];
        if (self::hasInputHook()) {
            $attributes = abcd_run_hook('dataentry_input_attributes', [], $tag, $base, $subfield);
            if (is_array($attributes)) {
                foreach ($attributes as $name => $value) {
                    $name = strtolower((string) $name);
                    if (is_scalar($value) && preg_match(self::ALLOWED, $name)) $result[$name] = (string) $value;
                }
            }
            if ($result) {
                $result['data-abcd-tag'] = $tag;
                $result['data-abcd-subfield'] = $subfield;
            }
        }
        return self::$cache[$key] = $result;
    }

    /**
     * Adds the attributes to the inputs of one field, already drawn by its renderer.
     */
    public static function addAttributes(string $html, string $tag, string $base): string
    {
        $new = preg_replace_callback(
            '/<(?:input|textarea|select)(?=\s)(?=([^<>]*))/i',
            function (array $m) use ($tag, $base): string {
                $rest = $m[1];
                if (preg_match('/\stype\s*=\s*["\']?\s*hidden/i', $rest)) return $m[0];

                if (preg_match('/\sdata-subcode=\'([^\']*)\'/', $rest, $sub)) {
                    // Subfields inside the form (SUBFIELDS_INLINE)
                    $subfield = (strpos($rest, "data-is-ind=") !== false ? "I" : "") . $sub[1];
                } elseif (preg_match('/\sname\s*=\s*["\']?tag([A-Za-z0-9]+)(?:_\d+)?(?:_([^\s"\'\[]))?(?:\[\])?(?=["\'\s]|$)/', $rest, $name)) {
                    // tag90, tag90[], tag90_0 (repeatable) or tag90_0_a (table)
                    $tag = $name[1];
                    $subfield = $name[2] ?? "";
                } else {
                    return $m[0];
                }

                $attributes = "";
                foreach (self::inputAttributes($tag, $base, $subfield) as $attribute => $value) {
                    $attributes .= " " . $attribute . '="' . self::escape($value) . '"';
                }
                return $m[0] . $attributes;
            },
            $html
        );
        return $new ?? $html;
    }

    // Only ASCII characters are replaced: valid in ISO-8859-1 and in UTF-8 databases
    private static function escape(string $value): string
    {
        return str_replace(['&', '"', '<', '>'], ['&amp;', '&quot;', '&lt;', '&gt;'], $value);
    }
}
