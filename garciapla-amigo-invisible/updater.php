<?php
/** GitHub update integration for this plugin only. */
if (!defined('ABSPATH')) exit;
const GARCIAPLA_AI_UPDATE_BASE = 'https://raw.githubusercontent.com/emulakas/garciapla-apps/main/';
const GARCIAPLA_AI_PLUGIN_FILE = 'garciapla-amigo-invisible/garciapla-amigo-invisible.php';

function garciapla_ai_update_manifest() {
    $cached = get_site_transient('garciapla_ai_update_manifest_v1');
    if (is_array($cached)) return $cached;
    $res = wp_safe_remote_get(GARCIAPLA_AI_UPDATE_BASE . 'updates/amigo-invisible.json', [
        'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 16384,
        'headers' => ['Accept' => 'application/json'],
    ]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return false;
    $m = json_decode(wp_remote_retrieve_body($res), true);
    if (!is_array($m) || !isset($m['version'], $m['sha256']) || !is_string($m['version']) || !is_string($m['sha256'])) return false;
    if (!preg_match('/\A[0-9]+\.[0-9]+\.[0-9]+\z/', $m['version']) || !preg_match('/\A[a-f0-9]{64}\z/', $m['sha256'])) return false;
    $m['package'] = GARCIAPLA_AI_UPDATE_BASE . 'releases/garciapla-amigo-invisible-' . $m['version'] . '.zip';
    set_site_transient('garciapla_ai_update_manifest_v1', $m, 5 * MINUTE_IN_SECONDS);
    return $m;
}

add_filter('update_plugins_github.com', static function ($update, $data, $file, $locales) {
    if ($file !== GARCIAPLA_AI_PLUGIN_FILE) return $update;
    $m = garciapla_ai_update_manifest();
    if (!$m || !version_compare($m['version'], $data['Version'], '>')) return false;
    return [
        'id' => $data['UpdateURI'], 'slug' => 'garciapla-amigo-invisible',
        'version' => $m['version'], 'url' => 'https://github.com/emulakas/garciapla-apps',
        'package' => $m['package'], 'requires_php' => '7.4',
    ];
}, 10, 4);

// Only download packages from the fixed repository path, and verify their integrity.
add_filter('upgrader_pre_download', static function ($reply, $package, $upgrader, $hook_extra) {
    if ($reply !== false || !is_string($package) || strpos($package, GARCIAPLA_AI_UPDATE_BASE . 'releases/garciapla-amigo-invisible-') !== 0) return $reply;
    $m = garciapla_ai_update_manifest();
    if (!$m || !hash_equals($m['package'], $package)) return new WP_Error('garciapla_ai_manifest', 'El paquete no coincide con la versión publicada.');
    $file = download_url($package, 60);
    if (is_wp_error($file)) return $file;
    if (!hash_equals($m['sha256'], (string) hash_file('sha256', $file))) {
        @unlink($file);
        return new WP_Error('garciapla_ai_checksum', 'La integridad de la actualización no es válida.');
    }
    return $file;
}, 10, 4);

// Automatic updates only for this plugin, respecting site-wide WP update restrictions.
add_filter('auto_update_plugin', static function ($enabled, $item) {
    if (!isset($item->plugin) || $item->plugin !== GARCIAPLA_AI_PLUGIN_FILE) return $enabled;
    if (defined('GARCIAPLA_AI_AUTO_UPDATE') && !GARCIAPLA_AI_AUTO_UPDATE) return false;
    return true;
}, 10, 2);
