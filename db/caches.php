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
 * Theme Dimensions - Cache definitions
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$definitions = [
    // The address a request names each badge picture by, keyed by reader and content hash
    // (local\landing\badgeurls): one download per picture on a page where many courses carry it.
    'badgeurls' => [
        'mode' => \core_cache\store::MODE_REQUEST,
        'simplekeys' => true,
        'simpledata' => true,
    ],
    // The branding of a course category on the category showcase: its row and the names of its
    // files, keyed by category id. Viewer-independent: no count and no course name
    // (branding::CACHED_KEYS is the whole payload). An entry holds the category's resolved colour
    // pair, which may be an ancestor's, so the whole cache is dropped when the editor saves and when
    // a category is deleted or updated (a move included). The block_compass category_badges listener
    // keeps its own entries here under compasscrest_<id>, so they go with every one of those drops
    // (local\hook\block_compass\category_badges).
    'categorybranding' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 10,
    ],
    // Which flavour this session last wrote into Boost Union's flavour cache, and that flavour's
    // record (local\flavourchoice). A session cache because Boost Union's is one: the two are
    // purged together, and Boost Union's invalidation events are listed here so that a flavour
    // edited, re-sorted or deleted is read again by every session, not only by the editor's.
    // The category of a course, for the cover of a card without an image; db/events.php deletes an entry.
    // What the showcase's areas have on offer (local\category\offers::index()): per category, whether an enrolment
    // method or guest access is on offer, which cohorts a restricted method admits, which courses an
    // enrol_coursecompleted method names and which unlisted courses have an offer, with the revision token it was built
    // under, and the current token. Configuration only, the same for everybody, no person in it; a cohort's members and what
    // local_unlistedcourses names to a viewer are read per request. Shared by every node: the observers of
    // db/events.php mint a new token, which every node then reads, and an index built under another token is refused
    // and written over, so the cache holds two entries however many tokens are minted and nothing has to purge them.
    // The ttl is twice the token's life, so what it refuses or removes was no longer served.
    'categoryoffers' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
        'ttl' => 2 * HOURSECS,
    ],
    'coursecategory' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 30,
    ],
    'flavourchoice' => [
        'mode' => \core_cache\store::MODE_SESSION,
        'simplekeys' => true,
        'simpledata' => false,
        'invalidationevents' => [
            'theme_boost_union_flavours_resorted',
            'theme_boost_union_flavours_created',
            'theme_boost_union_flavours_edited',
            'theme_boost_union_flavours_deleted',
            'theme_boost_union_cohort_deleted',
        ],
    ],
    // The offered looks with their plain titles, for the user menu every logged-in page draws
    // (local\flavourchoice::offered()). Site-wide, keyed by the language and the offered ids, so a
    // change of the setting is a new key; Boost Union's flavour events empty it.
    'flavourmenu' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
        'staticacceleration' => true,
        'staticaccelerationsize' => 4,
        'invalidationevents' => [
            'theme_boost_union_flavours_resorted',
            'theme_boost_union_flavours_created',
            'theme_boost_union_flavours_edited',
            'theme_boost_union_flavours_deleted',
        ],
    ],
    // The definitions of the custom profile fields the identity settings offer (local\identity::definitions()):
    // one entry, read only while a setting names a custom field. Site-wide and the same for everybody; the
    // profile field and category events delete it (db/events.php), which every node sees.
    'identityfields' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 1,
    ],
    // The class distribution of the course competencies page (local\competency\courseclass::counts()): per course id,
    // how many enrolled learners are proficient, rated and counted per competency, with the revisions, the competency
    // ids and the time it was built for. Counts only: no user id, no name; not personal data. The same for every staff
    // viewer of the course, so one node pays for it; a value whose revisions or competencies no longer match is rebuilt.
    'coursecompetencyclass' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
    ],
    // The revisions of those values, one per course and one for the site (local\competency\courseclass::revision()):
    // shared by every node, minted anew by the observers of db/events.php.
    'coursecompetencyrev' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
    ],
    // The Guide's live status (local\calendar\live): what a provider reported of one meeting, room, session or quiz
    // (running, a count, a start) and the instant it was read, keyed by provider, instance and group; and the site's
    // occupied Jitsi rooms with no schedule. Facts only, the same for everybody: who may see them is decided per request.
    // Fresh for live::FRESH seconds by the stored stamp, so every node reads one provider at most once in that span.
    'livestatus' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
    ],
    // The terms of payment accounts (local\payment\accountterms): per account id, whether the account is enabled, its
    // enabled gateways and paygw_stripe's display terms (type, period, first period free, tax behaviour, discount codes),
    // read through the adapter local\payment\stripeterms and stamped with the newest timemodified of the account and its
    // gateway rows. No key, no secret, no person: the same for everybody. Every read checks the stamps of the accounts in
    // hand in one statement and rebuilds a stale entry, so an edit on any node is seen by every node and nothing is
    // node-local or left to cron. Nothing is read or stored while paygw_stripe is not enabled.
    'paymentterms' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
    ],
    // The public calendar's two halves (local\calendar\publiccache::half()): what a visitor is shown, the same for
    // everybody, keyed by the half, the language and the window, each entry carrying the token it was computed under. An
    // entry under another token than the current one is refused and written over, so the number of entries does not grow
    // with the tokens and nothing has to purge them. The time to live is the longest a token stands, so what it removes
    // was refused already: on Redis core's hourly task (cachestore_redis) removes it, and the file store only refuses it.
    'publiccalendar' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
        'ttl' => DAYSECS,
    ],
    // The public calendar's revision tokens, one per half (local\calendar\publiccache::token()): shared by every node,
    // so a change observed on one is the token every node hands its next page.
    'publiccalendarrev' => [
        'mode' => \core_cache\store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
    ],
];
