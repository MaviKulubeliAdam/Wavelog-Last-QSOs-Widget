<?php

declare(strict_types=1);

const WAVELOG_BASE_URL = 'https://YOUR_WAVELOG_DOMAIN';
const WAVELOG_API_KEY = 'YOUR_READ_ONLY_API_KEY';
const MAX_ROWS = 10;

$callFilter = strtoupper(trim((string)($_GET['call'] ?? '')));

$stations = fetch_station_info();
$stationIds = [];
foreach ($stations as $station) {
    $sid = trim((string)($station['station_id'] ?? ''));
    if ($sid !== '') {
        $stationIds[] = $sid;
    }
}
$stationIds = array_values(array_unique($stationIds));

$allContacts = [];
$errors = [];

foreach ($stationIds as $stationId) {
    $result = fetch_contacts_for_station($stationId);
    if ($result['ok']) {
        foreach ($result['contacts'] as $contact) {
            $allContacts[] = $contact;
        }
    } else {
        $errors[] = 'Station ' . $stationId . ': ' . $result['error'];
    }
}

usort($allContacts, static function (array $a, array $b): int {
    return qso_timestamp($b) <=> qso_timestamp($a);
});

if ($callFilter !== '') {
    $allContacts = array_values(array_filter($allContacts, static function (array $row) use ($callFilter): bool {
        return strtoupper((string)($row['CALL'] ?? '')) === $callFilter;
    }));
}

$contacts = array_slice($allContacts, 0, MAX_ROWS);

function fetch_station_info(): array
{
    $url = rtrim(WAVELOG_BASE_URL, '/') . '/index.php/api/station_info/' . rawurlencode(WAVELOG_API_KEY);
    $res = http_request($url, 'GET', null);
    if (!$res['ok']) {
        return [];
    }

    $json = json_decode($res['body'], true);
    return is_array($json) ? $json : [];
}

function fetch_contacts_for_station(string $stationId): array
{
    $payload = [
        'key' => WAVELOG_API_KEY,
        'station_id' => $stationId,
        'fetchfromid' => 0,
        'output_format' => 'json',
        'fields' => ['CALL', 'DXCC', 'COUNTRY', 'QSO_DATE', 'TIME_ON', 'BAND', 'MODE', 'SUBMODE', 'RST_SENT', 'RST_RCVD']
    ];

    $url = rtrim(WAVELOG_BASE_URL, '/') . '/index.php/api/get_contacts_adif';
    $res = http_request($url, 'POST', json_encode($payload));
    if (!$res['ok']) {
        return ['ok' => false, 'contacts' => [], 'error' => $res['error']];
    }

    $json = json_decode($res['body'], true);
    $contacts = extract_contacts($json);
    return ['ok' => true, 'contacts' => $contacts, 'error' => ''];
}

function extract_contacts($payload): array
{
    if (is_array($payload) && isset($payload[0]) && is_array($payload[0])) {
        return $payload;
    }

    if (!is_array($payload)) {
        return [];
    }

    foreach (['contacts', 'qsos', 'data', 'result'] as $key) {
        if (isset($payload[$key]) && is_array($payload[$key])) {
            return $payload[$key];
        }
    }

    foreach ($payload as $value) {
        if (is_array($value) && isset($value[0]) && is_array($value[0])) {
            return $value;
        }
    }

    return [];
}

function qso_timestamp(array $row): int
{
    $d = preg_replace('/\D/', '', (string)($row['QSO_DATE'] ?? ''));
    $t = preg_replace('/\D/', '', (string)($row['TIME_ON'] ?? $row['TIME_OFF'] ?? ''));

    if (strlen($d) !== 8) {
        return 0;
    }

    $t = str_pad(substr($t, 0, 6), 6, '0');
    $iso = substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2) . 'T' . substr($t, 0, 2) . ':' . substr($t, 2, 2) . ':' . substr($t, 4, 2) . 'Z';
    $ts = strtotime($iso);
    return $ts === false ? 0 : $ts;
}

