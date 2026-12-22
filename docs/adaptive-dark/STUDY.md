# Safari's Adaptive Dark Mode, measured, and what the theme's dark mode can take from it

Status: implemented as the setting "Dark palette" (2026100705, `scss/adaptivedark.scss`). Measured on 2026-12-14
with Safari 27.3 on macOS 27.3.

## 1. What the sources say

**The announcement** (webkit.org/blog/18541, 2026-11-03) describes the principle and gives no numbers:

- It acts only on light pages that do not declare `color-scheme: light dark`. A page that declares it is left alone.
- "A color matrix to invert the luminosity of colors while preserving hue".
- Text is held to the WCAG 4.5:1 contrast.
- Light gradients turn dark.
- Most images are left alone. Simple black-and-white logos are inverted, SVG is adjusted when needed and `<canvas>` is never touched.
- The opt-out is `color-scheme: light only` (from 27.3 beta 2).
- JavaScript reads the authored colours, never the adapted ones.

**The public WebKit tree** holds only the hook. `StyleAppleColorFilter.h` includes
`<WebKitAdditions/ColorSchemeAdjustFunction.h>` under `ENABLE(ADAPTIVE_DARK_MODE)`, and WebKitAdditions is Apple's closed
part. The public commits tagged "[Adaptive Dark Mode]" (November and December 2026) are:

- the rename of `AppleNeutralize` to `ColorSchemeAdjust`;
- the form-control rendering colour;
- `-internal-document-text-color`;
- the API test `Tools/TestWebKitAPI/Tests/WebCore/AdaptiveDarkModeTests.mm`.

None of them carries the transformation itself.

**The public ancestor** is Apple's `apple-invert-lightness()`. It is the `-apple-color-filter` that Mail's dark mode has
used since 2018, in `Source/WebCore/style/values/filter-effects/StyleAppleInvertLightnessFunction.cpp` (WebKit
1d3b0f3e). It rotates the HSL hue by 180° and then applies this matrix to sRGB:

```
-0.770  0.059 -0.089  0  1.0
 0.030 -0.741 -0.089  0  1.0
 0.030  0.059 -0.890  0  1.0
```

Measured below, the adaptive mode's **text** colours are this matrix almost exactly. Its **grounds** are darker: the
matrix sends white to `#333333`, and the adaptive mode sends it to `#1f1f1f`.

## 2. Method

The calibration pages are in `calibration/`:

| Page | What it holds |
|---|---|
| `index.html` | 105 cells: a grey ramp, this theme's light tokens as grounds, text and pairs, a 12-hue wheel at three lightness levels, borders, gradients and a shadow |
| `v2.html` | Nine fills on seven grounds: plain, bordered, three shadow depths, tertiary and track |
| `v3.html` | `div`, `<button>` and `<a>` fills, an outline button, an input, and bars from 3 px to 40 px |

**How each page was read:**

1. The page is opened from `file://` in Safari 27.3 with the system in dark appearance and the adaptive mode on.
2. Only that window is captured, with `screencapture -o -l <window id>`.
3. The capture is converted from the display profile to sRGB with `sips -m "sRGB Profile.icc"`.
4. Each cell is sampled as a 7×7 device-pixel average.

**Registration and pipeline check:** a bitmap image of four colours, which the mode leaves alone, gives the
page's origin. It came back as `#ff01ff`, `#808080`, `#0d6cbf` and `#ffd402` against `#ff00ff`, `#808080`, `#0f6cbf` and
`#ffd400`, so a measured value is within 2 units of what Safari painted.

`measured.json` holds every value. `analyse.py` converts them to OKLab and puts them beside the 2018 matrix's
prediction. The scripts still name the scratch paths they ran from.

## 3. The rules, as measured

**R1. A light ground turns dark, keeping its hue.**

- Only light, low-chroma grounds change.
- In OKLab: L_out ≈ 0.239 + 1.1 × (1 − L_in), the hue is kept, and the chroma grows by about 10 to 20 % (so a tint stays
  visibly tinted).
- Examples: `#ffffff` → `#1f1f1f`, `#f8f9fa` → `#232425`, `#e9ecef` → `#2e3032`, `#dee2e6` → `#35393c`,
  `#cfe2f2` → `#2c3d4b`, `#fcefdc` → `#3b301f`, `#fdfbf7` → `#262320`.
- Mid and dark greys (`#8f959e` and below) and every mid or deep saturated colour are left as they are.

**R2. Elevation: a shadow lifts the element and everything inside it.**

- Any `box-shadow`, from the faintest to the deepest, sends a white card to `#2e2e2e` instead of `#1f1f1f`.
- Its contents lift with it: a primary tint goes to `#3c4c5a` instead of `#2c3d4b`, its text to `#cff0ff`, and the
  light form of `#0f6cbf` to `#70c1ff` instead of `#60b3fc`.
