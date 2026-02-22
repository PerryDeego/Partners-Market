<?php
// includes/helpers.php

/**
 * Escapes output for HTML.
 */
function html($string) {
    return htmlspecialchars($string);
}

/**
 * Redirects to a URL.
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Builds query string from array for GET parameters.
 */
function build_query($params) {
    return http_build_query($params);
}
?>