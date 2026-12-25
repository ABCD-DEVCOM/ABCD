<?php
/**
 * Name: hooks.php
 * Author: Roger C. Guilherme
 * Created: 2026-07-01
 * Description: Hook system for the ABCD application.
 * This file handles the registration and execution of hooks, allowing plugins to modify core behavior without changing core files.
 * changelog:
 * 20260701 rogercgui Initial creation of LanguageManager class.
 * 20261128 rogercgui Extra context arguments for abcd_run_hook(); new abcd_do_action() for event hooks
 *          (circulation, statistics, acquisitions).
 * 20261224 rogercgui Plugins with "load": "early" are loaded before the databases folder is chosen;
 *          filter abcd_plugin_should_load
 * 
 * */


// Global array to store registered hooks
global $_ABCD_HOOKS;
$_ABCD_HOOKS = [];

/**
 * Registers a callback function to a specific hook.
 *
 * @param string   $hook     The name of the hook.
 * @param callable $cb       The callback function to execute.
 * @param int      $priority Execution priority (lower runs earlier). Default is 10.
 */
function abcd_add_hook(string $hook, callable $cb, int $priority = 10): void
{
    global $_ABCD_HOOKS;
    $_ABCD_HOOKS[$hook][$priority][] = $cb;
}

/**
 * Executes all callback functions registered to a specific hook (filter style).
 *
 * Each callback receives the current $data plus any extra context arguments
 * and must return the (possibly modified) $data.
 *
 * @param string $hook    The name of the hook.
 * @param mixed  $data    Optional data to pass to the callbacks.
 * @param mixed  ...$args Optional read-only context passed after $data.
 * @return mixed The modified data after all callbacks have processed it.
 */
function abcd_run_hook(string $hook, mixed $data = null, mixed ...$args): mixed
{
    global $_ABCD_HOOKS;

    // If no hooks are registered for this event, return the original data unchanged
    if (!isset($_ABCD_HOOKS[$hook])) {
        return $data;
    }

    // Sort by priority (ascending order: 1 runs before 10)
    ksort($_ABCD_HOOKS[$hook]);

    foreach ($_ABCD_HOOKS[$hook] as $callbacks) {
        foreach ($callbacks as $cb) {
            // Ensure the callback is valid before execution to prevent fatal errors
            if (is_callable($cb)) {
                $data = $cb($data, ...$args);
            }
        }
    }

    return $data;
}

/**
 * Fires an event hook (action style).
 *
 * Used after the core has already written a transaction (loan, return,
 * renewal, sanction...). Callbacks receive the context array, their return
 * value is ignored and any exception is caught and logged, so a faulty
 * plugin can never break the circulation flow.
 *
 * @param string $hook    The name of the event.
 * @param array  $context Event data (see docs for the keys of each event).
 */
function abcd_do_action(string $hook, array $context = []): void
{
    global $_ABCD_HOOKS;

    if (!isset($_ABCD_HOOKS[$hook])) {
        return;
    }

    ksort($_ABCD_HOOKS[$hook]);

    foreach ($_ABCD_HOOKS[$hook] as $callbacks) {
        foreach ($callbacks as $cb) {
            if (!is_callable($cb)) {
                continue;
            }
            try {
                $cb($context);
            } catch (\Throwable $e) {
                error_log("ABCD plugin hook '{$hook}' failed: " . $e->getMessage());
            }
        }
    }
}


/**
 * Content of plugins.json (slug => data), or an empty array.
 */
function abcd_plugin_registry(): array
{
    $registryPath = abcd_plugin_content_path() . '/plugins/plugins.json';
    if (!is_file($registryPath)) {
        return [];
    }
    $plugins = json_decode((string) file_get_contents($registryPath), true);
    return is_array($plugins) ? $plugins : [];
}

function abcd_plugin_content_path(): string
{
    // The constant does not exist yet when the early plugins are loaded
    return rtrim(defined('ABCD_CONTENT_PATH') ? ABCD_CONTENT_PATH : dirname(__DIR__, 2) . '/content', '/\\');
}

/**
 * Is it an early plugin ("load": "early" in plugins.json or in its plugin.json)?
 */
function abcd_plugin_is_early(string $slug, array $info): bool
{
    if (!isset($info['load'])) {
        $manifestPath = abcd_plugin_content_path() . "/plugins/{$slug}/plugin.json";
        $manifest = is_file($manifestPath) ? json_decode((string) file_get_contents($manifestPath), true) : null;
        $info['load'] = is_array($manifest) ? ($manifest['load'] ?? '') : '';
    }
    return $info['load'] === 'early';
}

/**
 * Is an active plugin used in this request? The filter abcd_plugin_should_load
 * may switch it off for some users or databases folders. Early plugins are
 * always used: only they can register that filter in time.
 */
function abcd_plugin_should_load(string $slug, array $info): bool
{
    if (abcd_plugin_is_early($slug, $info)) {
        return true;
    }
    return (bool) abcd_run_hook('abcd_plugin_should_load', true, $slug, $info);
}

/**
 * Loads the active plugins of the central registry (plugins.json).
 *
 * Called twice in each request: with 'early' by abcd_db_path_select(), before
 * the databases folder is chosen, and without arguments at the end of
 * config.php, for all the others.
 *
 * @param string $phase 'early' = only the early plugins; '' = all that are not loaded yet
 */
function abcd_load_active_plugins(string $phase = ''): void
{
    static $loaded = [];

    $early = [];
    $normal = [];
    foreach (abcd_plugin_registry() as $slug => $info) {
        if (!is_array($info) || ($info['active'] ?? false) !== true) {
            continue;
        }
        // Sanitize slug to prevent directory traversal attacks
        $safeSlug = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $slug);
        if (isset($loaded[$safeSlug])) {
            continue;
        }
        if (abcd_plugin_is_early($safeSlug, $info)) {
            $early[$safeSlug] = $info;
        } else {
            $normal[$safeSlug] = $info;
        }
    }

    foreach ($phase === 'early' ? $early : $early + $normal as $slug => $info) {
        $bootstrap = abcd_plugin_content_path() . "/plugins/{$slug}/plugin-bootstrap.php";
        if (is_file($bootstrap) && abcd_plugin_should_load((string) $slug, $info)) {
            $loaded[$slug] = true;
            require_once $bootstrap;
        }
    }
}
