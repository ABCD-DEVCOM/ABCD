<?php
/**
 * -------------------------------------------------------------------------
 *  opac/functions/restriction_precheck.php
 *  Restriction of one record (relevance.def [restriction]) read with a
 *  short WXIS call.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-17 rogercgui Value of the restriction field and "public" check split
 *                       from opac_precheck_record(), so that get_record_details.php
 *                       only caches records anyone can see.
 * -------------------------------------------------------------------------
 */

/**
 * Value of the restriction field of a record, or '' when the database has no
 * restriction configured. Needs opac_load_restriction_settings() first.
 */
function opac_record_restriction_value($base, $mfn): string
{
    global $lang, $xWxis, $OPAC_RESTRICTION;

    if (empty($OPAC_RESTRICTION) || empty($OPAC_RESTRICTION['restriction_field'])) {
        return '';
    }
    $restriction_field_tag = "v" . ltrim(trim((string) $OPAC_RESTRICTION['restriction_field']), 'vV');
    $query = "&base=$base&cipar=" . abcd_par_path($base) . "&Mfn=$mfn&Formato=" . urlencode($restriction_field_tag) . "&lang=" . $lang;
    $result_check = wxisLlamar($base, $query, $xWxis . "opac/unique.xis");
    if (is_array($result_check)) {
        foreach ($result_check as $line) {
            if (substr(trim($line), 0, 8) != '[TOTAL:]') {
                return trim($line);
            }
        }
    }
    return '';
}

/**
 * true when the value of the restriction field marks the record as restricted,
 * whoever is looking at it (hidden or only for some users).
 */
function opac_record_is_restricted(string $record_restriction_value): bool
{
    global $OPAC_RESTRICTION;
    if (empty($OPAC_RESTRICTION['restriction_field']) || empty($OPAC_RESTRICTION['restriction_value'])) {
        return false;
    }
    return trim($record_restriction_value) === $OPAC_RESTRICTION['restriction_value'];
}

/**
 * Permission of the current visitor on a record.
 * @return string ('show', 'hidden', 'auth_message')
 */
function opac_precheck_record($base, $mfn)
{
    global $OPAC_RESTRICTION;

    if (empty($OPAC_RESTRICTION) || empty($OPAC_RESTRICTION['restriction_field'])) {
        return 'show';
    }
    return opac_check_restriction(opac_record_restriction_value($base, $mfn));
}
