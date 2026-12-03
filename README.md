# BDTV — WordPress theme

A custom, page-builder-free theme for **BusinessDay Television**, built to the *BusinessDay TV Broadcast System*, with light, warm and dark colour modes (the market strip, player and footer stay in the dark studio palette), broadcast crimson for live and primary actions, Libre Baskerville headlines, Lato UI text and Spline Sans Mono figures.

Video comes straight from the YouTube Data API, so there is no gallery plugin and no Elementor.

## Requirements

| | Version |
|---|---|
| WordPress | 6.5+ |
| PHP | 7.4+ (tested on 8.2 and 8.5) |
| YouTube Data API v3 key | for every video section |

## Installation

1. Clone into `wp-content/themes/bdtv-theme`:
   ```sh
   git clone https://github.com/emmaudebu/bdtv-theme.git wp-content/themes/bdtv-theme
   ```
2. Activate the theme. On activation it migrates the Elementor build:
   - pages that used `[automatic_youtube_gallery playlist="…"]` get that playlist in their **Programme** box and the **Programme** template;
   - the pages with the slugs `channel`, `programmes`, `program-schedules` and `contact-us` get the **Channel**, **Programmes**, **Broadcast Schedule** and **Contact** templates;
   - other pages on an Elementor template go back to the default template.

   Elementor data is left in place and each old template is saved in `_bdtv_previous_template`. To run it again: `wp eval 'bdtv_install();'`
3. Open **BDTV** in the admin menu and fill in the sections below.

## Pages

| Page | Template | Shows |
|---|---|---|
| Home | `front-page.php` | The live broadcast (or newest upload), the next programmes on the schedule, the latest six clips, the flagship programmes |
| Channel | Channel | Player with an Up Next queue; archive with a tab for all clips and every programme playlist, each with Play all. Choosing a tab fills Up Next with that playlist, which then plays through in order. `?v=VIDEO_ID` opens a BDTV video |
| Programmes | Programmes | Flagship shows, the weekly schedule, every programme |
| A programme | Programme | Cover, airtime, description, optional show desk and hosts, recent episodes |
| Program schedules | Broadcast Schedule | The weekly schedule with a tab per day |
| About Us | About | Hero with recent broadcasts, live YouTube figures (subscribers, views, videos, year joined), the page content as designed sections, flagship shows and a partnership banner |
| Contact Us | Contact | Email, phone and office cards (BDTV in the admin menu), the contact form beside a map, and social links |
| Blog (posts page) | `home.php` | Lead story, category tabs, post grid |
| A post | `single.php` | Article with byline and related coverage |

## Site designs

Two complete designs share the same content, player, schedule and settings. Choose the live one in **BDTV → Site design**.

| Design | Look | Default mode |
|---|---|---|
| **Premium Streaming** | Cinematic dark hero with an ambient glow behind the live player, today's line-up as cards, scrolling rows of episodes per flagship show, show posters. Inter type. | Dark |
| **Financial Newsroom** | Black top bar with date and markets, white masthead with ruled navigation, lead broadcast with an On Air / schedule / Most Recent rail, ruled story grid, a section per flagship and a Programmes A–Z. Source Serif 4 headlines and Inter text. Stories are the channel's YouTube uploads. | Light |

**Homepage player layout.** Phones (under 768px) use the phone layout from BDTV → Homepage player and show no switch. On wider screens visitors switch layout with the three buttons above the player; the choice is kept in their browser and applied before the page paints, and the switch is pure CSS, so the video keeps playing. BDTV → Homepage player sets what everyone sees first: **Side by side** (title and buttons beside the player), **Stacked & centred** (a wide player with the text centred beneath) or **Player with Up Next** (the player with an Up Next list of the latest uploads beside it, like the Channel page; it plays through in order). In Newsroom, the last two move the On Air / schedule / Most Recent column into a row of three below.

**Today on BDTV** (Streaming homepage) is a TV-guide timeline: the programme on air shows a live progress bar and minutes left, the next one a countdown, later ones their running time.

**Preview before switching.** As an administrator, add `?design=newsroom` or `?design=streaming` to any page URL. The preview follows you around the site, and a bar at the bottom offers **Make this the live design** or **Exit preview**. Visitors never see previews.

Each design has its own `designs/{design}/masthead.php`, `home.php` and `footer.php`. Other templates are shared and styled per design through the `design-streaming` / `design-newsroom` body class. Visitors can still pick Light, Warm or Dark; the themes are named `{stream|news}-{light|warm|dark}`.

## UI library and building the CSS

