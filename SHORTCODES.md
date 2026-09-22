# ISO Blog shortcodes

## Contents

- [Before you start](#before-you-start)
- [Callouts and quotes](#callouts-and-quotes): `[note]`, `[pullquote]`, `[checklist]`
- [Buttons](#buttons): `[buttons]`, `[button]`
- [Code](#code): `[code]`, `[tabs]`, `[tab]`
- [Colour swatches](#colour-swatches): `[swatches]`, `[swatch]`
- [Steps](#steps): `[steps]`, `[step]`
- [FAQ](#faq): `[faq]`, `[faq_item]`
- [Tables](#tables): `[table]`
- [Downloads](#downloads): `[download]`
- [Galleries](#galleries): core `[gallery]`, re-skinned
- [Video](#video): core `[video]`, re-skinned, and embeds
- [Related features](#related-features): "On this page" and reading time
- [Reference](#reference): icon names, hooks and source files

## Before you start

**Write shortcodes in the Text tab.** The Visual tab wraps lines in paragraphs and can rewrite characters inside code. The theme cleans up the stray `<p>` and `<br>` tags that `wpautop` adds around shortcodes, but code, tables and checklists are only reliable when typed in the Text tab.

**Line-based shortcodes run before `wpautop`.** `[code]`, `[tabs]`, `[tab]`, `[table]` and `[checklist]` read their content line by line. They run at `the_content` priority 8, before WordPress adds paragraphs, so every line you type is kept exactly as written. `[code]`, `[tabs]`, `[tab]` and `[table]` are also excluded from `wptexturize`, so quotes and dashes in code are not turned into curly quotes and en dashes.

**Parent and child shortcodes go together.** These children only work inside their parent:

| Parent | Child |
|---|---|
| `[buttons]` | `[button]` |
| `[tabs]` | `[tab]` |
| `[swatches]` | `[swatch]` |
| `[steps]` | `[step]` |
| `[faq]` | `[faq_item]` |

A `[tab]` outside `[tabs]` prints nothing. The other children print their own markup but lose the parent's layout (the row of buttons, the swatch grid, the step numbering, the accordion frame).

**Empty blocks print nothing.** A checklist with no items, a table with no rows, a button with no URL or label, or a swatch with an invalid colour is dropped from the page instead of printing an empty box.

**Everything is escaped.** Attribute values are escaped for their context. Content that allows HTML (note bodies, checklist items, step text, FAQ answers, table cells) is filtered with the same rules as post content, or stricter for steps.

**Scripts load only when needed.** The copy buttons, tabs and swatches load `assets/js/code.js`, galleries load `assets/js/lightbox.js`, and the video player loads `assets/js/video.js`, each only on pages that use them.

## Callouts and quotes

### `[note]`

A coloured callout box with an icon and a title, for notes, tips, warnings and important information.

```
[note type="warning" title="Watch out"]overflow: hidden on any ancestor flattens a preserve-3d context.[/note]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `type` | `info`, `tip`, `warning`, `danger` | `info` | Sets the colour and icon. An unknown value falls back to `info`. |
| `title` | text | depends on `type` | Shown in bold above the text. |

Each type has its own colour, icon and default title:

| `type` | Colour | Icon | Default title |
|---|---|---|---|
| `info` | blue | circle-info | Note |
| `tip` | green | lightbulb | Tip |
| `warning` | amber | triangle-exclamation | Warning |
| `danger` | red | circle-xmark | Important |

The body can hold inline HTML (`<code>`, `<strong>`, `<a>`, `<kbd>`) and several paragraphs. The box has `role="note"` so screen readers announce it as a note.

### `[pullquote]`

A large, bold quote with a violet left border, to lift one sentence out of the article.

```
[pullquote cite="Inês Duarte"]Depth is a decision about colour long before it is a decision about geometry.[/pullquote]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `cite` | text | none | Printed under the quote in a `<cite>`. Left out when empty. |

The quote is plain text: any HTML inside it is removed. Use it for one or two sentences; for a longer quotation with its own formatting, use a normal `<blockquote>` in the Text tab, which the theme also styles.

### `[checklist]`

A green-bordered list with a check icon on every item, for "what you built" or "before you ship" summaries.

```
[checklist title="Before you ship"]
Light direction is consistent
Every block sits on the grid
Decorative art is hidden from screen readers
[/checklist]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `title` | text | none | Small monospace heading above the list. Left out when empty. |

- **One item per line.** Blank lines are ignored.
- **Bullet characters are optional.** A leading `-`, `*` or `•` is removed, so a list pasted from Markdown works as it is.
- **Items can hold inline HTML**, such as `<code>` or a link.

## Buttons

### `[buttons]` and `[button]`

A row of call-to-action buttons. `[buttons]` is the row; each `[button]` is one link styled as a button.

```
[buttons]
[button url="https://example.com/kit.zip" icon="download"]Get the kit[/button]
[button url="/tutorials/" style="secondary"]More tutorials[/button]
[button url="https://example.com/changelog" style="ghost" new_tab="yes"]Changelog[/button]
[/buttons]
```

`[button]` attributes:

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `url` | URL | none | Required. Without it the button is not printed. |
| `style` | `primary`, `secondary`, `ghost` | `primary` | See below. An unknown value falls back to `primary`. |
| `icon` | an icon name | none | Printed before the label. See [Icon names](#icon-names). |
| `new_tab` | `yes`, `no` | `no` | `yes` opens the link in a new tab with `rel="noopener noreferrer"`. |

The three styles:

- `primary`: solid blue with a pressed-in shadow. Use it for the main action.
- `secondary`: white with a blue border.
- `ghost`: an underlined text link with button spacing, for a quiet third option.

The label between the tags is plain text; HTML in it is removed. `[buttons]` takes no attributes. The buttons wrap onto new lines on narrow screens.

## Code

### `[code]`

A syntax-highlighted code block with line numbers, an optional file name, a language label and a **Copy** button.

```
[code lang="css" file="cube.css"]
.cube {
	width: calc(var(--unit) * 3);
	aspect-ratio: 1;
	background: var(--face-top);
}
[/code]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `lang` | `css`, `html`, `js` (or `javascript`), `php`, or any other name | none | Highlighting language. It also shows as a label on the right of the header bar. |
| `file` | text | none | File name shown with a file icon on the left of the header bar. |

**Highlighting.** The theme highlights code on the server, so it needs no JavaScript library:

- **css:** selectors, properties, values, `var()`/`calc()`/`rgba()`/`url()` and comments.
- **html:** tag names, attribute names and attribute values.
- **js and php:** keywords, strings and `//` comments (`#` comments too in PHP).
- **Any other `lang`**, such as `bash` or `json`, prints plain text with line numbers and shows its name in the header.

Results are cached when the site has a persistent object cache.

**Copy button.** It copies the code as plain text, without the line numbers, and shows "Copied" for a moment. If the browser blocks the clipboard, it shows "Copy failed".

**Keyboard.** The code area can take focus, so a long line can be scrolled sideways with the arrow keys.

**Writing HTML in code blocks.** Type the code as it is, `<div class="cube">` included. Users with the `unfiltered_html` capability (administrators and editors on a single site) can save it like that. For authors and contributors, WordPress strips HTML tags from post content when saving. Those users should write `&lt;div class="cube"&gt;` instead: the highlighter decodes entities before highlighting, so the reader still sees `<div class="cube">`.

### `[tabs]` and `[tab]`

Several code files in one block, one tab each, with a single Copy button that copies the visible tab.

```
[tabs label="Cube source"]
[tab title="HTML" lang="html"]
<div class="scene" aria-hidden="true">
	<div class="cube"></div>
</div>
[/tab]
[tab title="CSS" lang="css"]
.cube {
	aspect-ratio: 1;
}
[/tab]
[/tabs]
```

`[tabs]` attributes:

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `label` | text | `Code files` | The accessible name of the tab list, read by screen readers. Not shown on screen. |

`[tab]` attributes:

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `title` | text | the `lang` in capitals | Tab label. |
| `lang` | as for `[code]` | none | Highlighting language for this tab. |

**How the tabs behave:**

- The first tab is open when the page loads.
- The tabs follow the ARIA tabs pattern: click a tab, or focus the tab list and use Left and Right to move between tabs.
- Without JavaScript, only the first panel shows.

## Colour swatches

### `[swatches]` and `[swatch]`

A grid of colour chips. Clicking a chip copies its hex value, which is handy for palette posts.

```
[swatches]
[swatch color="#7C9DFF" name="Top"]
[swatch color="#4A6FE8" name="Left"]
[swatch color="#2A4DB5" name="Right"]
[/swatches]
```

`[swatch]` attributes:

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `color` | a hex colour (`#abc` or `#aabbcc`) | none | Required. Checked with `sanitize_hex_color()`; an invalid value drops the chip. |
| `name` | text | the hex value | Label shown on the chip. |

**How the chips work:**

- Each chip shows its colour, name and hex value in capitals.
- A chip is a real `<button>` with the label "Copy Top (#7C9DFF)", so it works with the keyboard and screen readers.
- `[swatch]` has no closing tag.
- The grid fits as many 130px-wide chips per row as the column allows.

## Steps

### `[steps]` and `[step]`

A numbered list of steps in cards, for tutorials. The numbers are added automatically.

```
[steps]
[step title="Draw the floor"]Create a wrapper with <code>transform: rotateX(60deg) rotateZ(-45deg)</code>.[/step]
[step title="Place a cube"]Add a square child and give it three shaded faces.[/step]
[step title="Lift it on hover"]Translate the cube along its Z axis on hover.[/step]
[/steps]
```

`[step]` attributes:

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `title` | text | none | The step's bold heading. |

The step text is one short paragraph. Only inline tags are kept: `<a>`, `<code>`, `<strong>`, `<em>`, `<kbd>`, `<mark>` and `<br>`. Block tags such as lists or headings are removed; if a step needs them, write the step as a normal section instead.

The markup is a real `<ol>`, so screen readers announce the step count and position.

## FAQ

### `[faq]` and `[faq_item]`

An accordion of questions and answers. Each item opens and closes on its own.

```
[faq]
[faq_item question="Can I use this without JavaScript?" open="yes"]Yes. Every scene is pure HTML and CSS.[/faq_item]
[faq_item question="Does it work on phones?"]It does, as long as the scene is scaled with <code>clamp()</code>.[/faq_item]
[/faq]
```

`[faq_item]` attributes:

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `question` | text | none | The clickable question. |
| `open` | `yes`, `no` | `no` | `yes` shows the answer when the page loads. |

**How the accordion works:**

- It is built on native `<details>` and `<summary>`, so it needs no JavaScript and works with the keyboard (Tab to a question, Enter or Space to toggle).
- A **+** marker shows on closed items and a **−** on open ones.
- The answer can hold inline HTML and several paragraphs.

## Tables

### `[table]`

A styled data table written as plain text, one row per line, with cells separated by `|`. It is made for support matrices and reference data.

```
[table caption="Browser support"]
Feature | Chrome | Firefox | Safari
preserve-3d | +12 | +10 | +4
:has() | +105 | +121 | +15.4
Anchor positioning | +125 | ~ | -
[/table]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `caption` | text | none | Shown under the table, and read by screen readers as its caption. |
| `header` | `yes`, `no` | `yes` | With `yes`, the first line becomes the header row. |

**Cell rules:**

- The **first cell of each row** is a row header (`<th scope="row">`), in bold.
- A cell starting with **`+`** is a supported value: it shows in green without the `+`. A bare `+` prints "Yes".
- A cell starting with **`~`** is a partial value: it shows in amber without the `~`. A bare `~` prints "Partial".
- Any other cell is printed as written and may hold inline HTML, such as `<code>`.
- Even rows get a light background. On narrow screens the table scrolls sideways inside its frame instead of widening the page.

## Downloads

### `[download]`

A file card with a coloured file-type badge, the file name, a description, the size and a Download button.

There are two ways to use it.

**From the Media Library (recommended):**

```
[download id="123"]
```

With `id`, the card fills itself in from the attachment:

- **Name:** the file name.
- **Size:** read from the attachment metadata; older uploads fall back to the file on disk.
- **Description:** the attachment's caption.

Any attribute you set yourself overrides the value from the attachment.

**From any URL:**

```
[download url="https://example.com/files/kit.zip" name="cube-kit.zip" size="48 KB" description="HTML and CSS for a shaded cube."]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `id` | attachment ID | none | A Media Library file. Takes priority over `url`. |
| `url` | URL | none | The file's address, when not using `id`. One of `id` or `url` is required. |
| `name` | text | the file name | Shown as the card title. It also sets the badge. |
| `size` | text | from the attachment | Printed as written, for example `48 KB`. |
| `description` | text | the attachment caption | Short line under the name. |
| `label` | text | `Download` | Button text. |

**File-type badge.** The badge is chosen from the file extension in `name`:

| Extensions | Badge |
|---|---|
| zip, gz, rar, 7z | archive |
| pdf | PDF |
| svg, png, jpg, gif, webp | image |
| mp3, wav | audio |
| mp4, webm | video |
| css, js, json, html | code |
| anything else | generic file |

The label on the badge is the extension in capitals.

## Galleries

### `[gallery]` (core, re-skinned)

The theme replaces the look of WordPress's own `[gallery]` shortcode. Galleries inserted with the Add Media button in the classic editor use it automatically. It has two layouts.

**The shell (default).** A framed card with a header above the grid:

- **Title:** from the `title` attribute, or "Gallery".
- **Image count**, for example "6 images".
- **Format line:** for example "JPG, 1200 × 1200" when all images share a type and size, or a list of types otherwise.
- **Download ZIP button**, with the file size.

```
[gallery ids="12,13,14,15,16,17" columns="3" title="Sketchbook: city blocks"]
```

**The plain grid.** Just the grid of images with the lightbox: no header card, count or ZIP. It matches the "Scene gallery" block in the design.

```
[gallery ids="12,13,14,15,16,17,18,19" columns="4" shell="no"]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `ids` | attachment IDs, comma-separated | the post's attached images | The images and their order. `include` works the same way. |
| `id` | post ID | the current post | Show the images attached to another post. Only used without `ids`. |
| `columns` | `2`, `3`, `4` | `3` | Columns on wide screens. Every layout shows 2 columns on phones. Values outside 2–4 are clamped. |
| `title` | text | `Gallery` | Shell header title. Also names the ZIP file. |
| `zip` | `yes`, `no` | `yes` | `no` hides the Download ZIP button (shell only). |
| `shell` | `no` | shell shown | `no` gives the plain grid. |

**How it works:**

- **Thumbnails** are square crops at the theme's `iso-blog-gallery` size (400 × 400). They load lazily.
- **Captions** show under a thumbnail only when the image has one.
- **The lightbox** opens when an image is clicked. It shows the large image with its caption and an "3 of 8" counter. Left and Right move between images and Esc closes it. The lightbox is a native `<dialog>`, printed once per page.
- **Without JavaScript**, each thumbnail is a plain link to the large image.
- **Image labels** for the lightbox and screen readers come from the caption, then the alt text, then the image title.

**Where the ZIP comes from:**

- When a published post with a gallery is saved, a WP-Cron job builds the ZIP in the background, into `uploads/iso-blog-zips/`. Page views never build ZIPs.
- The Download ZIP button appears once the job has run. On a site with little traffic that can take a minute, because WP-Cron runs on page visits.
- ZIPs are rebuilt when the images or the title change, and deleted when the post is deleted, unless another post uses the same ZIP.
- Galleries with `zip="no"` or `shell="no"` never get a ZIP.
- If the server has no ZipArchive extension, the button is simply never shown.

**Tip:** use `ids`. Without it, the gallery shows every image attached to the post, which includes the featured image if it was uploaded to that post.

## Video

### `[video]` (core, re-skinned)

The theme replaces the player of WordPress's own `[video]` shortcode with the design's player: a large play button, a blue control bar with play/pause, elapsed and total time, a seek bar, mute, volume, playback speed and full screen, and a keyboard hint under the video.

```
[video mp4="https://example.com/clip.mp4" webm="https://example.com/clip.webm" poster="https://example.com/poster.jpg" caption="Clip: Big Buck Bunny, Blender Foundation, CC BY 3.0."][/video]
```

| Attribute | Values | Default | Notes |
|---|---|---|---|
| `src` | video URL | none | A single source. The type is read from the extension. |
| `mp4`, `webm`, `m4v`, `ogv`, `mov` | video URLs | none | One source per format. The browser plays the first one it supports. |
| `poster` | image URL | the theme's placeholder | Image shown before playback. |
| `caption` | text | none | Shown under the player, before the keyboard hint. |
| `loop` | any value except `off` | off | Loops the video. |
| `muted` | any value except `false` | off | Starts muted. |

At least one source is required; without one, WordPress's own output is used.

**How the player works:**

- **Progressive enhancement:** the `<video>` keeps its native controls until `assets/js/video.js` loads, so the video plays without JavaScript too.
- **Keyboard,** with the player focused:
  - Space: play or pause.
  - Left and Right: skip 5 seconds.
  - M: mute.
  - F: full screen.
- **File URLs:** a direct file URL must end in `.mp4`, `.webm`, `.m4v`, `.ogv` or `.mov`, with no query string. Otherwise the browser may not recognise the type.

### Embeds (YouTube, Vimeo and others)

These are not shortcodes, but they sit next to video in a post. Paste a YouTube, Vimeo, Dailymotion, VideoPress, WordPress.tv or TED link on its own line in the Text tab, and WordPress turns it into a player. The theme wraps these video players in a 16:9 box that fills the column, so they fit on a phone.

Other embeds keep their own shape but are never wider than the column. Other embeds include posts on X, audio players and anything else WordPress can embed.

To treat another host as video, use the `iso_blog_video_embed_hosts` filter (see [Hooks](#hooks)).

## Related features

These are not shortcodes, but they react to how a post is written.

**"On this page".** When a post has at least **two `<h2>` headings**, a contents box listing them appears at the top of the post, and each heading gets an anchor. Use `<h2>` for the main sections and `<h3>` below them. No shortcode prints an `<h2>` (step titles, FAQ questions and gallery titles use other elements), so shortcodes never add entries. Change the minimum with the `iso_blog_toc_minimum_headings` filter.

**Reading time.** The minutes shown on cards and in the post header count the words of the post body at 200 words per minute. Text inside shortcodes is not counted, so a post that is mostly code or tables reads as shorter than it looks. Change the speed with the `iso_blog_words_per_minute` filter.

**Page breaks.** `<!--nextpage-->` splits a long post into pages with numbered page links under the body.

## Reference

### Icon names

`[button icon="…"]` accepts any icon from the theme's built-in set (`iso_blog_icons()` in `inc/icons.php`). An unknown name prints no icon.

| Group | Icons |
|---|---|
| Actions | `download`, `paper-plane`, `envelope`, `link`, `magnifying-glass`, `rotate`, `expand`, `compress`, `play`, `pause` |
| Arrows | `arrow-right`, `arrow-left`, `arrow-up`, `chevron-left`, `chevron-right`, `arrow-pointer` |
| Files | `file`, `file-lines`, `file-zipper`, `file-pdf`, `file-image`, `file-audio`, `file-video`, `file-code`, `images` |
| Status | `circle-info`, `circle-check`, `circle-xmark`, `square-check`, `triangle-exclamation`, `star`, `fire` |
| Topics | `cube`, `layer-group`, `code`, `palette`, `font`, `table-cells`, `pen-nib`, `lightbulb`, `book`, `flask`, `rocket`, `puzzle-piece`, `graduation-cap`, `chart-line`, `chart-simple`, `gamepad`, `camera`, `music`, `heart`, `globe`, `bolt`, `wind` |
| Brands and site | `github`, `bluesky`, `linkedin-in`, `rss`, `house`, `user`, `calendar`, `clock`, `tag`, `tags`, `folder`, `folder-open`, `comment`, `comment-regular`, `at`, `box-archive`, `bars`, `xmark` |
