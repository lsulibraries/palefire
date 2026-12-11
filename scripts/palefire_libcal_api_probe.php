<?php

/**
 * @file
 * Read-only check of what the LibCal API lets this site do with events.
 *
 *   drush php:script scripts/palefire_libcal_api_probe.php
 *   drush php:script scripts/palefire_libcal_api_probe.php -- event=18203360
 *
 * Asks for a token with the LibCal Gantt credentials and prints the scope
 * LibCal grants (never the token or the secret); then reads one event
 * (the first upcoming one that takes registrations, or event=ID) and
 * prints its fields that bear on registering: names and short values
 * only. Last, it asks for the event's registrations to learn whether the
 * application may see them, and prints only the HTTP status and a count:
 * no names or addresses. It registers no one and changes nothing.
 */

declare(strict_types=1);

$args = [];
foreach ($extra ?? [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[$k] = $v;
  }
}

$config = \Drupal::config('libcal_gantt.settings');
$host = rtrim((string) $config->get('host'), '/');
$id = (string) $config->get('client_id');
$secret = (string) $config->get('client_secret');
if ($host === '' || $id === '' || $secret === '') {
  echo "LibCal Gantt has no host, client ID or client secret set.\n";
  return;
}
$http = \Drupal::httpClient();

// 1. The token, and what it may do.
$response = $http->request('POST', $host . '/1.1/oauth/token', [
  'form_params' => ['client_id' => $id, 'client_secret' => $secret, 'grant_type' => 'client_credentials'],
  'timeout' => 10,
  'http_errors' => FALSE,
]);
$token = json_decode((string) $response->getBody(), TRUE) ?: [];
echo "Token: HTTP {$response->getStatusCode()}\n";
foreach ($token as $key => $value) {
  if ($key === 'access_token') {
    echo "  access_token: (received, not shown)\n";
    continue;
  }
  echo "  {$key}: " . (is_scalar($value) ? (string) $value : json_encode($value)) . "\n";
}
if (empty($token['access_token'])) {
  return;
}
$auth = ['Authorization' => 'Bearer ' . $token['access_token'], 'Accept' => 'application/json'];

$get = static function (string $path) use ($http, $host, $auth): array {
  $r = $http->request('GET', $host . $path, ['headers' => $auth, 'timeout' => 10, 'http_errors' => FALSE]);
  return [$r->getStatusCode(), json_decode((string) $r->getBody(), TRUE)];
};

// One short line for a value: scalars as they are, lists by their keys.
$show = static function ($value): string {
  if (is_bool($value)) {
    return $value ? 'true' : 'false';
  }
  if (is_scalar($value) || $value === NULL) {
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $value)) ?? '');
    return mb_strlen($text) > 70 ? mb_substr($text, 0, 70) . '…' : $text;
  }
  return 'list: ' . implode(', ', array_slice(array_map('strval', array_keys($value)), 0, 12));
};

// 2. One event that takes registrations.
$event_id = (string) ($args['event'] ?? '');
if ($event_id === '' && \Drupal::hasService('libcal_gantt.news_events')) {
  foreach (\Drupal::service('libcal_gantt.news_events')->upcoming(8)['events'] as $event) {
    if (!empty($event['registration'])) {
      $event_id = (string) $event['id'];
      break;
    }
  }
}
if ($event_id === '') {
  echo "\nNo upcoming event takes registrations; pass one: -- event=ID\n";
  return;
}

[$status, $body] = $get('/1.1/events/' . rawurlencode($event_id));
$event = is_array($body) ? ($body['events'][0] ?? $body[0] ?? $body) : [];
echo "\nEvent {$event_id}: HTTP {$status}\n";
if (is_array($event)) {
  echo '  fields: ' . implode(', ', array_keys($event)) . "\n";
  foreach ($event as $key => $value) {
    if (preg_match('/regist|seat|form|question|wait|cost|audience|presenter|online|zoom/i', (string) $key)) {
      echo "  {$key}: " . $show($value) . "\n";
    }
  }
}

// 3. May the application see who registered? Status and count only.
foreach (['/1.1/events/' . rawurlencode($event_id) . '/registrations', '/1.1/events/' . rawurlencode($event_id) . '/form'] as $path) {
  [$status, $body] = $get($path);
  $count = is_array($body) ? count($body) : 0;
  $form = str_ends_with($path, '/form');
  echo "\nGET {$path}: HTTP {$status}" . ($status === 200 && !$form ? ", {$count} item(s); contents not shown" : '') . "\n";
  // A form holds questions, not people: its field names may be shown.
  if ($status === 200 && $form && is_array($body)) {
    echo '  ' . $show($body) . "\n";
  }
  if ($status !== 200 && is_array($body)) {
    echo '  ' . $show($body['error'] ?? $body['message'] ?? $body) . "\n";
  }
}

echo "\nNothing was changed. Paste this output back to plan the registration form.\n";
