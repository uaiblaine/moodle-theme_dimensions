<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme Dimensions - The report of unoptimised images on the export page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * Which files of an export are images that need work, why, and where each one is changed.
 *
 * The population is exporter::enumerate()'s, the files the export of both themes would carry, so the report and the
 * zip cannot disagree; a category's branding is in it only for a user who may edit that category, as in the export.
 * It informs and never blocks: nothing is converted, resized or refused here. Every rule is a constant of this class
 * (docs/settings-transfer/DESIGN.md, "The image report"); a rule fires one byte or one pixel above its limit, never at
 * it. Pixel sizes are read (stored_file::get_imageinfo()) only for raster files under the export's entry cap.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class imagereport {
    /** @var array The raster formats browsers draw, by MIME type: the byte and pixel rules apply. */
    public const RASTER = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /** @var string The vector format: a byte rule, no pixel rule. */
    public const SVG = 'image/svg+xml';

    /** @var array Formats browsers receive uncompressed, by MIME type. */
    public const UNCOMPRESSED = ['image/bmp', 'image/x-ms-bmp', 'image/tiff'];

    /** @var int The largest raster image without a role, in bytes. */
    public const RASTER_BYTES = 1024 * 1024;

    /** @var int The longest side of a raster image without a role, in pixels: no screen shows more. */
    public const RASTER_SIDE = 2560;

    /** @var int The largest SVG drawing, in bytes. */
    public const SVG_BYTES = 200 * 1024;

    /** @var int The largest favicon, in bytes. */
    public const FAVICON_BYTES = 100 * 1024;

    /** @var int The longest side of a raster favicon, in pixels; it is also square. */
    public const FAVICON_SIDE = 512;

    /** @var int The largest logo, in bytes. */
    public const LOGO_BYTES = 300 * 1024;

    /** @var int The longest side of a raster logo, in pixels. */
    public const LOGO_SIDE = 1024;

    /** @var string A file with no role of its own. */
    public const ROLE_OTHER = 'other';

    /** @var string A favicon. */
    public const ROLE_FAVICON = 'favicon';

    /** @var string A logo or a compact logo. */
    public const ROLE_LOGO = 'logo';

    /**
     * @var array The known areas with a role: a setting by 'component/name', a record's area by 'table/area'. Any
     *      other file's role is ROLE_OTHER.
     */
    public const ROLES = [
        'theme_boost_union/favicon' => self::ROLE_FAVICON,
        'theme_boost_union/logo' => self::ROLE_LOGO,
        'theme_boost_union/logocompact' => self::ROLE_LOGO,
        'theme_boost_union/logodarkmode' => self::ROLE_LOGO,
        'theme_boost_union/logocompactdarkmode' => self::ROLE_LOGO,
        'theme_dimensions/logodark' => self::ROLE_LOGO,
        'theme_dimensions/logocompactdark' => self::ROLE_LOGO,
        'theme_boost_union_flavours/flavours_look_favicon' => self::ROLE_FAVICON,
        'theme_boost_union_flavours/flavours_look_logo' => self::ROLE_LOGO,
        'theme_boost_union_flavours/flavours_look_logocompact' => self::ROLE_LOGO,
        'theme_boost_union_flavours/flavours_look_logodarkmode' => self::ROLE_LOGO,
        'theme_boost_union_flavours/flavours_look_logocompactdarkmode' => self::ROLE_LOGO,
    ];

    /**
     * @var array Boost Union's file settings whose route reads a size before the revision
     *      (\theme_boost_union\util\pluginfile::serve_pluginfile(), its first branch): the address of any other
     *      setting's file with a size in it is a file not found.
     */
    private const SIZED = ['logo', 'logodarkmode', 'logocompact', 'logocompactdarkmode', 'favicon'];

    /** @var string Over the export's entry cap: the export is refused while the file is there. */
    public const NOTEXPORTED = 'notexported';

    /** @var string Over the byte limit of its format and role. */
    public const HEAVY = 'heavy';

    /** @var string A side over the pixel limit of its role. */
    public const WIDE = 'wide';

    /** @var string A favicon whose sides differ. */
    public const NOTSQUARE = 'notsquare';

    /** @var string A format browsers receive uncompressed. */
    public const FORMAT = 'format';

    /**
     * The report of the current user's export.
     *
     * @param catalogue $catalogue The current user's allowlist.
     * @return array 'population' => the entry names considered (exporter::enumerate()'s pack), 'rows' => the files
     *         that need attention, each as row() builds it, 'total' => the images counted, 'flagged' => the rows.
     */
    public static function build(catalogue $catalogue): array {
        $enumerated = exporter::enumerate($catalogue, format::COMPONENTS);
        $rows = [];
        $total = 0;
        foreach ($enumerated['pack'] as $path => $file) {
            $source = $enumerated['sources'][$path] ?? null;
            if ($source === null) {
                continue;
            }
            $bytes = (int) $file->get_filesize();
            $mimetype = (string) $file->get_mimetype();
            if (!self::is_image($mimetype) && $bytes <= format::MAX_ZIP_ENTRY) {
                continue;
            }
            $total++;
            $info = null;
            if (in_array($mimetype, self::RASTER, true) && $bytes <= format::MAX_ZIP_ENTRY) {
                $read = $file->get_imageinfo();
                $info = is_array($read) ? ['width' => (int) $read['width'], 'height' => (int) $read['height']] : null;
            }
            $problems = self::problems($mimetype, $bytes, $info, self::role($source));
            if ($problems) {
                $rows[] = self::row($path, $file, $source, $info, $problems);
            }
        }
        return [
            'population' => array_keys($enumerated['pack']),
            'rows' => $rows,
            'total' => $total,
            'flagged' => count($rows),
        ];
    }

    /**
     * Whether a MIME type is an image's.
     *
     * @param string $mimetype The MIME type.
     * @return bool
     */
    public static function is_image(string $mimetype): bool {
        return str_starts_with($mimetype, 'image/');
    }

    /**
     * The role of a file of the export, from its source.
     *
     * @param array $source The source, as exporter::enumerate() describes it.
     * @return string One of the ROLE_ constants.
     */
    public static function role(array $source): string {
        $key = isset($source['setting']) ? $source['setting']['key'] : $source['table']::name() . '/' . $source['area'];
        return self::ROLES[$key] ?? self::ROLE_OTHER;
    }

    /**
     * The problems of a file, by the rules: pure, so each threshold is tested on its own.
     *
     * @param string $mimetype The file's MIME type.
     * @param int $bytes Its size.
     * @param array|null $info Its pixel size ('width', 'height') for a raster file, or null.
     * @param string $role One of the ROLE_ constants.
     * @return array Problems, each ['code' => one of the problem constants, 'limit' => int, bytes or pixels].
     */
    public static function problems(string $mimetype, int $bytes, ?array $info, string $role): array {
        if ($bytes > format::MAX_ZIP_ENTRY) {
            return [['code' => self::NOTEXPORTED, 'limit' => format::MAX_ZIP_ENTRY]];
        }
        if (!self::is_image($mimetype)) {
            return [];
        }
        $problems = [];
        if (in_array($mimetype, self::UNCOMPRESSED, true)) {
            $problems[] = ['code' => self::FORMAT, 'limit' => 0];
        }
        $limit = self::byte_limit($mimetype, $role);
        if ($limit !== null && $bytes > $limit) {
            $problems[] = ['code' => self::HEAVY, 'limit' => $limit];
        }
        if ($info !== null && in_array($mimetype, self::RASTER, true)) {
            $side = match ($role) {
                self::ROLE_FAVICON => self::FAVICON_SIDE,
                self::ROLE_LOGO => self::LOGO_SIDE,
                default => self::RASTER_SIDE,
            };
            if (max($info['width'], $info['height']) > $side) {
                $problems[] = ['code' => self::WIDE, 'limit' => $side];
            }
            if ($role === self::ROLE_FAVICON && $info['width'] !== $info['height']) {
                $problems[] = ['code' => self::NOTSQUARE, 'limit' => self::FAVICON_SIDE];
            }
        }
        return $problems;
    }

    /**
     * The byte limit of a file: its role's, or its format's, the smaller where both apply.
     *
     * @param string $mimetype The MIME type.
     * @param string $role The role.
     * @return int|null The limit in bytes, or null when no byte rule applies.
     */
    private static function byte_limit(string $mimetype, string $role): ?int {
        $format = match (true) {
            in_array($mimetype, self::RASTER, true) => self::RASTER_BYTES,
            $mimetype === self::SVG => self::SVG_BYTES,
            default => null,
        };
        $byrole = match ($role) {
            self::ROLE_FAVICON => self::FAVICON_BYTES,
            self::ROLE_LOGO => self::LOGO_BYTES,
            default => null,
        };
        if ($format === null || $byrole === null) {
            return $format ?? $byrole;
        }
        return min($format, $byrole);
    }

    /**
     * One row of the report, in the plain spelling (the template escapes once).
     *
     * @param string $path The entry name.
     * @param \stored_file $file The file.
     * @param array $source Its source.
     * @param array|null $info Its pixel size, or null.
     * @param array $problems Its problems.
     * @return array owner, where, filename, format, size, pixels, haspixels, problems, editurl, imageurl, hasimageurl.
     */
    private static function row(string $path, \stored_file $file, array $source, ?array $info, array $problems): array {
        if (isset($source['setting'])) {
            $entry = $source['setting'];
            $owner = $entry['title'];
            $where = $entry['group'];
            $editurl = self::setting_url($entry);
            $imageurl = self::setting_file_url($entry, $file);
        } else {
            $table = $source['table'];
            $owner = $source['label'];
            $where = $table->title() . ': ' . $table->area_title($source['area']);
            $editurl = $table->edit_url($source['row']);
            $imageurl = $table->file_url($source['row'], $source['area'], $file);
        }
        $items = [];
        foreach ($problems as $problem) {
            $items[] = self::describe($problem, $file);
        }
        return [
            'path' => $path,
            'owner' => $owner,
            'where' => $where,
            'filename' => $file->get_filename(),
            'format' => get_mimetype_description($file),
            'size' => display_size((int) $file->get_filesize()),
            'pixels' => $info ? get_string('settingstransfer_img_pixels', 'theme_dimensions', (object) $info) : '',
            'haspixels' => $info !== null,
            'problems' => $items,
            'editurl' => $editurl ? $editurl->out(false) : '',
            'hasediturl' => $editurl !== null,
            'imageurl' => $imageurl ? $imageurl->out(false) : '',
            'hasimageurl' => $imageurl !== null,
        ];
    }

    /**
     * A problem as the report states it: a short label and a sentence saying what to do.
     *
     * @param array $problem The problem, as problems() returns it.
     * @param \stored_file $file The file.
     * @return array label, text, tone.
     * @throws \coding_exception For a code problems() never returns.
     */
    public static function describe(array $problem, \stored_file $file): array {
        $limit = $problem['limit'];
        $component = 'theme_dimensions';
        return match ($problem['code']) {
            self::NOTEXPORTED => [
                'label' => get_string('settingstransfer_img_notexported', $component),
                'text' => get_string('settingstransfer_img_notexported_text', $component, display_size($limit)),
                'tone' => 'danger',
            ],
            self::HEAVY => [
                'label' => get_string('settingstransfer_img_heavy', $component),
                'text' => get_string('settingstransfer_img_heavy_text', $component, display_size($limit)),
                'tone' => 'warning',
            ],
            self::WIDE => [
                'label' => get_string('settingstransfer_img_wide', $component),
                'text' => get_string('settingstransfer_img_wide_text', $component, $limit),
                'tone' => 'warning',
            ],
            self::NOTSQUARE => [
                'label' => get_string('settingstransfer_img_notsquare', $component),
                'text' => get_string('settingstransfer_img_notsquare_text', $component, $limit),
                'tone' => 'warning',
            ],
            self::FORMAT => [
                'label' => get_string('settingstransfer_img_format', $component),
                'text' => get_string('settingstransfer_img_format_text', $component, get_mimetype_description($file)),
                'tone' => 'warning',
            ],
            default => throw new \coding_exception('Unknown image problem ' . $problem['code']),
        };
    }

    /**
     * The settings page that holds a setting, on the tab that shows it.
     *
     * @param array $entry The catalogue entry.
     * @return \core\url The address.
     */
    public static function setting_url(array $entry): \core\url {
        $url = new \core\url('/admin/settings.php', ['section' => $entry['section']]);
        if ($entry['tab'] !== '') {
            $url->set_anchor($entry['tab']);
        }
        return $url;
    }

    /**
     * A setting's file on its theme's route: Boost Union's logos and favicon with the size `0x0` (the original) before
     * the theme revision, as theme_boost_union_pluginfile() reads them; every other area as theme_config's
     * setting_file_serve() reads it, the revision then the file's own path.
     *
     * @param array $entry The catalogue entry.
     * @param \stored_file $file The file.
     * @return \core\url The address.
     */
    public static function setting_file_url(array $entry, \stored_file $file): \core\url {
        $revision = max(0, (int) theme_get_revision());
        $sized = $entry['component'] === 'theme_boost_union' && in_array($entry['name'], self::SIZED, true);
        return \core\url::make_pluginfile_url(
            (int) $file->get_contextid(),
            (string) $file->get_component(),
            (string) $file->get_filearea(),
            null,
            ($sized ? '/0x0/' . $revision : '/' . $revision) . $file->get_filepath(),
            $file->get_filename()
        );
    }
}
