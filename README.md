# Wavelog QSO Widget Setup

This project provides two display modes:

- `widget.html`: interactive mode (search, show all, dynamic JS UI)
- `embed.php`: iframe-safe server-rendered mode (recommended for QRZ)

Both modes read data from Wavelog using a read-only API key.

## 1) Configure placeholders

Before publishing, replace these placeholders:

### `proxy.php`

- `const WAVELOG_API_KEY = 'YOUR_READ_ONLY_API_KEY';`

### `embed.php`

- `const WAVELOG_BASE_URL = 'https://YOUR_WAVELOG_DOMAIN';`
- `const WAVELOG_API_KEY = 'YOUR_READ_ONLY_API_KEY';`

### `widget.html`

- default `wavelog` placeholder in config:
  - `https://YOUR_WAVELOG_DOMAIN`

Example Wavelog URL format:

- `https://log.example.com`

Do not include trailing slash if possible.

## 2) Upload files

Upload these files to your web host:

- `widget.html` (or rename to `index.html`)
- `proxy.php`
- `embed.php`

## 3) Which URL to use in iframe

### Recommended for QRZ (stable)

Use `embed.php`:

```html
<iframe
  scrolling="auto"
  src="https://YOUR-WIDGET-DOMAIN/embed.php"
  width="450"
  height="325"
  frameborder="0">
</iframe>
```

Optional call filter:

- `https://YOUR-WIDGET-DOMAIN/embed.php?call=SP9AQG`

### Interactive mode

Use `widget.html` (or `index.html`):

```html
<iframe
  src="https://YOUR-WIDGET-DOMAIN/widget.html?wavelog=https%3A%2F%2Flog.example.com&title=Last%2010%20QSOs&refresh=60"
  width="450"
  height="420"
  frameborder="0"
  loading="lazy">
</iframe>
```

## 4) Security notes

- Use only read-only API key.
- API key is server-side in `proxy.php` and `embed.php`.
- Do not expose write-capable API keys.

## 5) Features

- Last 10 QSOs
- Callsign search (`Search` / `Show All`)
- Multi-station fetch for all station IDs available to the API-key owner
- DXCC flag display with fast manual mappings in iframe-safe mode
