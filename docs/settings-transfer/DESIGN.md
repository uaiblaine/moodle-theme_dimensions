# Settings transfer: export and import the theme's configuration

Design record for "Export and import settings" (Site administration > Appearance > Boost Union >
Dimensions: export and import). It moves the configuration of `theme_dimensions` and of its parent
`theme_boost_union` from one Moodle 5.3 site to another, or back to an earlier state of the same site.

## Why not the alternatives

- **Space 5's "Magic Admin Tool"** (rosea.io, `addons/magictools/magicadmintool.js`) is a browser
  script that reads the fields of the settings form on screen into a JSON file and writes them back
  into the form. It exports what the form shows (unsaved edits included), only the page that is
  open, keyed by the form field name; a multi-select keeps its first value; files are left out; an
  unknown key or a value outside the options is skipped with a console line; there is no preview and
  no undo; the import put file HTML into the page with `innerHTML` (an Atto branch, dead on 5.3).
  Nothing of it is reused.
- **Core's admin presets** (`admin/presets`, `core_adminpresets\manager`) export every setting of the
  site and the enabled state of every plugin; they carry a stored file setting as its path without
  the file, and do not know Boost Union's tables. Two of their ideas are kept: a preview of what an
  import changes, and an undo made from the values the import replaced.

## The rule: an import is a save of the settings pages

An imported value reaches the database through the path core uses when an administrator saves a
settings page, never through `set_config()` or `insert_record()` of what the file says.
`classes/local/settingstransfer/applier.php` mirrors `admin_write_settings()` (`lib/adminlib.php`):
it builds the `s_<plugin>_<name>` data of the plan, asks `admin_find_write_settings()` for the
settings (which skips every category and page whose `check_access()` refuses the current user), and
for each one calls `get_setting()`, `write_setting()`, `write_setting_flags()` and
`post_write_settings()` (the updated callbacks: theme cache resets, flavour rebuilds), then calls
`theme_reset_all_caches()` once and reloads the admin tree. It differs from core in three recorded
ways: it keeps the error of each setting; after the write it reads the value back, because a select
setting's `write_setting()` answers success while ignoring a value outside its choices
(`admin/classes/setting/setting/configselect.php` `write_setting()`) and a setting may store another
spelling than the file's (the colour picker adds `#`), and reports such a setting as "not applied";
and it does not call `write_setting_flags()`. The file carries no flags (advanced, locked, Boost
Union's course override, stored as `<name>_<flag>`): core's method reads every enabled flag as
unticked from a request that posts none, and a setting's flags are private, so they cannot be
exported generically. In phase 1 the flags stay as the importing site has them (decided while
implementing phase 1; a later phase may carry them).

The stored value is turned back into what the setting's own form posts
(`catalogue::form_value()`): a multi-select posts a list, a set of check boxes one entry per ticked
key, a duration a number and a unit of one second; every other class posts the stored string. The
round-trip test enumerates the tree, so a class whose own stored value does not go back through its
`write_setting()` unchanged reddens it.

## Scope by phase

| Phase | What moves | File |
|---|---|---|
| 1 | Every setting of `theme_dimensions` and `theme_boost_union` that the admin tree holds, except stored file settings, headings and descriptions | `.json` |
| 2 | Phase 1 plus the files of the stored file settings | `.zip` (`manifest.json` + `files/`) when any of those settings holds a file, `.json` otherwise |
| 3 | Phase 2 plus Boost Union's flavours, smart menus, menu items and snippets, and the category branding of `theme_dimensions_cat`, matched by natural keys | `.zip` |

The setting allowlist is the admin tree: a setting is exported and importable only when an
`admin_setting` with that plugin and name sits on a page of the `theme_boost_union` category (the
Dimensions page included) and its class is not a heading, a description, an empty setting or a
password. A key of the file that names anything else (another component, a core setting, an internal
config key such as a revision counter) is reported as "not a setting of this site" and never
written.

## The file

```json
{
  "format": "theme_dimensions_settingstransfer",
  "formatversion": 1,
  "exported": "2026-12-02T18:00:00+00:00",
  "source": {"release": "5.3.1+ (Build: 20261117)", "branch": "503"},
  "components": {
    "theme_dimensions": {"version": 2026100660, "settings": {"name": "value"}},
    "theme_boost_union": {"version": 2026100500, "settings": {"name": "value"}}
  },
  "files": {},
  "records": {}
}
```

Values are the stored strings (`config_read()`, what `get_setting()` reads before a class reshapes
it), never the form's rendering. A setting with nothing stored is left out of an export. The source site's
address is not written (the file may travel). `files` (phase 2) maps a stored file setting to the
list of its entries in the zip (an empty list: the setting holds no file, and an import empties it);
a stored file setting is never among `settings`, where its key is an invalid row. `records` (phase 3)
carries the table rows: `{"<table>": [record, ...]}`, a record a map of its fields whose `files`, when
present, maps each file area to its entries (`files/records/<table>/<n>/<area>/<k>` in the zip). A
reader refuses a file whose `format` differs, whose `formatversion` is newer than it knows, that is not
valid JSON, or that is larger than the caps below, that names more than 5000 settings, whose `records`
is not a map of lists of maps or is over its caps, or that lists a file in `files` or in a record
without being a zip's manifest; a component of a different version is imported with a warning on the
preview. A value that is not a string is an invalid row.

## The page and its flow

One entry script, `settingstransfer.php`, an `admin_externalpage` (`theme_dimensions_settingstransfer`)
in the `theme_boost_union` category with `theme/boost_union:configure` as its capability, like every
Boost Union and Dimensions settings page. Core builds the theme settings, and with them Boost Union's
category and this page, only for a holder of `moodle/site:config`, `moodle/my:configsyspages` or
`moodle/tag:manage` (`admin/settings/appearance.php`), so a delegate who reaches Boost Union's pages (a
manager, who holds the last two) reaches this one, and a holder of `theme/boost_union:configure` alone
reaches neither. Three blocks:

