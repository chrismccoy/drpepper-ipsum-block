<?php
/**
 * API Handler for Dr Pepper Ipsum.
 */

namespace DrPepperIpsum;

defined('ABSPATH') || exit;

/**
 * API Handler Class.
 */
class API_Handler {
    /**
     * API endpoint URL.
     */
    private const API_URL = 'https://drpepperipsum.com/api';

    /**
     * REST namespace.
     */
    private const REST_NAMESPACE = 'drpepper-ipsum/v1';

    /**
     * Outbound request timeout in seconds.
     */
    private const REQUEST_TIMEOUT = 3;

    /**
     * Cache manager instance.
     */
    private $cache_manager;

    /**
     * Constructor.
     */
    public function __construct(Cache_Manager $cache_manager) {
        $this->cache_manager = $cache_manager;
    }

    /**
     * Register REST API routes.
     */
    public function register_routes() {
        register_rest_route(
            self::REST_NAMESPACE,
            '/generate',
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'handle_generate_request'],
                'permission_callback' => [$this, 'check_permissions'],
                'args' => $this->get_endpoint_args(),
            ]
        );
    }

    /**
     * Get endpoint arguments schema.
     */
    private function get_endpoint_args() {
        return [
            'paragraphs' => [
                'required' => false,
                'type' => 'integer',
                'minimum' => 1,
                'maximum' => 10,
                'default' => 3,
            ],
            'refresh' => [
                'required' => false,
                'type' => 'boolean',
                'default' => false,
                'description' => 'Bypass the cache so a regenerate returns new text.',
            ],
        ];
    }

    /**
     * Check permissions for API access.
     */
    public function check_permissions() {
        return current_user_can('edit_posts');
    }

    /**
     * Handle generate request.
     */
    public function handle_generate_request($request) {
        $paragraphs = $request->get_param('paragraphs');
        $refresh = $request->get_param('refresh');

        $cache_key = $this->cache_manager->generate_key($paragraphs);

        if (!$refresh) {
            $cached_data = $this->cache_manager->get($cache_key);

            if (false !== $cached_data) {
                return rest_ensure_response([
                    'success' => true,
                    'data' => $cached_data,
                    'cached' => true,
                ]);
            }
        }

        $result = $this->fetch_from_api($paragraphs);

        if (is_wp_error($result)) {
            return $result;
        }

        $this->cache_manager->set($cache_key, $result);

        return rest_ensure_response([
            'success' => true,
            'data' => $result,
            'cached' => false,
        ]);
    }

    /**
     * Fetch paragraphs from the Dr Pepper Ipsum API.
     */
    private function fetch_from_api($paragraphs) {
        $response = wp_remote_post(self::API_URL, [
            'body' => ['paragraphs' => $paragraphs],
            'headers' => ['Accept' => 'application/json'],
            'timeout' => self::REQUEST_TIMEOUT,
            'sslverify' => true,
        ]);

        if (is_wp_error($response)) {
            return new \WP_Error(
                'api_request_failed',
                __('Failed to connect to Dr Pepper Ipsum API.', 'drpepper-ipsum'),
                ['status' => 500]
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            return new \WP_Error(
                'api_request_failed',
                sprintf(
                    __('API returned status code: %d', 'drpepper-ipsum'),
                    $status_code
                ),
                ['status' => $status_code]
            );
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error(
                'invalid_json',
                __('Invalid JSON response from API.', 'drpepper-ipsum'),
                ['status' => 500]
            );
        }

        if (
            !is_array($data)
            || !isset($data['paragraphs'])
            || !$this->is_paragraph_list($data['paragraphs'])
        ) {
            return new \WP_Error(
                'empty_response',
                __('API returned empty response.', 'drpepper-ipsum'),
                ['status' => 500]
            );
        }

        return $data['paragraphs'];
    }

    /**
     * Whether a value is a non-empty list of non-empty strings.
     */
    private function is_paragraph_list($paragraphs) {
        if (!is_array($paragraphs) || empty($paragraphs)) {
            return false;
        }

        if (array_values($paragraphs) !== $paragraphs) {
            return false;
        }

        foreach ($paragraphs as $paragraph) {
            if (!is_string($paragraph) || $paragraph === '') {
                return false;
            }
        }

        return true;
    }
}
