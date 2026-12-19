<?php
/**
 * Block Registration handler.
 */

namespace DrPepperIpsum;

defined('ABSPATH') || exit;

/**
 * Block Registration Class.
 */
class Block_Registration {
    /**
     * Register the block from block.json metadata.
     */
    public function register() {
        register_block_type(DRPEPPER_IPSUM_PLUGIN_DIR . 'assets/js');
    }
}
