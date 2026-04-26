# Wavelog Last QSOs Widget

A lightweight QSO widget for Wavelog with two display modes:

- Interactive mode for standalone pages
- Iframe-safe server-rendered mode for QRZ and similar profile pages

The project is focused on practical use:

- show latest QSOs quickly
- support callsign search
- aggregate data from all station profiles available to the API key owner
- keep sensitive credentials on server side

## What is included

- widget.html
  - interactive UI
  - search input with Search and Show All actions
  - dynamic rendering
- proxy.php
  - server-side API bridge
  - keeps API key out of browser-side JavaScript
  - allowlisted fields for safer responses
- embed.php
  - server-rendered version designed for constrained iframe hosts
  - ideal for QRZ profile embedding

## Architecture

Interactive flow:

1. Browser loads widget.html
2. widget.html sends requests to proxy.php
3. proxy.php calls Wavelog API
4. Browser receives sanitized results

Iframe-safe flow:

1. Host page loads embed.php in iframe
2. embed.php fetches from Wavelog on server side
3. embed.php returns ready-to-render HTML table

## Quick start (5 minutes)

1. Create a read-only API key in Wavelog.
2. Upload widget.html, proxy.php, and embed.php to your web server.
3. Replace placeholder values in configuration constants.
4. Open embed.php in browser to verify data.
5. Add iframe snippet to your profile page.

## Configuration

Replace placeholders before production use.

In proxy.php:

- WAVELOG_API_KEY = YOUR_READ_ONLY_API_KEY

In embed.php:

- WAVELOG_BASE_URL = https://YOUR_WAVELOG_DOMAIN
- WAVELOG_API_KEY = YOUR_READ_ONLY_API_KEY

In widget.html:

- default wavelog value = https://YOUR_WAVELOG_DOMAIN

Recommended Wavelog base format:

- https://log.example.com

## Embedding examples

### Recommended for QRZ and strict iframe environments

Use server-rendered mode:

```html
<iframe
  scrolling="auto"
  src="https://YOUR-WIDGET-DOMAIN/embed.php"
  width="450"
  height="325"
  frameborder="0">
</iframe>
```

Optional filter on load:

```text
https://YOUR-WIDGET-DOMAIN/embed.php?call=SP9AQG
```

### Interactive mode

Use widget mode if host allows JavaScript and async fetch operations:

```html
<iframe
  src="https://YOUR-WIDGET-DOMAIN/widget.html?wavelog=https%3A%2F%2Flog.example.com&title=SP9AQG%20-%20Last%2010%20QSOs&refresh=60"
  width="450"
  height="420"
  frameborder="0"
  loading="lazy">
</iframe>
```

## Detailed installation checklist

1. API preparation
   - create a read-only key in Wavelog
   - verify station data is available for that key

2. Server preparation
   - ensure PHP and cURL are enabled
   - upload files to public web root or subfolder

3. Security baseline
   - do not use read-write keys
   - do not expose API key in frontend query params
   - prefer embed.php for public profile pages

4. Validation
   - open proxy.php with invalid method and confirm it returns 405
   - open embed.php and confirm latest QSO rows are visible
   - test search: append ?call=CALLSIGN to embed URL

5. Profile integration
   - add iframe block to QRZ or your website
   - adjust width and height for your page layout

## Performance notes

- embed.php is optimized for stable iframe usage
- server-side rendering avoids iframe JavaScript limitations
- manual flag mapping is used to keep response fast

## Troubleshooting

### Widget is white or stuck on loading

Likely causes:

- host iframe restrictions on JavaScript
- blocked cross-origin requests
- missing proxy.php on server

Fix:

- switch iframe source to embed.php

### No QSO rows returned

Check:

- API key validity
- Wavelog base URL
- station data available for key owner

### Only partial stations appear

Check:

- permissions for API key owner
- API responses in server logs

## Security guidance

- keep API key only in server-side PHP files
- use read-only key only
- restrict returned fields to only what widget needs
- do not publish debug output containing credentials

## Feature summary

- latest 10 QSO list
- callsign search
- show all reset action
- multi-station aggregation
- DXCC country label and flag support
- QRZ-ready iframe rendering

## Suggested next improvements

- add optional dark and light themes via query parameter
- add language labels via simple translation map
- add small cache layer in embed.php for high traffic pages
