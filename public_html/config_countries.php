<?php
// ============================================================
// Centralized ASKVISA Country Configuration Helper
// ============================================================

define('AUTOMATED_COUNTRIES', ['Thailand', 'Malaysia', 'Hong Kong']);
define('MANUAL_COUNTRIES', ['Singapore', 'Dubai', 'Vietnam', 'Dubai (UAE)']);

/**
 * Checks if a country supports automated chatbot processing.
 *
 * @param string $countryName
 * @return bool
 */
function isAutomatedCountry($countryName) {
    if (empty($countryName)) return false;
    foreach (AUTOMATED_COUNTRIES as $c) {
        if (stripos($countryName, $c) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Checks if a country requires manual agent processing.
 *
 * @param string $countryName
 * @return bool
 */
function isManualCountry($countryName) {
    if (empty($countryName)) return false;
    foreach (MANUAL_COUNTRIES as $c) {
        if (stripos($countryName, $c) !== false) {
            return true;
        }
    }
    return false;
}
?>
