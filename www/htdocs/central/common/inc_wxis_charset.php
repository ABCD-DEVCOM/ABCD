<?php
/*
20261130 rogercgui Created: converts the values of a WXIS query from UTF-8 to ISO-8859-1
*/

if (!function_exists('abcd_wxis_query_to_ansi')) {
    /**
     * Converts the values of a WXIS query ("&base=x&Expresion=...") from UTF-8
     * to ISO-8859-1, for databases in ANSI (ISO-8859-1) shown in a UTF-8 page.
     *
     * The OPAC removes the accents of the searched terms, but other characters
     * (º, ª, °, ß...) were sent in UTF-8 and never matched the index of an ANSI
     * database. Both raw and percent-encoded (urlencode) values are converted.
     * Text that is not valid UTF-8 (already ISO-8859-1) is left as it is.
     */
    function abcd_wxis_query_to_ansi(string $query): string
    {
        $to_ansi = function (string $text): ?string {
            if ($text === '' || !preg_match('/[\x80-\xFF]/', $text) || !mb_check_encoding($text, 'UTF-8')) {
                return null;
            }
            return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
        };

        // Percent-encoded sequences (values passed through urlencode())
        $query = preg_replace_callback('/(?:%[0-9A-Fa-f]{2})+/', function ($m) use ($to_ansi) {
            $converted = $to_ansi(rawurldecode($m[0]));
            return ($converted === null) ? $m[0] : rawurlencode($converted);
        }, $query);

        // Raw characters
        $converted = $to_ansi($query);
        return ($converted === null) ? $query : $converted;
    }
}
