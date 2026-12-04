<?php
/**
 * Plugin Name: García Pla – Amigo Invisible
 * Description: Sorteos privados, listas de deseos e invitaciones para grupos.
 * Version: 1.1.2
 * Update URI: https://github.com/emulakas/garciapla-apps/amigo-invisible
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/updater.php';
add_action('template_redirect', static function () {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $route = wp_parse_url(home_url('/amigo-invisible/'), PHP_URL_PATH);
    if (!is_string($path) || !is_string($route) || rtrim($path, '/') !== rtrim($route, '/')) return;
    if (substr($path, -1) !== '/') {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        wp_safe_redirect(home_url('/amigo-invisible/') . ($query !== '' ? '?' . $query : ''), 308);
        exit;
    }
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    status_header(200);
    nocache_headers();
    $_GET = wp_unslash($_GET);
    $_POST = wp_unslash($_POST);
    require __DIR__ . '/app.php';
    exit;
}, 0);