1. **Export.** A form (POST, sesskey in the body): which components, and (phase 2) whether to include files.
   The answer is a download built in memory and sent with `send_file(..., 0, 0, true)`, named
   `theme-dimensions-settings-<YYYYMMDD-HHMM>.json` (or `.zip`). Only settings on pages the user can
   open are written.
2. **Import.** A form with a file picker (`.json`, `.zip`; one file; size cap). Submitting it shows
   the preview on the same script, keyed by the draft item id of the upload; nothing is written.
3. **Earlier states.** The undo snapshots (below): date, who applied the import that replaced them
   (taken from the event log, not from the file; "Unknown" when no log store the site reads holds
   the event), size, download (a POST form with sesskey, never a link carrying the key), and
   "Restore", a GET link (`?restore=<itemid>`) to the same read-only preview with the snapshot as
   the source.

**Preview.** One row per setting of the file, grouped by component and page: the setting's visible
name and key, the current value, the new value, a status, and a tick box (ticked for "changes"):

- changes / unchanged;
- not a setting of this site (unknown key, or a component that is not installed);
- not allowed for you (its page refuses you);
- invalid (outside the choices of a select or multi-select; an error from the setting's own
  `validate()` where it has one);
- code: an HTML editor, a text area or an SCSS setting. These are written as they are, and reach
  every page of the site; the preview says so beside them. Code is a mark on the row beside its
  status, not a status of its own: a code setting that changes is ticked like any other.

"Invalid" is judged before any write where the setting exposes its rule: choices of a select, a
multi-select and a set of check boxes, the two values of a check box, a whole number for a duration
and Boost Union's date and time, the value cap, and the public `validate()` of the text family (text,
text area, HTML editor, SCSS, Boost Union's URL). A setting whose validation is not public (the colour
picker) is judged by its write and the read back.

Long values (SCSS, HTML) are shown in a collapsed `<pre>` through `s()`; nothing of the file is ever
rendered as HTML.

