<?php
/**
 * Contact form and subscriptions. The app posts to /api/contact and /api/subscribe (rewritten to these REST routes).
 * Every message is kept under Messages in the admin, so nothing is lost if the email does not go through.
 */

defined('ABSPATH') || exit;

const NK_INBOX = 'nikolaev.design1@gmail.com';
const NK_ATTACHMENT_MAX = 10 * 1024 * 1024;

add_action('rest_api_init', function () {
    register_rest_route('nikolaev/v1', '/contact', [
        'methods' => 'POST',
        'callback' => 'nk_contact',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route('nikolaev/v1', '/subscribe', [
        'methods' => 'POST',
        'callback' => 'nk_subscribe',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route('nikolaev/v1', '/captcha', [
        'methods' => 'GET',
        'callback' => 'nk_captcha',
        'permission_callback' => '__return_true',
    ]);
});

function nk_captcha(): WP_REST_Response
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $exp = time() + 20 * MINUTE_IN_SECONDS;
    return new WP_REST_Response([
        'a' => $a,
        'b' => $b,
        'exp' => $exp,
        'token' => hash_hmac('sha256', $a . '|' . $b . '|' . $exp, wp_salt('auth')),
    ], 200);
}

function nk_captcha_ok(array $params): bool
{
    $a = (int) ($params['captcha_a'] ?? 0);
    $b = (int) ($params['captcha_b'] ?? 0);
    $exp = (int) ($params['captcha_exp'] ?? 0);
    $token = (string) ($params['captcha_token'] ?? '');
    $answer = trim((string) ($params['captcha'] ?? ''));
    if ($a < 2 || $b < 2 || $exp < time() || $token === '' || $answer === '') {
        return false;
    }
    $expect = hash_hmac('sha256', $a . '|' . $b . '|' . $exp, wp_salt('auth'));
    return hash_equals($expect, $token) && (int) $answer === $a + $b;
}

function nk_error(string $message, int $status): WP_REST_Response
{
    return new WP_REST_Response(['error' => $message], $status);
}

/** At most five requests per minute from one address. */
function nk_rate_limited(string $bucket): bool
{
    $key = 'nk_rl_' . $bucket . '_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $count = (int) get_transient($key);
    if ($count >= 5) {
        return true;
    }
    set_transient($key, $count + 1, MINUTE_IN_SECONDS);
    return false;
}

function nk_contact(WP_REST_Request $request): WP_REST_Response
{
    if (nk_rate_limited('contact')) {
        return nk_error('Too many messages. Try again in a minute.', 429);
    }
    $params = $request->get_json_params() ?: $request->get_body_params();
    // Hidden field. A bot that fills every input never reaches the inbox.
    if (trim((string) ($params['company_website'] ?? '')) !== '') {
        return new WP_REST_Response(['ok' => true], 200);
    }
    if (!nk_captcha_ok($params)) {
        return nk_error('Check the captcha and try again.', 422);
    }
    $name = trim(sanitize_text_field($params['name'] ?? ''));
    $raw_email = trim((string) ($params['email'] ?? ''));
    $email = sanitize_email($raw_email);
    $reason = trim(sanitize_text_field($params['reason'] ?? ''));
    $message = trim(sanitize_textarea_field($params['message'] ?? ''));

    if ($name === '' || $raw_email === '' || $message === '') {
        return nk_error('Name, email, and message are required.', 422);
    }
    if (!is_email($email)) {
        return nk_error('Enter a valid email.', 422);
    }
    if (mb_strlen($message) > 1000 || mb_strlen($name) > 200 || strlen($email) > 320) {
        return nk_error('The message is too long.', 422);
    }

    $files = $request->get_file_params();
    $file = $files['attachment'] ?? null;
    $attachment = null;
    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && $file['size'] > 0) {
        if ($file['size'] > NK_ATTACHMENT_MAX) {
            return nk_error('The file is larger than 10 MB.', 413);
        }
        // The upload is renamed to its original name in a private temp folder, so the mail shows it properly.
        $dir = trailingslashit(get_temp_dir()) . 'nk-' . wp_generate_password(12, false);
        wp_mkdir_p($dir);
        $attachment = $dir . '/' . sanitize_file_name($file['name']);
        if (!move_uploaded_file($file['tmp_name'], $attachment)) {
            $attachment = null;
        }
    }

    $body = "Name: {$name}\nEmail: {$email}\n" . ($reason ? "Reason: {$reason}\n" : '') . "\n{$message}\n";

    $post_id = wp_insert_post([
        'post_type' => 'nk_message',
        'post_status' => 'private',
        'post_title' => sprintf('%s — %s', $name, $reason ?: 'Contact form'),
        'post_content' => $body . ($attachment ? "\nAttachment: " . basename($attachment) . " (sent by email)" : ''),
    ]);

    $sent = wp_mail(
        NK_INBOX,
        sprintf('New message from %s%s', $name, $reason ? " · {$reason}" : ''),
        $body,
        ['Reply-To: ' . $name . ' <' . $email . '>'],
        $attachment ? [$attachment] : []
    );

    if ($attachment) {
        @unlink($attachment);
        @rmdir(dirname($attachment));
    }
    if (!$sent && !$post_id) {
        return nk_error('We could not send the message. Please write to info@nikolaev.agency.', 502);
    }
    return new WP_REST_Response(['ok' => true], 200);
}

function nk_subscribe(WP_REST_Request $request): WP_REST_Response
{
    if (nk_rate_limited('subscribe')) {
        return nk_error('Too many requests. Try again in a minute.', 429);
    }
    $params = $request->get_json_params() ?: $request->get_body_params();
    $email = trim(sanitize_email($params['email'] ?? ''));
    if (!is_email($email)) {
        return nk_error('Enter a valid email.', 422);
    }
    wp_insert_post([
        'post_type' => 'nk_message',
        'post_status' => 'private',
        'post_title' => 'Subscriber — ' . $email,
        'post_content' => $email,
    ]);
    return new WP_REST_Response(['ok' => true], 200);
}