- The shadow itself turns darker than the page (`#1b1b1b`).
- This is why the dashboard's cards read lighter than the page.

**R3. Text: the 2018 matrix, a little darker in the mid-tones, then a 4.5:1 floor against the adapted ground.**

- Examples: `#1d2125` → `#dfe2e6`, `#0f6cbf` → `#60b3fc`, `#070093` → `#918bff`, `#062b4c` → `#c0e1fe`,
  `#60451f` → `#e0c8a6`.
- Six inks stop at exactly 4.50 to 4.53:1, which is the floor at work: `#adb5bd`, `#8f959e`, `#4456ff`, `#c91d1d`,
  `#1d1dc9` and `#731dc9`.
- The chroma drops by about 15 %.
- A light text colour, invisible on white, gets the ground mapping (R1).

**R4. A non-interactive coloured fill is kept, with its label.**

- Holds for `#0f6cbf`, `#070093`, `#4456ff`, `#198754`, `#dc3545`, `#6c757d` and `#1d2125`, from 12 px upwards, on every
  ground. White text on them stays white.
- A very light saturated fill (`#ffc107`) is darkened slightly (`#e6b00d`), and its black label is softened to
  `#494949` rather than inverted.

**R5. An interactive fill is inverted: light fill, label in the ground's colour.**

- `<button>` and `<a>` filled `#0f6cbf` become `#70c1ff` with a `#2e2e2e` label, and navy `#070093` becomes `#a09aff`.
  The identical `div` keeps `#0f6cbf` with white text.
- An outline button gets the ground as its fill, with a light edge and a light label (`#70c1ff`).
- This is the dashboard's light-blue "Continuar" buttons: `block_compass` draws them as `btn-primary` `#0f6cbf`.

**R6. A line is a foreground.**

- Borders, and bars up to 6 px, take the text mapping when coloured (`#0f6cbf` → `#60b3fc`, or `#70c1ff` when
  elevated) and the ground mapping when light (`#dee2e6` → `#35393c`).
- From 12 px a bar is a fill (R4).
- This is why the course card's 6 px progress bar turned light blue.

**R7. A gradient maps each stop by its kind.**

- The white stop of white → `#0f6cbf` goes to the ground (`#212324`), and the blue stop to the text form (`#5eadf4`).

**R8. A form field takes the ground.**

- A white input goes to the ground colour, with a subtle edge (`#3d3f41`).
- The search box and the edit-mode switch in the navbar follow from R8 and R1.
- Core's switch, the navbar's active pill and the search field are white in the light mode, so they turn into dark
  controls on the blue bar.

**R9. Images and canvas are left alone.** The registration image is unchanged.

## 4. The same light token: the theme's dark mode today, and Safari's

| Light token | Light | Theme dark today | Safari adaptive |
|---|---|---|---|
| Page ground (`--bs-body-bg` light) | `#f8f9fa` | `#1d2125` | `#232425` |
| Card on the page (white, with shadow) | `#ffffff` | `#1d2125` (`--dimensions-surface`) | `#2e2e2e` |
| Secondary ground | `#e9ecef` | `#343a40` | `#2e3032` |
| Line | `#dee2e6` | `#495057` | `#35393c` |
| Body text | `#1d2125` | `#dee2e6` | `#dfe2e6` |
| Link | `#0f6cbf` | `#6fa7d9` | `#60b3fc` |
| Heading navy | `#070093` | `#a8a6d9` | `#918bff` |
| Primary tint / its ink | `#cfe2f2` / `#062b4c` | `#031626` / `#6fa7d9` | `#2c3d4b` / `#c0e1fe` |
| Success tint / ink | `#d7e4d6` / `#153114` | `#0b180a` / `#86af84` | `#374236` / `#d3ecd1` |
| Warning tint / ink | `#fcefdc` / `#60451f` | `#302310` / `#f6ce95` | `#3b301f` / `#e0c8a6` |
| Danger tint / ink | `#f4d6d2` / `#51140d` | `#280a06` / `#df8379` | `#452b27` / `#f1bbb5` |
| Info tint / ink | `#cce6ea` / `#00343c` | `#001a1e` / `#66b3c0` | `#32494d` / `#ccfbff` |
| Scheduled pill | `#edeefb` / `#050073` | `#1c2350` / `#b9c1ff` | `#232430` / `#a8a4ff` |
| Open pill | `#f0fbe0` / `#1e4500` | `#18330c` / `#a9ee55` | `#2e3820` / `#d8fabd` |
| Neutral pill | `#e9ecef` / `#505050` | `#262b3b` / `#b4bccd` | `#2e3032` / `#b9b9b9` |
| Warm ground | `#fdfbf7` | `#24211d` | `#262320` |