function display_date(array $row): string
{
    $d = preg_replace('/\D/', '', (string)($row['QSO_DATE'] ?? ''));
    if (strlen($d) !== 8) {
        return '-';
    }
    return substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function get_country_flag_info(string $countryName): array
{
  $countryName = trim($countryName);
  if ($countryName === '' || $countryName === '-') {
    return ['src' => '', 'label' => 'N/A'];
  }

  $key = strtolower($countryName);
  $manualMap = [
    'england' => ['src' => 'https://flagcdn.com/w40/gb-eng.png', 'label' => 'England'],
    'scotland' => ['src' => 'https://flagcdn.com/w40/gb-sct.png', 'label' => 'Scotland'],
    'asiatic russia' => ['src' => 'https://flagcdn.com/w40/ru.png', 'label' => 'Russia'],
    'asiactic russia' => ['src' => 'https://flagcdn.com/w40/ru.png', 'label' => 'Russia'],
    'russia' => ['src' => 'https://flagcdn.com/w40/ru.png', 'label' => 'Russia'],
    'turkey' => ['src' => 'https://flagcdn.com/w40/tr.png', 'label' => 'Türkiye'],
    'crete' => ['src' => 'https://flagcdn.com/w40/gr.png', 'label' => 'Crete'],
    'ukraine' => ['src' => 'https://flagcdn.com/w40/ua.png', 'label' => 'Ukraine'],
    'france' => ['src' => 'https://flagcdn.com/w40/fr.png', 'label' => 'France'],
    'netherlands' => ['src' => 'https://flagcdn.com/w40/nl.png', 'label' => 'Netherlands']
  ];

  // Add common country variants to avoid missing flags (Poland, Italy, Spain, Belgium)
  $manualMap['poland'] = ['src' => 'https://flagcdn.com/w40/pl.png', 'label' => 'Poland'];
  $manualMap['polska'] = ['src' => 'https://flagcdn.com/w40/pl.png', 'label' => 'Poland / Polska'];

  $manualMap['italy'] = ['src' => 'https://flagcdn.com/w40/it.png', 'label' => 'Italy'];
  $manualMap['italia'] = ['src' => 'https://flagcdn.com/w40/it.png', 'label' => 'Italy / Italia'];

  $manualMap['spain'] = ['src' => 'https://flagcdn.com/w40/es.png', 'label' => 'Spain'];
  $manualMap['espana'] = ['src' => 'https://flagcdn.com/w40/es.png', 'label' => 'Spain / España'];
  $manualMap['españa'] = ['src' => 'https://flagcdn.com/w40/es.png', 'label' => 'Spain / España'];

  $manualMap['belgium'] = ['src' => 'https://flagcdn.com/w40/be.png', 'label' => 'Belgium'];
  $manualMap['belgique'] = ['src' => 'https://flagcdn.com/w40/be.png', 'label' => 'Belgium / Belgique'];
  $manualMap['belgie'] = ['src' => 'https://flagcdn.com/w40/be.png', 'label' => 'Belgium / België'];

  if (isset($manualMap[$key])) {
    return $manualMap[$key];
  }

  // Keep embed rendering fast in constrained iframe hosts by avoiding per-row external API calls.
  return ['src' => '', 'label' => $countryName];
}

function http_request(string $url, string $method, ?string $body): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'body' => '', 'error' => 'curl init failed'];
    }

    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/json']);

    if ($method === 'POST' && $body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $responseBody = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($responseBody === false || $httpCode < 200 || $httpCode >= 300) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['ok' => false, 'body' => '', 'error' => $err !== '' ? $err : 'HTTP ' . $httpCode];
    }

    curl_close($ch);
    return ['ok' => true, 'body' => $responseBody, 'error' => ''];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta http-equiv="refresh" content="120">
  <title>SP9AQG - Last 10 QSOs</title>
  <style>
    :root {
      --bg: #0f172a;
      --panel: #111827;
      --panel-2: #1f2937;
      --text: #e5e7eb;
      --muted: #9ca3af;
      --accent: #22c55e;
      --danger: #ef4444;
      --border: #334155;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background:
        radial-gradient(circle at 15% 10%, #1e293b 0%, transparent 45%),
        radial-gradient(circle at 90% 0%, #052e16 0%, transparent 35%),
        var(--bg);
      color: var(--text);
      min-height: 100vh;
      padding: 10px;
    }

    .card {
      width: 100%;
      margin: 0 auto;
      border: 1px solid var(--border);
      border-radius: 14px;
      background: linear-gradient(180deg, rgba(31, 41, 55, 0.95), rgba(17, 24, 39, 0.95));
      box-shadow: 0 14px 38px rgba(0, 0, 0, 0.35);
      overflow: hidden;
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 14px 16px;
      border-bottom: 1px solid var(--border);
    }

    .title {
      margin: 0;
      font-size: 16px;
      letter-spacing: 0.2px;
      font-weight: 700;
    }

    .status {
      margin: 0;
      font-size: 12px;
      color: var(--muted);
      text-align: right;
    }

    .toolbar {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      align-items: center;
      padding: 12px 16px 14px;
      border-bottom: 1px solid var(--border);
      background: rgba(15, 23, 42, 0.25);
    }

    .search-group {
      display: flex;
      gap: 8px;
      flex: 1 1 320px;
      align-items: center;
    }

    .search-input {
      flex: 1 1 auto;
      min-width: 180px;
      border: 1px solid rgba(148, 163, 184, 0.35);
      border-radius: 10px;
      background: rgba(15, 23, 42, 0.65);
      color: var(--text);
      padding: 10px 12px;
      font-size: 13px;
      outline: none;
    }

    .search-input::placeholder {
      color: var(--muted);
    }

    .btn {
      border: 1px solid rgba(34, 197, 94, 0.35);
      border-radius: 10px;
      background: rgba(34, 197, 94, 0.14);
      color: #dcfce7;
      padding: 10px 14px;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
    }

    .btn.secondary {
      border-color: rgba(148, 163, 184, 0.35);
      background: rgba(148, 163, 184, 0.08);
      color: #e2e8f0;
    }

    .table-wrap {
      width: 100%;
      overflow: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 640px;
      font-size: 12px;
    }

    th,
    td {
      padding: 8px 10px;
      border-bottom: 1px solid var(--border);
      text-align: left;
      white-space: nowrap;
    }

    th {
      color: #cbd5e1;
      background: rgba(15, 23, 42, 0.65);
      position: sticky;
      top: 0;
      z-index: 1;
    }

    .country-cell {
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .country-flag {
      width: 24px;
      height: 16px;
      border-radius: 3px;
      object-fit: cover;
      border: 1px solid rgba(148, 163, 184, 0.35);
      background: rgba(255, 255, 255, 0.1);
      flex: 0 0 auto;
    }

    .country-name {
      white-space: normal;
    }

    .pill {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      border: 1px solid rgba(34, 197, 94, 0.4);
      color: #bbf7d0;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.2px;
    }

    .muted { color: #94a3b8; }
  </style>
</head>
<body>
  <div class="card">
    <div class="header">
      <h1 class="title">SP9AQG - Last 10 QSOs</h1>
      <p class="status">
        <?php if ($callFilter !== ''): ?>
          Search: <?= h($callFilter) ?> | <?= count($contacts) ?> match
        <?php else: ?>
          Showing latest <?= count($contacts) ?> QSO
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
          <span class="muted"> | <?= h((string)count($errors)) ?> station error</span>
        <?php endif; ?>
      </p>
    </div>

    <div class="toolbar">
      <form method="get" class="search-group">
        <input class="search-input" type="text" name="call" value="<?= h($callFilter) ?>" inputmode="latin" autocomplete="off" spellcheck="false" placeholder="Enter call sign, e.g. TA1ABC">
        <button class="btn" type="submit">Search</button>
        <a class="btn secondary" href="embed.php">Show All</a>
      </form>
    </div>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Callsign</th>
          <th>DXCC Country</th>
          <th>Date</th>
          <th>Band</th>
          <th>Mode</th>
          <th>RST S/R</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($contacts)): ?>
        <tr><td colspan="6" class="muted">No QSO found.</td></tr>
      <?php else: ?>
        <?php foreach ($contacts as $qso): ?>
          <?php
            $country = (string)($qso['COUNTRY'] ?? $qso['DXCC'] ?? '-');
            $flagInfo = get_country_flag_info($country);
            $mode = (string)($qso['MODE'] ?? '-');
            $submode = (string)($qso['SUBMODE'] ?? '');
            if ($submode !== '') {
              $mode .= '/' . $submode;
            }
            $rst = (string)($qso['RST_SENT'] ?? '-') . '/' . (string)($qso['RST_RCVD'] ?? '-');
          ?>
          <tr>
            <td><span class="pill"><?= h((string)($qso['CALL'] ?? '-')) ?></span></td>
            <td>
              <span class="country-cell">
                <?php if ($flagInfo['src'] !== ''): ?>
                  <img class="country-flag" src="<?= h((string)$flagInfo['src']) ?>" alt="<?= h((string)$flagInfo['label']) ?>" loading="lazy">
                <?php else: ?>
                  <span class="country-flag" aria-hidden="true"></span>
                <?php endif; ?>
                <span class="country-name"><?= h((string)$flagInfo['label']) ?></span>
              </span>
            </td>
            <td><?= h(display_date($qso)) ?></td>
            <td><?= h((string)($qso['BAND'] ?? '-')) ?></td>
            <td><?= h($mode) ?></td>
            <td><?= h($rst) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</body>
</html>
