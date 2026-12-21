# The two SCSS inheritance settings: keep or remove

Status: decided by the owner on 2026-12-21: remove both. Done in 2026100713 (branch `fix/pagebackground-once`, over main
at 26440063, Boost Union 2026100515), as listed under "Removal" below.

## What the settings do

`theme_dimensions/prescssinheritance` and `theme_dimensions/extrascssinheritance` (General settings, "Inheritance"
heading) come unchanged from the Boost Union Child boilerplate. "Inherit" (the default) leaves Boost Union's pre and
extra SCSS to core, which calls every parent's callback with this theme's config. "Duplicate" also calls Boost Union's
callbacks again from this theme's callbacks, with Boost Union's own config. The boilerplate added this as a safety
valve in case Boost Union one day read `$theme->settings` in those callbacks: under core's call it would then read this
theme's settings, which are empty.

## What was measured (m503b, 2026-12-21)

- Boost Union's pre and extra SCSS are byte-identical whether core hands them the Dimensions config or the Boost Union
  config, with and without a flavour. Boost Union 5.3's helpers take `$theme` but none reads it: they read
  `get_config('theme_boost_union', ...)`. "Duplicate" therefore only repeats code that is already in the sheet.
- The repeat is not harmless: the page background image was printed twice (site theme Dimensions) or not at all (site
  theme Boost Union, Dimensions as a course or category theme). The fix on `fix/pagebackground-once` (2026100713)
  makes it print once in all four cases. That took a special case for "Duplicate": its copy has to leave out Boost
  core's part. The setting is now code whose only job is to undo itself.
- Under "Duplicate" everything else Boost Union prints after Boost core's part (navbar, link markers, activity icon
  purposes, login and background position, flavour rules) is still in the sheet twice. That costs compile time and
  sheet size and changes nothing on the page.

## Recommendation

Remove both settings. They guard against a Boost Union change that has not happened, and a guard you can't see working
is worse than none: an administrator who switches to "Duplicate" because "a Boost Union feature seems not to work"
gets a bigger sheet and no fix. If Boost Union ever does read `$theme->settings` in a callback, the place to fix that is
this theme's callback, for that one value, with a test, not a site-wide switch that repeats everything.

The alternative is to keep them. Then the fix stays as it is (the copy leaves out Boost core's part). The help texts
merged in #287 already say what was measured: `inheritanceoptionsexplanation` tells an administrator to choose
"Duplicate" only if a Boost Union setting has no effect, because "otherwise it only repeats the same code".

## Removal (done in 2026100713)

One pull request, tier 3 (an upgrade step):

1. `db/upgrade.php`: a step that runs `unset_config('prescssinheritance', 'theme_dimensions')` and
   `unset_config('extrascssinheritance', 'theme_dimensions')`, then `upgrade_plugin_savepoint()`. The upgrade purges
   theme caches already, so a site on "Duplicate" gets the lighter sheet on its next compile.
2. `settings.php`: remove the "Inheritance" heading, the options array and the two selects. Each select's
   description is its `_desc` string joined to `inheritanceoptionsexplanation` with `"\n\n"` (#287), so nothing else
   on the page reads that string. The General settings tab keeps its Look and Guest account sections.
3. `lib.php`: remove the two `THEME_DIMENSIONS_SETTING_INHERITANCE_*` constants and the two "Duplicate" branches. The
   extra SCSS keeps `pagebackground::extra_scss()`. `pagebackground::without_boost_core_part()` goes, and so do its
   test and its four mutation gates (`pagebackground_copy_*`). The four-case test becomes two cases (site theme
   Dimensions / Boost Union). `scss_inheritance_test` holds the fact the removal rests on and the upgrade step.
4. Lang, `en` and `pt_br` in lockstep: remove `inheritanceheading`, `inheritanceinherit`, `inheritanceduplicate`,
   `prescssinheritancesetting`, `extrascssinheritancesetting`, and the three #287 rewrote (d783b709):
   `prescssinheritancesetting_desc` ("How Boost Union's pre SCSS, the variables its settings generate such as the
   brand colour, reaches this theme's stylesheet..."), `extrascssinheritancesetting_desc` (the same for the extra SCSS,
   naming the login page background and "Raw SCSS") and `inheritanceoptionsexplanation` (the `alert-info` block:
   "Choose **Duplicate** only if a Boost Union setting has no effect in this theme..."). Eight keys per language.
5. `README.md`: the General settings row (line ~837) and the Credits paragraph (line ~978), which says the inheritance
   settings come from the boilerplate.
6. Settings transfer: an export made before the removal still carries the two keys. On import they are not settings of
   the site any more, so the plan lists them as unknown and does not apply them
   (`applier_test::test_a_core_setting_is_not_written` carries one of them).
7. `CHANGELOG.md`: say that the two settings are gone and why.

What a cold node and a fresh cron do: nothing new. The sheet is still built from shared config and revisions, and
`unset_config()` runs once, in the upgrade.