**Apply.** POST with sesskey, the draft item id (or the snapshot's item id for a restore) and the
ticked keys. The applier itself requires the sesskey and the capability, so the entry script is not
the only holder of either. The server parses the same draft file again, builds the plan again, and
applies the intersection of the ticked keys and the plan's "changes" rows: the ticks select, they
never add a key or a value. The results page, printed in the answer to the POST, lists every ticked
key: what was applied, what was not and why. With nothing to apply, no snapshot is taken and no event
is fired.

## Undo

Before an import writes anything, the applier exports the current values of exactly the settings
the plan will change (and, from phase 2, their files; from phase 3, the rows it will replace) into a
snapshot: a stored file in the system context, component `theme_dimensions`, file area
`settingssnapshot`, item id = the snapshot's time (the next free item id when two imports fall in
the same second), `userid` null, named `theme-dimensions-settings-snapshot-<YYYYMMDD-HHMM>.json`
(`.zip` when it keeps files, phase 2). The
newest ten are kept; the applier deletes older ones after writing a new one, under the lock. A setting
with nothing stored before the import is kept as `null`, which a restore shows as invalid ("no value"):
an import cannot unset a setting. Restoring a snapshot is an import of it, through
the same preview and rule, and takes a snapshot of its own. The snapshot holds the site's own values
only; who applied the import is the `settings_imported` event's `userid`. The event's object is the
snapshot's row of `files` (`objecttable` `files`, `objectid` its id); `other` holds the counts applied
and not applied and the source (`draft` or `snapshot`).

## Cluster

- Shared: the draft upload and the snapshots (`filedir`), the settings (`config_plugins`), the theme
  revision (`theme_reset_all_caches()` bumps `themerev`, read by every node).
- Node-local: nothing. The export is built per request; no file is written under `dirroot` or
  `localcachedir`.
- One import at a time for the site: a core lock (`theme_dimensions_settingstransfer`, 10 s wait),
  taken before the snapshot and released after the cache reset. A second import waiting past the
  timeout is refused with "another import is running" and writes nothing.
- A cold node or a fresh cron needs nothing from this feature.

## Caps

JSON 5 MB and 5000 settings; zip 100 MB, 500 entries, each entry 20 MB, the sum of uncompressed sizes 200 MB; a value
1 MB. Above a cap the file is refused before parsing or extracting. Records (phase 3): 10 tables, 500 records per
table, 200 items per smart menu and 2000 items in all (`format::MAX_TABLES`, `MAX_RECORDS`, `MAX_MENU_ITEMS`,
`MAX_ITEMS`); the entries of records count towards the 500 entries. Above any of them the whole file is refused
("too many records") before a row is judged.

**An export refuses above the caps an import reads**, with the import's own reason: its files by
`exporter::check_caps()` (500 entries, 20 MB a file, 200 MB in all), its document by the import's own reader
(`exporter::check_document()` runs `format::parse()` over it: the JSON's size, the settings, tables, records, items
and entries), and a written zip above 100 MB (`exporter::zip()`). A value over 1 MB is not a cap of the file but an
invalid row of the import, so the export writes it and the import's preview says so.

## Phase 2: files

A stored file setting (`admin_setting_configstoredfile` and Boost Union's
`admin_setting_configstoredfilealwayscallback`) moves by its files, never by its stored value (the
path of its area's first file, which its own write derives). Its area (context, component, file area,
item id) and options (`accepted_types`, `maxfiles`, `maxbytes`, `subdirs`) are core's protected
members, read through reflection on core's class (`filesetting::area()`). The uploaded snippets of
Boost Union are the file setting `theme_boost_union/uploadedsnippets` and move this way.

**Export.** Every allowed file setting with a stored value is listed in `files` with its area's files
(`get_area_files()`, folders left out, in core's order), each as an entry: `path`, `filepath`,
`filename`, `mimetype`, `sha1` (the content hash) and `size`. The entry's name in the zip is
`files/<component>/<setting>/<n>`: it holds nothing of the file's own name, so it is the same ASCII
spelling in every zip tool. When no listed setting holds a file the export is the JSON alone (the file
settings listed with empty lists); otherwise a zip of `manifest.json` and the entries, built with core's
zip packer in the request's temporary directory and sent as a download. An export over the caps an
import reads is refused rather than written (section "Caps").

**Reading a file** (`package`). Whether an upload is a zip is decided by its first bytes (a local file
header), never by its name; a zip is refused above 100 MB, a JSON file above 5 MB. A zip is copied out
of the file storage into the request's temporary directory so `ZipArchive` can open it (removed when the
request ends with it), and is never extracted:

- before the manifest is read: more than 500 entries, or more than 200 MB of uncompressed entries by
  the zip's own directory, refuses the file; so does a zip without `manifest.json` or one larger than
  5 MB;
