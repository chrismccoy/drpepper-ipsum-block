<?php
/**
 * Cache Manager for API responses.
 */

namespace DrPepperIpsum;

defined('ABSPATH') || exit;

/**
 * Cache Manager Class.
 */
class Cache_Manager {
    /**
     * Cache group name.
     */
    private const CACHE_GROUP = 'drpepper_ipsum';

    /**
     * Transient key prefix
     */
    private const TRANSIENT_PREFIX = 'drpepper_ipsum_';

    /**
     * Cache expiration time in seconds.
     */
    private const CACHE_EXPIRATION = DAY_IN_SECONDS;

    /**
     * Whether persistent object cache is available.
     */
    private function has_persistent_cache() {
        return wp_using_ext_object_cache();
    }

    /**
     * Generate cache key.
     */
    public function generate_key($paragraphs) {
        return sprintf('drpepper_%d', $paragraphs);
    }

    /**
     * Get cached data.
     */
    public function get($key) {
        if ($this->has_persistent_cache()) {
            $found = false;
            $value = wp_cache_get($key, self::CACHE_GROUP, false, $found);
            return $found ? $value : false;
        }

        return get_transient(self::TRANSIENT_PREFIX . $key);
    }

    /**
     * Set cached data.
     */
    public function set($key, $data) {
        if ($this->has_persistent_cache()) {
            return wp_cache_set(
                $key,
                $data,
                self::CACHE_GROUP,
                self::CACHE_EXPIRATION
            );
        }

        return set_transient(
            self::TRANSIENT_PREFIX . $key,
            $data,
            self::CACHE_EXPIRATION
        );
    }

    /**
     * Flush all cached data
     */
    public function flush() {
        if (function_exists('wp_cache_supports') && wp_cache_supports('flush_group')) {
            wp_cache_flush_group(self::CACHE_GROUP);
        }

        global $wpdb;
        $like = $wpdb->esc_like('_transient_' . self::TRANSIENT_PREFIX) . '%';
        $timeout_like = $wpdb->esc_like('_transient_timeout_' . self::TRANSIENT_PREFIX) . '%';
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE %s
                OR option_name LIKE %s",
            $like,
            $timeout_like
        ));

        return true;
    }

    /**
     * Flush every site on the network
     */
    public function flush_network() {
        if (!is_multisite()) {
            $this->flush();
            return;
        }

        $offset = 0;
        $batch_size = 100;

        do {
            $site_ids = get_sites([
                'fields' => 'ids',
                'number' => $batch_size,
                'offset' => $offset,
            ]);

            foreach ($site_ids as $site_id) {
                switch_to_blog($site_id);
                $this->flush();
                restore_current_blog();
            }

            $offset += $batch_size;
        } while (count($site_ids) === $batch_size);
    }
}
