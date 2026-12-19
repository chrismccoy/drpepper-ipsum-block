<?php
/**
 * Standalone tests for API_Handler::fetch_from_api().
 */

define('ABSPATH', __DIR__ . '/');
define('DAY_IN_SECONDS', 86400);

class WP_Error {
    private $code;
    private $message;
    private $data;

    public function __construct($code = '', $message = '', $data = '') {
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }

    public function get_error_code() {
        return $this->code;
    }

    public function get_error_data() {
        return $this->data;
    }
}

$GLOBALS['fake_response'] = null;
$GLOBALS['last_request'] = null;

function __($text, $domain = null) {
    return $text;
}

function is_wp_error($thing) {
    return $thing instanceof WP_Error;
}

function wp_remote_post($url, $args = []) {
    $GLOBALS['last_request'] = ['url' => $url, 'args' => $args];
    return $GLOBALS['fake_response'];
}

function wp_remote_retrieve_response_code($response) {
    return $response['response']['code'];
}

function wp_remote_retrieve_body($response) {
    return $response['body'];
}

require_once __DIR__ . '/../includes/class-cache-manager.php';
require_once __DIR__ . '/../includes/class-api-handler.php';

/**
 * Call the private fetch_from_api() with a fake response queued.
 */
function fetch_with($fake, $paragraphs) {
    $GLOBALS['fake_response'] = $fake;
    $GLOBALS['last_request'] = null;

    $handler = new DrPepperIpsum\API_Handler(new DrPepperIpsum\Cache_Manager());
    $method = new ReflectionMethod($handler, 'fetch_from_api');
    $method->setAccessible(true);

    return $method->invoke($handler, $paragraphs);
}

function ok($code, $body) {
    return ['response' => ['code' => $code], 'body' => $body];
}

$failures = 0;

function check($name, $condition) {
    global $failures;
    echo ($condition ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
}

// posts_paragraphs_with_json_accept
$result = fetch_with(ok(200, '{"paragraphs":["a","b"]}'), 2);
$req = $GLOBALS['last_request'];
check(
    'posts_paragraphs_with_json_accept',
    $req !== null
        && $req['url'] === 'https://drpepperipsum.com/api'
        && ($req['args']['body'] ?? null) === ['paragraphs' => 2]
        && ($req['args']['headers']['Accept'] ?? null) === 'application/json'
        && ($req['args']['timeout'] ?? null) === 3
        && ($req['args']['sslverify'] ?? null) === true
        && $result === ['a', 'b']
);

// html_body_returns_invalid_json
$result = fetch_with(ok(200, '<p>x</p>'), 1);
check(
    'html_body_returns_invalid_json',
    is_wp_error($result) && $result->get_error_code() === 'invalid_json'
);

// missing_key_returns_empty_response
$result = fetch_with(ok(200, '{"foo":1}'), 1);
check(
    'missing_key_returns_empty_response',
    is_wp_error($result) && $result->get_error_code() === 'empty_response'
);

// empty_array_returns_empty_response
$result = fetch_with(ok(200, '{"paragraphs":[]}'), 1);
check(
    'empty_array_returns_empty_response',
    is_wp_error($result) && $result->get_error_code() === 'empty_response'
);

// non_list_paragraphs_returns_empty_response
foreach (
    [
        'string' => '{"paragraphs":"x"}',
        'object' => '{"paragraphs":{"a":"x"}}',
        'null_body' => 'null',
        'non_string_entry' => '{"paragraphs":["a",5]}',
        'empty_string_entry' => '{"paragraphs":["a",""]}',
    ] as $label => $body
) {
    $result = fetch_with(ok(200, $body), 1);
    check(
        'non_list_paragraphs_returns_empty_response:' . $label,
        is_wp_error($result) && $result->get_error_code() === 'empty_response'
    );
}

// non_200_returns_status_error
$result = fetch_with(ok(503, ''), 1);
check(
    'non_200_returns_status_error',
    is_wp_error($result)
        && $result->get_error_code() === 'api_request_failed'
        && $result->get_error_data() === ['status' => 503]
);

// transport_error_returns_request_failed
$result = fetch_with(new WP_Error('http_request_failed', 'timeout'), 1);
check(
    'transport_error_returns_request_failed',
    is_wp_error($result)
        && $result->get_error_code() === 'api_request_failed'
        && $result->get_error_data() === ['status' => 500]
);

exit($failures > 0 ? 1 : 0);