The polish the owner noticed comes from four differences:

1. **Every hue survives.** The theme's dark mode uses Bootstrap's neutral greys whatever the flavour, and its inks are
   lifted by mixing with white (`dark-readable()`), which washes them pastel. Safari inverts the lightness and keeps
   the hue and most of the chroma, so links, headings and accents stay vivid.
2. **Tinted panels stay visible.** Bootstrap's dark `*-bg-subtle` grounds are almost black (`#031626`, `#0b180a`).
   Safari's sit about 0.3 to 0.39 in OKLab L, readable as a tint, with near-white inks of the same hue above 7:1.
3. **Elevation is real.** Shadowed cards are lighter than the page, and the page is lighter than a bordered card.
   The theme's cards and page share `#1d2125`.
4. **Controls invert.** A filled button becomes a light, tinted button with a dark label, and thin bars and lines
   become the light form of their colour.

## 5. Bringing it to the theme

The theme knows what each token is: ground, ink, line, fill or control. So it can apply the rules exactly, where
Safari has to guess them from the page:

- **A deriver in PHP** (`classes/local/adaptivedark.php`) applies R1, R2, R3 and the 4.5:1 / 3:1 floors in OKLab to
  each light token.
- **It runs in the pre-SCSS callback**, so each flavour's compiled sheet gets its own dark palette as plain hex. That
  means every browser, no runtime cost, and a shared compiled sheet on a cluster.
- **R5 and R6 are component rules:** `.btn-primary` and friends, the progress fills and the navbar's controls.
- **A theme setting** chooses "Core" (today) or "Adaptive".
- **`color-scheme: light dark` is declared when colour modes are on.** A Safari user then gets the theme's own dark
  mode, and keeps Safari's when they are off.

**Open questions for the owner:**

- Is "Adaptive" the default, or does it stay opt-in?
- Is the brand fill (the navbar) kept in dark mode, as Safari keeps it?
- Do filled buttons invert (R5), as Safari does?

## 6. As implemented

The derivation needs no OKLab at all, so it is Sass rather than the PHP deriver section 5 proposed: every flavour's brand
colour gets its own dark palette without PHP knowing it.

| Kind | Function | Fit on the measurements (OKLab x100) |
|---|---|---|
| Ground | inversion, then HSL lightness x0.94 - 6 points, saturation x1.6 | mean 0.52, worst 2.9 (#adb5bd) |
| Ink | inversion, each channel x - 0.14x(1 - x), then +1 % lightness until the contrast | mean 0.50, worst 1.35 |
| White surface | the ground of white, darker than the page | #1f1f1f, Safari's #1f1f1f |
| Shadowed layer | its colours + 6 points of lightness, everything on it | card #333535 against #323334, track #3b3f42 against #3d3f42 |
| Small fill | inversion, saturation x1.6, lightness kept | #6ebcff against #70c1ff (button and progress bar) |

The surfaces were checked against the owner's capture of the dashboard in Safari (2026-12-14): the block is #1f1f1f
under a #232425 page, the course cards #323334, the buttons #70c1ff with a #2e2e2e label, the navbar kept at #0d6cbf
with its selected pill #1f1f1f, the edit switch's track #35393c (the palette #33373b) under a light thumb #b3b9bf
(#b4b9bf) and a dark ring. On a MooTube course page (same day): activity icons kept at their light hues
(#0399ad for #0099ad), the subsection #1f1f1f on #232425, a 10 % brand tint #29323b (the palette #26323b, alpha kept),
the notice's warning chip #3b301f with #e0c8a6 (#3b301e, #dec7a6), the search field #2e3032 (#2c3032). Still apart: Compass's "Today" chip, black in Safari (a dark fill kept) and white in
the palette, because it reads the emphasis colour, which also colours text.

The implementation's provisional answers to section 5's questions, for the owner to confirm: "Adaptive" is opt-in (core's
palette stays the default, so no site changes until somebody chooses); under "Adaptive" the brand navbar keeps its colour
and filled primary, success and danger buttons invert.

## Where the palette leaves Safari on purpose: tables (2026-12-22)

R6 maps a light line to a ground (`#dee2e6` to `#33373b`), 1.3:1 on the page. A table's rows are told apart by that line
alone, since the stripe is 5 % of the ink in every palette, and core's dark palette draws it at 1.98:1. Measured on
tool_mureport's report on m503b: row line 1.04 (core 1.19), header on rows 1.04 (core 1.19), text on rows 12.7 (core 8.8).
The owner judged core's tables better to read, so the palette takes core's separation and keeps its own text: lines at 2:1,
the recessed surface at the ground of gray-200 (header 1.24).
