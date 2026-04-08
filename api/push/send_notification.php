<?php
/**
 * Bebaride Push Notification Helper
 * Uses Expo Push API — no Firebase/APNs config needed.
 *
 * Usage:
 *   require_once __DIR__ . '/send_notification.php';
 *   sendPushNotification($pushToken, 'Title', 'Body text', ['screen' => 'ActiveRide']);
 *   sendPushToMultiple([$token1, $token2], 'Title', 'Body text');
 */

/**
 * Send a single push notification via Expo.
 *
 * @param string $pushToken  Expo push token (ExponentPushToken[xxx])
 * @param string $title      Notification title
 * @param string $body       Notification body text
 * @param array  $data       Optional data payload for deep linking
 * @param string $sound      Sound setting ('default' for audible)
 * @param string $priority   'high' or 'default'
 * @return array             Expo API response
 */
function sendPushNotification($pushToken, $title, $body, $data = [], $sound = 'default', $priority = 'high') {
    if (!$pushToken || strpos($pushToken, 'ExponentPushToken') === false) {
        return ['error' => 'Invalid push token: ' . ($pushToken ?? 'null')];
    }

    return _sendToExpo([[
        'to'       => $pushToken,
        'title'    => $title,
        'body'     => $body,
        'data'     => $data ?: new \stdClass(),
        'sound'    => $sound,
        'priority' => $priority,
        'channelId'=> 'bebaride-rides',
    ]]);
}

/**
 * Send a push notification to multiple tokens at once (batch).
 *
 * @param array  $pushTokens  Array of Expo push tokens
 * @param string $title
 * @param string $body
 * @param array  $data
 * @return array
 */
function sendPushToMultiple($pushTokens, $title, $body, $data = []) {
    if (!is_array($pushTokens) || count($pushTokens) === 0) {
        return ['error' => 'No push tokens provided.'];
    }

    // Filter valid tokens
    $valid = array_values(array_filter($pushTokens, function($t) {
        return $t && strpos($t, 'ExponentPushToken') !== false;
    }));

    if (empty($valid)) return ['error' => 'No valid push tokens.'];

    $messages = array_map(function($token) use ($title, $body, $data) {
        return [
            'to'       => $token,
            'title'    => $title,
            'body'     => $body,
            'data'     => $data ?: new \stdClass(),
            'sound'    => 'default',
            'priority' => 'high',
            'channelId'=> 'bebaride-rides',
        ];
    }, $valid);

    return _sendToExpo($messages);
}

/**
 * Internal: POST to Expo Push API.
 */
function _sendToExpo($messages) {
    $ch = curl_init('https://exp.host/--/api/v2/push/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($messages),
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Accept-Encoding: gzip, deflate',
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($error) {
        error_log("Expo Push Error: $error");
        return ['error' => $error];
    }

    $decoded = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300) {
        return $decoded;
    }

    error_log("Expo Push HTTP $httpCode: $response");
    return ['error' => "HTTP $httpCode", 'response' => $decoded];
}
