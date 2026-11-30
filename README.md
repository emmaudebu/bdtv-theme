# BDTV — WordPress theme

A custom, page-builder-free theme for **BusinessDay Television**. It replaces the Elementor build: the live stream, latest uploads and programme playlists come straight from the YouTube Data API, and an NGX market ticker runs under the header.

This is the starting point for the redesign. Layout and design tokens in `assets/css/main.css` are placeholders until the new visual system lands.

## Requirements

| | Version |
|---|---|
| WordPress | 6.5+ |
| PHP | 7.4+ |
| YouTube Data API v3 key | required for video feeds |

No page builder or YouTube plugin is needed.

## Installation

1. Copy this folder to `wp-content/themes/bdtv-theme`, or clone it there:
   ```sh
   git clone https://github.com/emmaudebu/bdtv-theme.git wp-content/themes/bdtv-theme
   ```
2. Activate the theme. On activation it migrates the Elementor build:
   - every page that used `[automatic_youtube_gallery playlist="…"]` gets that playlist ID in its **Programme playlist** box and the **Programme** template;
   - the page with the slug `programmes` gets the **Programmes** template.

   Elementor data is left in place, and the old template is saved in `_bdtv_previous_template`. To run the migration again: `wp eval 'bdtv_install();'`
3. Go to **Settings → BDTV** and add the YouTube API key. A key already saved by the old *BDTV YouTube Live* plugin is picked up automatically. To keep the key out of the database, define it in `wp-config.php` instead:
   ```php
   define( 'BDTV_YOUTUBE_API_KEY', '…' );
   ```
4. Assign menus in **Appearance → Menus** (*Main navigation*, *Footer*). Until then the header shows Home, Programmes, Program schedules, About Us and Contact Us.
5. Upload the logo in **Appearance → Customize → Site Identity**.

## How it works

| Where | What it shows |
|---|---|
| Homepage (`front-page.php`) | The live broadcast if the channel is live, otherwise the newest upload; the latest uploads; every programme |
| Programme template | A page's playlist: player plus episode grid. Clicking an episode plays it in the player |
| Programmes template | Every page with a playlist |
| `page.php`, `single.php`, `index.php` | Ordinary pages, posts and archives |

### YouTube quota

All requests cost 1 quota unit (`playlistItems.list`, `videos.list`). Latest uploads come from the channel's uploads playlist; live status is checked on the 10 newest uploads.

| Data | Cached for |
|---|---|
| Playlists and uploads | 15 minutes |
| Live status | 2 minutes |

If the API fails, the last good response is served. **Settings → BDTV → Clear YouTube cache** forces a refresh.

## Settings (Settings → BDTV)

- **YouTube Data API key**: option `bdtv_api`, or the `BDTV_YOUTUBE_API_KEY` constant.
- **YouTube channel ID**: defaults to the BusinessDay TV channel.
- **Ticker symbols**: comma-separated TradingView symbols such as `NSENG:GTCO`. Leave empty to hide the ticker.

## Structure

```
functions.php          bootstrap
inc/settings.php       Settings → BDTV
inc/setup.php          supports, menus, assets
inc/youtube.php        YouTube API client and cache
inc/programmes.php     programme playlist meta and queries
inc/template-tags.php  player and grid helpers
inc/install.php        Elementor migration on activation
page-templates/        Programme, Programmes
template-parts/        video and programme cards
assets/                css, js
```

## License

GPL-2.0-or-later.