- every entry the manifest lists must have a name under `files/` with no `..`, no leading `/`, no
  backslash and no NUL, at most 255 bytes: one unsafe name refuses the whole file, before any entry is
  read (a crafted manifest is not partly honoured);
- entries the manifest does not list are never read; the preview names them;
- an entry is read only when listed, no further than 20 MB, and is handed out only when its bytes match
  the manifest's `size` and `sha1`; a missing or mismatched entry makes its setting's row invalid, and
  the other rows stand.

**Rows.** A file setting's row lists the site's files and the file's by name and size, each of the
file's marked by whether its bytes matched the manifest; a file's content is never shown. The row is
invalid when an entry does not match, when there are more files than `maxfiles`, when a file is larger
than `maxbytes`, when a file name is not one `PARAM_FILE` keeps, a folder not one `PARAM_PATH` keeps or
not `/` where the setting takes no folders, when two entries name the same file, or when a file's type
is not in `accepted_types` (`core_form\filetypes_util::is_allowed_file_type()`, by the file name, as the
file picker checks it). It changes when the folder, name and content hash of its files differ from the
area's, compared as sorted lists.

**Apply.** Under the lock, each ticked file row that changes is written as its settings page writes
it: its entries are read from the zip again (and checked against the manifest again) into a new draft
area of the importing user (`file_get_unused_draft_itemid()`, its root folder created so core's write
finds it), the setting's own `write_setting()` is handed that draft's item id (core's
`file_save_draft_area_files()` replaces the area with the setting's options and writes the first path),
and `post_write_settings()` runs its callback (always, for Boost Union's subclass). The draft is removed
after the write. The read back compares the area with the file's entries.

**Undo.** The snapshot holds the replaced files: with any, it is a zip of the snapshot's document as
its manifest and the files (`theme-dimensions-settings-snapshot-<YYYYMMDD-HHMM>.zip`, core's zip packer
straight into the snapshot area); a file setting that held no file is listed with an empty list in a
JSON snapshot. A restore is an import of it, through the same reader. A snapshot is not capped when it
is written, so a restore of one above the caps (an area of more than 500 files or 200 MB) is refused;
it can still be downloaded.

## Phase 3: Boost Union's tables and the category branding

`records` carries, per table, rows with their source ids replaced by natural keys:

| Table | Natural key | Written through | Ids remapped |
|---|---|---|---|
| `theme_boost_union_flavours` | `title` (first match by `sort`) | A mirror of `flavours/edit.php`'s create and edit branches (Boost Union has no API): row, the four `flavours_look_*` areas from a draft, the file names read back with `\theme_boost_union\flavours\flavours::get_filename()`, `theme_reset_all_caches()`, `\core_cache\helper::purge_by_event('theme_boost_union_flavours_created'/'_edited')` | `applytocohorts_ids` by cohort `idnumber`; `applytocategories_ids` by category `idnumber`, else name path |
| `theme_boost_union_menus` | `title` + `location` | `\theme_boost_union\smartmenu\smartmenu::manage_instance()` | `roles` by role `shortname`; `cohorts` by cohort `idnumber` |
| `theme_boost_union_menuitems` | the menu, as a unit | the menu's items deleted (`smartmenu_item::delete_menuitem()`) and recreated in ascending `sortorder` with `smartmenu_item::manage_instance()`, the `duplicate()` pattern | `menu`; `category` by category key; `enrolmentrole`, `roles` by role `shortname`; `cohorts` by cohort `idnumber`; `displayfieldcustomfield*` by course custom field `shortname` |
| `theme_boost_union_snippets` | `source` + `name` | `snippets::add_builtin_snippets()` first, then `enabled` and `sortorder` set as `snippets/overview.php` does, then `theme_reset_all_caches()` | none |
| `theme_dimensions_cat` | the category's `idnumber`, else its name path | `branding::save()` (validation, files from drafts, cache purge, event), the category found with `categoryhero::editable_category()` | `categoryid`; files `categoryhero`, `categorycover`, `categorycovervideo`, `categorybadge1..3` |

Left out, with the reason recorded on the export page: `theme_boost_union_course` (per course, keyed
by course id, carried by core's course backup and restore through Boost Union's backup plugin);
`categoryogimage` (derived from the hero); `usermodified`, `timecreated`, `timemodified`, `sort`,
`sortorder` of menus (site-local; a created row takes the next position).

**A restriction that cannot be mapped fails closed.** Boost Union shows a smart menu or item whose
role or cohort rule is empty to everybody (`remove_deleted_condition_menu()` is that path for a
deleted cohort). So when any id of a `roles` or `cohorts` rule of a menu or item has no match on this
site, the row is written with `visible = 0` and the preview says which key was missing; the other
mapped ids are kept. A flavour whose category or cohort list loses every id applies to nothing
(Boost Union's `if (!empty($categoryids))`), which is closed already; the preview says so. A menu item
whose `category` list loses ids keeps the rest, reported.

**Mode.** Rows of the file are created or updated by their key; rows of this site that the file does
not hold are kept. The undo snapshot of a table holds every row of that table as it was (with its
files), and restoring it replaces the table's rows with the snapshot's: rows the import created are
deleted through the same API (`delete_menu()`, the flavour delete branch mirror, `branding::delete()`).

**Who.** Flavours, smart menus and snippets: `theme/boost_union:configure` in the system context,
asked again by the importer (the capability of their pages). Category branding: per row,
`categoryhero::editable_category()` (`moodle/category:manage` in that category), the editor's own
rule; a category the user may not manage is a row "not allowed for you".

**Decisions taken while building phase 3** (where this section was silent; each the narrower choice):

- **A menu's items travel inside it** (`items`, in order) and are recreated only when they differ from the
  site's; an unchanged menu keeps its item ids. An item has no key of its own, so "the menu, as a unit" is the key.
- **An item's address is held to a stricter rule than Boost Union's form.** The form refuses three script schemes and
  takes any other text; the import takes a relative address or one of `http`, `https`, `mailto` and `tel`, with nothing
  in it that leaves an attribute, and refuses `{coursefullname}`, `{courseshortname}`, `{userfullname}` and
  `{userusername}` before the first `?` or `#`, whatever the item's type: Boost Union puts the name into the address
  unencoded, after every check. Any other brace there is refused too, so a placeholder Boost Union adds fails closed. In the query and the fragment, Boost Union's documented use, they are taken, and the
  placeholders of the site's own values (ids, `{courseurl}`, `{pageurl}`, `{pagepath}`, `{editingtoggle}`, `{sesskey}`)
  anywhere. A menu the site already runs with such an address is still exported and kept in a snapshot:
  - imported, on this site or another, that menu is one invalid row (its reason names `items`) and nothing of it is
    written, its other items included; the file's other menus and records are written as usual;
  - restored, it is put back, the address included: this one rule stands down for a snapshot, which holds what the site
    was running, and the drawer and the profile layer judge the address again when they print it. The scheme, the
    attribute characters and every other rule of the vocabulary hold on a restore too.
  Moving the placeholder to the query of the address in Boost Union's form, before the export, lets the menu be
  imported.
- **Only a snapshot removes rows.** A row of this site that the file does not hold becomes a "removed by the
  restore" row only when the source is a snapshot (`source::SNAPSHOT`, a file this site wrote), never on a flag in
  the file: an uploaded file creates and updates, whatever it carries. Snippets are never removed (a snippet row is
  Boost Union's catalogue of a file on disk or of the uploaded snippets setting).
- **A key matches exactly one row or none.** A cohort idnumber two cohorts share, a name path one level of which
  two categories share, an empty idnumber: not found. A record whose own key is not found (a snippet the site lacks,
  a category not found) is "not mappable" and never written; a record naming the same row as an earlier record of the
  file is invalid. Two rows of this site with one key: the first (by `sort`/`sortorder`) is the one matched,
  exported and restored; the other is never touched.
- **Fail closed, extended to the item's course filters.** An item whose `category` or `enrolmentrole` filter loses
  every key, or whose custom field filter names a field this site lacks with a value, is written hidden (an empty
  filter lists every course); a partial loss keeps the rest and is reported. A display custom field not found is
  written empty and reported.
- **Snippets match rows the site holds.** The applier runs `snippets::add_builtin_snippets()` under the lock before
  it rebuilds the plan, when the file carries snippet records (Boost Union's own idempotent catalogue sync, as its
  install and upgrade run it); the preview does not. An uploaded snippet's row exists only once the uploaded snippets
  setting holds its file, so a file bringing both needs a second import (the preview says the row is not mappable).
  The file's `sortorder` is applied as an order among the snippets the file names, which take the positions they
  hold now, so the snippets it does not name keep theirs; ticking only some of a reordered set can leave two snippets
  on one position, as Boost Union's own drag tolerates.
- **Files.** A record's `files` key replaces the areas it lists, an empty list emptying one; an area the record
  does not list is left as it is. Each entry is read and checked against the manifest at plan time, then against the
  area's options (the editor's file manager options: types, count, size) and, for a cover video, its first bytes
  (`branding::video_type_of_header()`, the editor's check).
- **Branding is the editor's, row by row.** It is exported only for the categories the user may edit; a row of a
  category the user may not edit is "not allowed for you" and shows nothing of the row, not even its name. The
  undo snapshot holds every branding row of the site, so downloading a snapshot asks `moodle/category:manage` in every
  category whose branding it holds (`snapshots::require_download()`; the system context for a category no longer
  found).
- **The snapshot must read back as an import.** It is parsed with the import's own reader and checked against the
  export's caps before anything is written; a snapshot over a cap refuses the import ("could not be kept for undo").
  Until phase 3 a snapshot was not capped when written; it is now, for settings and records alike.
- **Write errors.** Boost Union's API runs its own delegated transactions. A record whose write throws is "not
  applied" when no transaction is left open; a throw with a transaction still open is rethrown, so nothing commits
  half. Boost Union's success notifications are dropped (the results page is the outcome) and earlier ones put back.
- **Read back** compares the stored shape of the matched row and the signature of its listed areas with what was
  written, as the settings do.
- **A field the file leaves out or null takes the value Boost Union's own save would store**: a menu's or item's
  type, mode, visibility and viewports (an item is shown on every device), the starred courses, an empty description
  in HTML; an item that is not a mail item stores no mail fields. Otherwise the write would store something else and
  read back as not applied.
- **A cohort or category needs a key to travel.** A cohort without an idnumber exports as an empty key, which no
  site matches: a menu restricted by it imports hidden, and so does a restore of a snapshot holding it. The preview
  says so on the row.

**Doors (answer 4, phase 3).** Boost Union's `flavours/edit.php`, `smartmenus/edit.php`,
`smartmenus/items.php`, `snippets/overview.php`; Dimensions' `categoryhero.php`; core's category
deletion (observer deletes the branding row). The importer calls the same API for menus, items and
branding; for flavours and snippets, where Boost Union keeps the write inline in its pages, the
importer's mirror names the page and lines it copies, and a test compares the stored row with the
one Boost Union's form path writes for the same data.

## The image report

The export block of `settingstransfer.php` lists, above the export button, the images the export would carry that need
work, so an administrator fixes them before exporting. It informs and never blocks; nothing is converted or resized.

- **Population**: `exporter::enumerate()`, the one enumeration `exporter::build()` packs from, for both themes (the
  form's default): the settings' stored files, the flavours' images and the category branding's files. A category's
  branding is in it only for a user who may edit that category, as in the export. Counted are the images (an
  `image/*` type) and any other file above the entry cap; the count line says how many of them need attention, and
  the same line is the empty state when none does.
- **Rules** (`imagereport`'s constants; each fires one byte or pixel above its limit, never at it):

  | Rule | Fires |
  |---|---|
  | Entry cap, any file | above 20 MB: "will not be exported" (the export is refused while it is there) |
  | Raster (JPEG, PNG, GIF, WebP) | above 1 MB; longest side above 2560 px |
  | SVG | above 200 KB; no pixel rule |
  | BMP, TIFF | always: a format browsers receive uncompressed |
  | Favicon (Boost Union's setting, a flavour's) | above 100 KB; a side above 512 px; not square |
  | Logo and compact logo (Boost Union's, its dark mode logos, a flavour's) | above 300 KB; longest side above 1024 px |

  A role's byte limit replaces its format's, the smaller where both apply (an SVG logo: 200 KB); its pixel limit
  replaces 2560. The roles are a map of known areas (`imagereport::ROLES`); any other area is "other".
- **Cost**: computed when the export page renders, never on another page; pixel sizes (`get_imageinfo()`) are read
  only for raster files under the entry cap.
- **Row**: what it is (the setting's label and its page and tab; the flavour's title or the category's name path,
  with the table and the area's label from its editor), the file name, format, size, pixel size of a raster file, the
  problems (a status label and a sentence with the target), the page where it is changed (`admin/settings.php` with
  its section and the tab as the anchor; the flavour's edit page; the category's appearance editor) and the image on
  its own pluginfile route, in a new tab. A branding area that holds several files (the hero) is served by its route
  for the file the category draws only.

## Security design

1. **Who may call it, and from where?** Effect: change any setting of the two themes, create, change and (restore
   only) delete Boost Union's flavours, smart menus and items, set its snippets on and off and their order, and set
   the branding of categories. A user with `theme/boost_union:configure` in the system context (an
   administrator always), through `settingstransfer.php` only. No web service, no AJAX action, no
   `pluginfile` serving of snapshots (downloads go through the same script with sesskey). Per setting,
   the page that holds it must answer `check_access()` for the user (`admin_find_write_settings()`),
   the same rule as saving that page; a delegate never writes a setting on a page `moodle/site:config`
   guards. Per record: `theme/boost_union:configure` in the system context for Boost Union's tables (their pages'
   capability), asked again by the table's `allowed()`; `moodle/category:manage` in the category for its branding
   (`categoryhero::editable_category()`), for the export, the preview, the write, a removal and the download of a
   snapshot holding it. No role other than these reaches any of it; a lapsed enrolment does not apply (system and
   category contexts only).
2. **Which object decides the context?** The system context, fixed by the entry script; nothing
   posted names a context. The setting is found by its `s_<plugin>_<name>` in the admin tree. A record's row is
   found by its natural key on this site (never an id of the file); a branding row's context is the category the key
   resolves to.
3. **Which facts does the decision read?** Whether the user may save the page that holds the setting,
   read from the live admin tree at apply time, and the content of the uploaded draft file read again
   at apply time; never the preview's rendering or a posted value. For records: the rows of the tables read under
   the lock, the keys mapped then, and whether the source is a snapshot (`source::kind()`, the server's own file
   area), never a flag of the file, for removals.
4. **Which other doors reach the same effect?** The settings pages themselves (core's
   `admin_write_settings()`), which this mirrors; `admin/cli/cfg.php` (CLI, site administrator);
   core's admin presets (site administrator). The plugin adds one door and it calls core's own
   finder. Phase 3 rows: Boost Union's flavour, smart menu and snippet pages and Dimensions' category branding
   form; the importer calls their persistence code (listed in the phase 3 section): `smartmenu::manage_instance()`,
   `smartmenu_item::manage_instance()`, `delete_menu()`, `branding::save()` with the editor's own rule function, and
   mirrors of the inline writes of `flavours/edit.php` and `snippets/overview.php`. The snapshot download is a door
   to the branding rows too, and asks the editor's rule for each. The image report reads the export's own
   enumeration (`exporter::enumerate()`), so it shows what the export would carry and nothing else; it writes
   nothing and serves nothing: its image links are the areas' own pluginfile routes, with their own checks.
5. **What may the client post, and which fields are stored?** The file: only keys that resolve to an
   allowlisted `admin_setting`, each written by that setting's own `write_setting()`. The apply form:
   the draft item id (must be one of the user's own drafts, read with `file_get_drafarea_files()` for
   `$USER`), and a list of keys intersected with the plan. Caps above bound the count. A record keeps only the
   fields of its table's allowlist, each typed and bounded (`table::clean()`); ids, sort positions, file name columns,
   `usermodified` and times are computed here, never taken from the file. Ids lists are mapped from keys; the stored
   shape is built field by field and handed to the table's API, never to `insert_record()` of the file.
   A cohort or category list may also hold the opaque token `{"hidden": true}`, which the export writes in place of a
   key the exporting user could not see (answer 9); it maps to nothing, so the restriction fails closed.
6. **What does the interface do, in order?** Upload (draft) → preview (GET of the script with the
   draft id; read-only) → apply (POST, sesskey) → results. Apply re-parses the draft; an apply with
   a draft the user does not own, or with no draft, is refused; applying twice applies what still
   differs.
7. **What is created, and what removes it?** Snapshot files (pruned to ten by the applier; removed
   with the component on uninstall by core); the uploaded draft (core's draft cleanup); one event per
   import. Phase 2: files in the settings' own file areas, replaced through `write_setting()` with a
   draft item id, which deletes the old file as the settings page does. Phase 3: flavours, menus and items, and
   branding rows with their files, each removed by the same code its page deletes with (a restore, Boost Union's
   pages, the category's deletion observer); the drafts the writes use are deleted after each write.
8. **Where does a refusal happen?** Before the lock: capability, sesskey, draft ownership, format,
   caps. Under the lock and before any write: the plan is rebuilt and the snapshot written; a
   failure to write the snapshot refuses the whole import. Per-setting refusals (not allowed,
   invalid) are rows of the plan and are not written. No delegated transaction: each setting is
   written by core as on the settings page. Every record's refusal (invalid, not mappable, not allowed, a file that
   does not match) is decided while the plan is rebuilt, before the snapshot and before any write; no rule is asked
   inside a transaction. Each record's whole write (row, items, files) runs in one outer delegated transaction of its
   own, which Boost Union's nested ones join; a flavour builds every file draft before its row is touched. Any
   `\Throwable` rolls that record back whole (and drops a transaction Boost Union left open on core's stack), reports
   it "not applied" with the reason (the exception's own message when it is meant to be read, a fixed sentence for a
   database error) and the import goes on with the next record, to the event, the cache reset and the results page.
   If the importer is ever called inside a caller's transaction the failure is rethrown instead, since that one cannot
   be undone from here. A value outside the vocabulary of Boost Union's forms (a colour that its colour rule refuses,
   a background position, `byadmin`, `type`, `mode`, ...) is refused in `table::clean()`: the record is invalid and
   nothing of it is written.
9. **What leaves the server, to whom, and in which format?** The export file and the snapshots, to
   the same users who may open the settings pages (they hold the same values on screen). The preview
   prints file values with `s()` inside `<pre>` and names through `{{ }}`; the results page likewise.
   HTML and SCSS settings are written as given: their writers already hold `RISK_XSS`
   (`theme/boost_union:configure` declares `RISK_XSS | RISK_CONFIG`), and the preview marks them. A flavour's SCSS
   and footnote are marked as code too. Records are printed as `field: value` lines through a double stash; a row the
   user may not write shows nothing of the row. A snapshot holding branding is downloaded only by a user who may
   edit every category it names. The branding's public description is stored as the editor stores it and formatted
   by its readers (`format_text()` in the category context). The image report, to the same users, prints names,
   labels and file names through a double stash and links built with `core\url`; a category's branding is listed
   only for a user who may edit that category, as the export carries it.
   **A cohort or category key is written only if Boost Union's own forms would have offered it to the exporting user**
   (`cohort_get_all_cohorts()` visibility for cohorts, `make_categories_list()` for categories): any other is written
   as the token `{"hidden": true}` (`mapper::HIDDEN`), which the import cannot map and so writes the menu or item
   hidden, the preview saying "a restriction the exporter could not see". A snapshot keeps real keys, because it is put
   back on this site, so `snapshots::require_download()` refuses it to a user who could not see a key it carries, as it
   does for branding.

## Tests (written before the code)

- Refusals through the entry script and the applier: no capability; a delegate
  (`theme/boost_union:configure` and `moodle/tag:manage`, as a manager, without `moodle/site:config`) against a setting on a page that requires `moodle/site:config` (a
  test fixture page added to the tree); a key of another component (`core`, `forcelogin`); an
  internal key (`theme_boost_union/version`); a select value outside its choices (reported, and the
  stored value unchanged); a posted key not in the plan; a draft of another user; a file over the
  cap; a wrong `format`; a newer `formatversion`. Each asserts the stored values unchanged, beside a
  control that is accepted and changes them.
- Round trip: export on a site with changed values, reset, import, values equal; every setting
  class of both themes is covered by enumerating the admin tree, not by a list.
- Undo: an import writes a snapshot holding the replaced values; restoring it brings them back; the
  eleventh snapshot prunes the oldest.
- Sinks: a value with `<script>` and `&` shown on the preview escaped.
- Lock: a refusing lock factory refuses the import with no write.
- Behat: export downloads a file; import shows the preview and applies a change.