Components come from **[daisyUI 5](https://daisyui.com)** on **Tailwind CSS 4**: buttons, badges, tabs, form fields, alerts, avatars, range sliders, the mode switch (`join`) and pagination. The site's colour modes are three daisyUI themes, and the market strip, player and footer carry `data-theme="dark"` (daisyUI supports nested themes).

The compiled stylesheet `assets/css/main.css` is committed, so the site needs no Node. To change styles, edit the sources and rebuild:

```sh
npm install        # once
npm run build      # src/css → assets/css/main.css (minified)
npm run watch      # rebuild on save while working
```

| File | Contents |
|---|---|
| `src/css/main.css` | Tailwind and daisyUI setup, and the six colour themes |
| `src/css/streaming.css`, `src/css/newsroom.css` | Each design's header, homepage, footer and page styling |
| `src/css/cards.css` | Video and programme cards: tinted by their own thumbnail, with duration pill, show and time chips and a round play button in the middle on hover; Newsroom story thumbnails |
| `src/css/pages.css` | About and Contact pages |
| `src/css/theme.css` | Shared layout and components, in Tailwind's `base` and `components` layers. A small `utilities` block holds state rules that must override daisyUI |

Tailwind scans the theme's PHP and JS for class names, so utility classes (e.g. `self-start`, `sr-only`) can be used in templates.

## Colour modes

Visitors choose **Light** (neutral whites, the default), **Warm** (cream newsprint) or **Dark** (the design's dark studio palette) with the switch in the header, or in the menu on phones. The choice is saved in their browser and applied before the page paints, so there is no flash. The market strip, player and footer stay dark in every mode. All text colours pass WCAG AA in each mode. The palettes are the `[data-theme]` blocks at the top of `assets/css/main.css`.

## Player

Videos play through the YouTube IFrame API with YouTube's controls turned off (`controls=0`), driven by a BDTV control bar below the picture: play/pause, mute and volume, a seek bar with times (or LIVE / Go Live for streams), full screen and keyboard shortcuts (Space or K, M, F, ←/→). When a video ends, the player returns to the BDTV poster instead of YouTube's end screen.

The homepage starts the live stream, or the newest upload, muted on page load, because browsers block autoplay with sound. Visitors who prefer reduced motion get the poster instead.

The control bar sits below the video, not on it, because YouTube's API policies forbid overlays on the embedded player. For the same reason YouTube's own title and logo, shown on hover, are left visible.

**Mini player.** When a playing video scrolls out of view, its screen (video and controls) docks in a corner (BDTV → Homepage player → Mini player: bottom right, bottom left or off). The same element moves, so the video never reloads; a spacer holds its place, and the back and close buttons appear only while docked. It is a framed glass card (`src/css/mini.css`) with a Now playing / Live header, the title, and back and close buttons above an inset picture, 392px wide (full width on phones) so the picture stays above YouTube's 200px minimum.

**Keep playing on other pages** (on by default; same settings screen). Leaving a page while a video plays saves the video and the moment it reached in the browser session; the next page resumes it in the mini player (live streams rejoin live), or in its own player when that page shows the same video. If the browser refuses sound after the page change, it carries on muted. The back button opens the video on the Channel page.

**Missing images.** A featured image whose file is missing from uploads counts as none on the front end, so cards show a branded placeholder instead of a broken image. Copy the uploads folder to the server to bring the real images back.

## Admin look

The whole backend carries the BusinessDay look while this theme is active:

- **Colour scheme.** A *BusinessDay* admin colour scheme (ink menu, red highlights) is the default for everyone still on WordPress's default; a scheme someone picked under Profile is kept. `assets/css/admin-colors.css` is generated from core's Modern scheme with the colours swapped (see its header). The block editor only knows core's schemes, so on editor screens the page is also tagged *Midnight*, core's red, to give the editor a red accent.
- **Skin.** `assets/css/admin-skin.css` restyles the core screens: a wider menu with the logo, rounded buttons and fields, list tables as cards with pill filters, Dashboard boxes, notices, tabs and settings forms as cards. The block editor keeps its own controls. Review-request and upgrade-promotion banners from YouTube Feeds and Automatic YouTube Gallery are hidden; other notices still show.
- **Dashboard.** A branded header (greeting, on air, YouTube status, design), figures, shortcuts, and two widgets: *Latest on YouTube* and *Today on BDTV*. WordPress's welcome panel and Events and News box are removed.
- **Login.** A dark branded sign-in page with the logo linking to the site.

## BDTV control room

The theme's settings live under **BDTV** in the admin menu: a branded screen with a status header (on air, YouTube connection, active design), channel figures, and one tab per section. One Save button saves every tab, and it returns to the tab you were on. Other plugins' notices are hidden on this screen. Old links to Settings → BDTV redirect here.

- **YouTube.** API key (or `define( 'BDTV_YOUTUBE_API_KEY', '…' );` in `wp-config.php`) and channel ID. With no key set, a key saved by the old YouTube gallery plugins is used.
- **Audience in the player.** The control bar under every player shows, for a live stream, how many people are watching right now (YouTube's concurrent viewers, with a little crowd and a pulsing dot, refreshed every minute while the page is in view), or a video's total views. The number counts up to each new figure and flashes green or gold when the live count moves. Not shown in the mini player. Figures come from /wp-json/bdtv/v1/audience/{id}, cached for a minute, and only for this channel's videos (newest uploads, programme playlists, or one opened on the Channel page), so the endpoint cannot spend the API quota on other videos. Settings → BDTV → Homepage player layout → Show views switches it off (the endpoint then answers 404).
- **Christmas decorations.** Every logo the theme prints (headers, footers, the Control Room) wears a swaying Santa hat, with Santa leaning out from behind its right edge every ten seconds to wave and a little snow drifting over it; the logos drawn as backgrounds (login page, wp-admin menu, the image placeholder on cards) get the hat. All drawn in SVG and CSS, no images. Settings → BDTV → Site design → Christmas decorations: Auto (1 December to 6 January, Lagos time), On or Off. assets/css/festive.css loads only while they show; reduced-motion visitors get a still hat.
- **Insights hero.** The posts page opens with its title centred over a slowly drifting colour mesh (pastel in light and warm modes, deep red, indigo and amber in dark), then a story carousel: the lead post as a large card (category, headline, standfirst, author, date and read-time chips, Read the story, and its picture with a caption) and the next six posts as framed portraits stepping down on either side. Picking a side story brings it to the middle; the arrows beside the dots, a swipe or the arrow keys move along, and it advances every six seconds (the current dot fills meanwhile) until a visitor hovers or focuses it. On phones it is one card, picture over text, with the next stories peeking in. Category and search pages keep the plain header.
- **Articles.** Insights posts open with breadcrumbs, the category, read time, headline, standfirst, byline (initials avatar, date, comment count) and share buttons (X, LinkedIn, Facebook, WhatsApp, Copy link), then the lead image. The story has a sticky share rail on wide screens, a drop cap, ruled headings and styled quotes, tables and lists, and a reading-progress bar across the top; a "Watch the broadcast segment" card appears when the post links one of the channel's videos. After it: tags, a share strip, the author box (the user's Biographical Info, or a newsroom line), previous and next stories, and threaded comments (initials avatars, no Gravatar requests; the post author's replies are marked). The sidebar has search, Watch BDTV (live, on air or the latest broadcast), Popular in Insights, Latest videos, Shorts, Topics, Follow BDTV and Got a story? (the Contact page); widgets added to Appearance → Widgets → Article sidebar appear beneath. More from Insights closes the page.
- **Shorts.** The channel's YouTube Shorts come from YouTube's Shorts playlist for the channel (the uploads ID with `UUSH` for `UU`): up to 200 with view counts, cached for an hour and refreshed by cron (about 8 API units a refresh). Shorts are always kept out of Latest and the homepage player. With Shorts switched on (Settings → BDTV → Shorts), the homepage gets a row of portrait cards (after Latest, after the programmes or above the footer; most viewed or newest; 6–24 cards) and `/shorts/` (its own route, no page needed) opens with a cinematic hero that fills the screen below the header (the most-watched nine fanned out in 3D, sized to the height left, side arrows, dots that fill while it waits, Watch now), then every Short, newest first, twelve at a time with Load more; "Shorts" is added after Channel in the menu. Cards open a full-screen vertical viewer: swipe (phones), scroll, the arrow keys or the side arrows move between Shorts, the next starts when one ends, it starts muted, Back or Esc closes it, and the page's own players pause meanwhile. Share links are `/shorts/?v=ID`, which opens that Short. The mini player stays off the Shorts page. Off hides the row, the page and the menu link.
- **Market strip.** TradingView's ticker tape (`tv-ticker-tape` web component, loaded as a module from widgets.tradingview-widget.com) of NGX stocks, dark in both designs. The strip is cropped to the tape itself (56px), so the credit line beneath it is hidden; TradingView's free-widget terms ask for that credit, so restore it (remove the height on `.tape` in src/css/theme.css) if they require it. Edit the symbols (EXCHANGE:SYMBOL, e.g. NSENG:MTNN) or switch it off in the Market strip section; an empty list restores the default NGX list.
- **Broadcast schedule.** One line per programme, times in WAT:
  `08:00-11:00 | BDTV Breakfast Show | Newspaper Review · Big Story | /programmes/business-morning/`
  The homepage uses it for "Today on BDTV" and the live bar, and programmes use it for their airtime.
- **Contact and social.** The public email, phone and office address on the Contact page, who receives contact form messages, and social links. Every message is also kept under **Messages** in the admin menu.

## Programmes

A page is a programme when it has a playlist in the **Programme** box (page sidebar). The same box sets:

- **Flagship programme**: leads the homepage, the Programmes page and the Channel tabs (keep it to three);
- **Badge**: a label on the cover, e.g. *Flagship Live*;
- **Airtime**: overrides the airtime worked out from the schedule;
- **Show desk** and **Hosts** (`Name | Role` per line): the Show Desk section, hidden when empty.

The description is the page **excerpt**. Programmes are listed in **page order** (the Order box under Page Attributes), flagships first.

### Watch pages

Every programme has a watch page at `/programmes/{show}/watch/`: the player with the show's newest 50 episodes as a numbered playlist beside it. Episodes play one after another; when one ends, the next starts. `?v=VIDEO_ID` opens a given episode, and the address updates as episodes change, so it can be shared. Episode cards, homepage rows and Play buttons for a show all open its watch page. `/watch/` on a page without a playlist redirects to the page.

## YouTube quota

Every request costs 1 unit. A playlist is one `playlistItems` call plus one `videos` call (durations and descriptions), cached together for 30 minutes. A background job refreshes the uploads and every programme playlist every 15 minutes, so visitors never wait on the API. Live status is checked on the 50 newest uploads every 2 minutes in one call (clips published during a show push the stream down the list), and the ten newest uploads are re-read every 5 minutes so a new stream is found quickly. With Shorts (about 8 units an hour) and live audience counts (1 unit a minute while a stream is on), that totals roughly 5,500 to 6,500 units a day, under the free 10,000. If the API fails, the last good response is served.

## Structure

```
functions.php              bootstrap
inc/cache.php              transient cache with stale fallback
inc/security.php           security headers and hardening
inc/settings.php           theme settings: registration, defaults, readers
inc/admin.php              BDTV control room screen (assets/css/admin.css, assets/js/admin.js)
inc/admin-skin.php         admin colour scheme, skin, Dashboard and login branding
inc/setup.php              supports, assets, navigation, logo
inc/youtube.php            YouTube client and background refresh
inc/markets.php            market strip (TradingView ticker tape)
inc/schedule.php           weekly schedule, on-air and airtimes
inc/programmes.php         programme fields and queries
inc/contact.php            contact form and Messages
inc/template-tags.php      player stage, cards, headings, formatting
inc/install.php            Elementor migration on activation
inc/icons.php              inline SVG icons
page-templates/            Channel, Programmes, Programme, Broadcast Schedule, Contact
template-parts/            video, programme and post cards, schedule, post index
assets/css/main.css        design tokens and components
assets/js/main.js          player, video switching, tabs, menu, share
```

## Security

`inc/security.php` applies what a theme safely can:

- **Headers:** `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS, and `frame-ancestors` limited to this site and businessday.ng (filter: `bdtv_security_headers`).
- **XML-RPC** is refused (403); it is unused here and a common route for password guessing.
- **Usernames stay private:** no `/wp/v2/users` for visitors, no author archives or `?author=` lookups, no users sitemap, no author in oEmbed.
- **No version** in the page source or feeds, and **one message for every failed sign-in**.
- **No code editing from wp-admin** (`DISALLOW_FILE_EDIT`); changes go through Git and WP Pusher.
- The YouTube key held only by the replaced YouTube plugins is copied into the theme's own setting, so those plugins can be removed.

The theme's own forms check a nonce and capability, the contact form has a honeypot and a rate limit, and output is escaped.

Server settings to pair with it (nginx):

```nginx
autoindex off;                                    # no directory listings
location ~* /wp-content/uploads/.*\.php$ { deny all; }   # no PHP in uploads
location ~* ^/(readme\.html|license\.txt|wp-config\.php.*)$ { deny all; }
```

## Author

Designed and built by **Ifeanyi (Darkweb)**.

- Website: [amplecr8tive.com](https://amplecr8tive.com/)
- LinkedIn: [linkedin.com/in/ifeanyiudebu](https://www.linkedin.com/in/ifeanyiudebu/)

`screenshot.png` (shown under Appearance → Themes) pictures both designs on the live homepage.

## License

GPL-2.0-or-later.
