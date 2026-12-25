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
 * The Guide's live status (docs/calendar/channels/STUDY.md, section 14.4): what the providers report of the items on
 * now, asked of theme_dimensions_get_guide_live and merged with the clock.
 *
 * - {@see merge()} is the one rule: "live" comes from a provider's fact alone, never from the clock; "should be live"
 *   only from the server's alert, on an item the clock has on now; everything else is the clock's later, scheduled
 *   (now, with no evidence) or ended.
 * - {@see asked()} picks what is asked: the items drawn whose state is now, of a module the service knows, at most
 *   {@see LIVE_MAX}, in a stable order.
 * - {@see Poller} asks every {@see POLL_MS} while the page is seen and the day is today, at most one request in flight;
 *   a failure keeps the last answer, which reads as stale (and is no longer applied) {@see STALE_MS} after it came.
 * - The lines a popover and the live region say are built here ({@see liveLine()}, {@see announcement()}).
 *
 * @module     theme_dimensions/calendar/live
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fetchOne} from '@moodle/lms/core/ajax';
import {LIVE_METHOD} from './account';
import type {Zone} from './days';
import {cmidOf, momentOf, roomMomentOf} from './guide';
import type {Item} from './model';
import {fill} from './strings';
import type {Strings} from './strings';

/** The modules the live service reads (local\calendar\live::PROVIDERS). */
export const LIVE_MODULES = ['bigbluebuttonbn', 'jitsi', 'googlemeet', 'quiz'];

/** The course modules one request asks about, at most (local\calendar\live::MAX). */
export const LIVE_MAX = 50;

/** How often the Guide asks, in ms. */
export const POLL_MS = 60000;

/** How long an answer is applied after it came, in ms: past it, a failed poll leaves it stale. */
export const STALE_MS = 180000;

/** One course module's fact, as the service answers it. */
export type LiveFact = {
    cmid: number,
    state: 'live' | 'idle' | 'unknown',
    evidence: string,
    since?: number,
    count?: number,
    alert?: boolean,
};

/** An occupied room with no schedule. */
export type OffRoom = {
    cmid: number,
    courseid: number,
    coursename: string,
    name: string,
    url: string,
    since: number,
    count?: number,
};

/** The service's answer. */
export type LiveAnswer = {items: LiveFact[], unscheduled: OffRoom[], now: number};

/** What the Guide holds of the live status: the last answer, when it came (ms), and whether it is stale. */
export type LiveState = {answer: LiveAnswer | null, at: number, stale: boolean};

/** An item's state on the Guide. */
export type Shown = 'later' | 'scheduled' | 'live' | 'shouldbelive' | 'ended';

/** The narrowing the range was asked with, which the live service judges the scope by. */
export type LiveScope = {categoryid: number, recursive: boolean};

/** No answer yet. */
export const NO_LIVE: LiveState = {answer: null, at: 0, stale: false};

/**
 * An item's state from its clock and its fact: live from the fact alone; should be live only from the server's alert
 * while the clock has the item on now; else the clock's (now with no evidence is scheduled).
 *
 * @param {object} item The item (its window as the Guide draws it).
 * @param {object|undefined} fact Its fact, if the service answered for it.
 * @param {number} now The instant, in seconds.
 * @param {boolean} room Whether the item is a room's mark (open from its opening on).
 * @returns {string}
 */
export const merge = (item: Item, fact: LiveFact | undefined, now: number, room: boolean = false): Shown => {
    const clock = (room ? roomMomentOf(item, now) : momentOf(item, now)).state;
    if (fact && fact.state === 'live') {
        return 'live';
    }
    if (clock === 'now') {
        return fact && fact.alert === true ? 'shouldbelive' : 'scheduled';
    }
    return clock;
};

/**
 * Whether the service is asked about an item: of a module it reads, with its own page's course module.
 *
 * @param {object} item The item.
 * @returns {boolean}
 */
export const watched = (item: Item): boolean => item.source === 'core' && LIVE_MODULES.includes(item.modulename)
    && cmidOf(item) > 0;

/**
 * The course modules to ask about: of the items given (those drawn, each with the window the Guide draws), the watched
 * ones the clock has on now, without repeats, in ascending order, at most LIVE_MAX.
 *
 * @param {Array} items The items drawn, each with whether it is a room's mark.
 * @param {number} now The instant, in seconds.
 * @returns {Array} Course module ids.
 */
export const asked = (items: Array<{item: Item, room: boolean}>, now: number): number[] => {
    const ids = new Set<number>();
    items.forEach(({item, room}) => {
        const clock = (room ? roomMomentOf(item, now) : momentOf(item, now)).state;
        if (clock === 'now' && watched(item)) {
            ids.add(cmidOf(item));
        }
    });
    return [...ids].sort((a, b) => a - b).slice(0, LIVE_MAX);
};

/**
 * Ask the service, as the page's client.
 *
 * @param {Array} cmids The course modules.
 * @param {object} scope The range's narrowing.
 * @returns {Promise} The answer, its lists always arrays.
 */
export const askLive = (cmids: number[], scope: LiveScope): Promise<LiveAnswer> =>
    fetchOne<LiveAnswer>({
        methodname: LIVE_METHOD,
        args: {cmids: cmids, categoryid: scope.categoryid, recursive: scope.recursive},
    }).then((answer) => tidy(answer));

/**
 * An answer with its lists as arrays and its instant a number, whatever came.
 *
 * @param {*} answer What came.
 * @returns {object}
 */
export const tidy = (answer: unknown): LiveAnswer => {
    const given = (answer && typeof answer === 'object' ? answer : {}) as Partial<LiveAnswer>;
    return {
        items: Array.isArray(given.items) ? given.items : [],
        unscheduled: Array.isArray(given.unscheduled) ? given.unscheduled : [],
        now: Number(given.now) || 0,
    };
};

/**
 * The facts of an answer by course module, none while it is stale.
 *
 * @param {object} live The Guide's live status.
 * @returns {Map}
 */
export const factsOf = (live: LiveState): Map<number, LiveFact> =>
    new Map(live.answer && !live.stale ? live.answer.items.map((fact) => [fact.cmid, fact]) : []);

/**
 * A count in its one or many string.
 *
 * @param {number} count The count.
 * @param {string} one The string for one.
 * @param {string} many The string for many, {$a} the count.
 * @returns {string}
 */
const counted = (count: number, one: string, many: string): string => (count === 1 ? one : fill(many, count));

/**
 * What a popover says of an item's live status: by its evidence, the count where the viewer was told it; the Zoom note
 * for a Zoom meeting; while the answer is stale, the instant of the last one; empty for nothing to say.
 *
 * @param {object} item The item.
 * @param {object} live The Guide's live status.
 * @param {object} strings The page's strings.
 * @param {object} zone The viewer's timezone.
 * @returns {string}
 */
export const liveLine = (item: Item, live: LiveState, strings: Strings, zone: Zone): string => {
    if (item.modulename === 'zoom') {
        return strings.calendar_guidezoomunknown;
    }
    if (!watched(item) || !live.answer) {
        return '';
    }
    if (live.stale) {
        return fill(strings.calendar_guidelivestale, zone.time(live.answer.now));
    }
    const fact = live.answer.items.find((one) => one.cmid === cmidOf(item));
    if (!fact || fact.state === 'unknown') {
        return '';
    }
    const count = fact.count;
    const has = typeof count === 'number';
    if (fact.state === 'idle') {
        if (fact.evidence === 'entries') {
            return strings.calendar_guideenterednone;
        }
        return fact.evidence === 'attempts' ? strings.calendar_guideattemptsnone : strings.calendar_guidenotrunning;
    }
    if (fact.evidence === 'presence') {
        return has ? counted(count, strings.calendar_guidepresent_one, strings.calendar_guidepresent_many)
            : strings.calendar_guidepresentsome;
    }
    if (fact.evidence === 'entries') {
        return has ? counted(count, strings.calendar_guideentered_one, strings.calendar_guideentered_many)
            : strings.calendar_guideenteredsome;
    }
    if (fact.evidence === 'attempts') {
        return has ? counted(count, strings.calendar_guideattempts_one, strings.calendar_guideattempts_many)
            : strings.calendar_guideattemptssome;
    }
    const since = typeof fact.since === 'number' && fact.since > 0
        ? fill(strings.calendar_guidelivesince, zone.time(fact.since)) : strings.calendar_guidelive;
    return has ? `${since} · ${counted(count, strings.calendar_participants_one, strings.calendar_participants_many)}` : since;
};

/**
 * What the live region says when the number of live items changes: "Now 16:19, 3 live".
 *
 * @param {number} count The items live.
 * @param {number} now The instant, in seconds.
 * @param {object} strings The page's strings.
 * @param {object} zone The viewer's timezone.
 * @returns {string}
 */
export const announcement = (count: number, now: number, strings: Strings, zone: Zone): string =>
    fill(strings.calendar_guideliveannounce, {time: zone.time(now), count: count});

/** What a poller is handed. */
export type PollerOptions = {
    ask: (cmids: number[]) => Promise<LiveAnswer>,
    onChange: (state: LiveState) => void,
    visible?: () => boolean,
    clock?: () => number,
};

/**
 * The Guide's poller: asks every POLL_MS while the page is seen and it is on, at once when the set asked changes or the
 * page is seen again, never two requests at a time; a failure keeps the last answer, stale STALE_MS after it came.
 */
export class Poller {
    /** @type {Function} */
    private readonly ask: (cmids: number[]) => Promise<LiveAnswer>;

    /** @type {Function} */
    private readonly onChange: (state: LiveState) => void;

    /** @type {Function} */
    private readonly visible: () => boolean;

    /** @type {Function} */
    private readonly clock: () => number;

    /** @type {Array} The course modules asked about. */
    private cmids: number[] = [];

    /** @type {boolean} Whether it asks at all: the day shown is today. */
    private on: boolean = false;

    /** @type {string} The narrowing the set was asked under, as the page keys it. */
    private scope: string = '';

    /** @type {number} Counts every change of what is asked: an answer sent before the last one is dropped. */
    private generation: number = 0;

    /** @type {boolean} Whether what is asked changed while a request was on its way. */
    private again: boolean = false;

    /** @type {boolean} Whether a request is on its way. */
    private flying: boolean = false;

    /** @type {boolean} Whether it was stopped. */
    private stopped: boolean = false;

    /** @type {*} The interval. */
    private timer: ReturnType<typeof setInterval> | null = null;

    /** @type {object} What it holds. */
    private state: LiveState = NO_LIVE;

    /**
     * Hold what it is handed; nothing is asked until {@see set()} turns it on.
     *
     * @param {object} options See PollerOptions.
     */
    constructor(options: PollerOptions) {
        this.ask = options.ask;
        this.onChange = options.onChange;
        this.visible = options.visible || (() => document.visibilityState === 'visible');
        this.clock = options.clock || (() => Date.now());
        this.timer = setInterval(() => this.tick(), POLL_MS);
    }

    /**
     * The set to ask about and whether to ask: a new set, or being turned on, asks at once.
     *
     * @param {Array} cmids The course modules.
     * @param {boolean} on Whether the day shown is today.
     * @param {string} scope The range's narrowing as a key; the service judges what is unscheduled by it.
     * @returns {void}
     */
    set(cmids: number[], on: boolean, scope: string = ''): void {
        const changed = on !== this.on || scope !== this.scope || cmids.join(',') !== this.cmids.join(',');
        this.cmids = cmids;
        this.on = on;
        this.scope = scope;
        if (changed) {
            this.generation++;
            this.again = true;
        }
        if (!on && this.state.answer) {
            this.emit(NO_LIVE);
        }
        if (changed && on) {
            this.tick();
        }
    }

    /**
     * Which set is asked about: it moves with every change of what {@see set()} is told, and what was told to onChange
     * under an earlier one is of a set the page has left.
     *
     * @returns {number}
     */
    asking(): number {
        return this.generation;
    }

    /**
     * Ask now when on, seen and nothing is on its way; mark the last answer stale when it is old.
     *
     * @returns {void}
     */
    tick(): void {
        if (this.stopped || !this.on || !this.visible()) {
            return;
        }
        this.age();
        if (this.flying) {
            return;
        }
        this.flying = true;
        this.again = false;
        const sent = this.generation;
        this.ask(this.cmids)
            .then((answer) => {
                this.flying = false;
                if (!this.stopped && this.on && sent === this.generation) {
                    this.emit({answer: answer, at: this.clock(), stale: false});
                }
                this.resume();
                return answer;
            })
            .catch(() => {
                this.flying = false;
                this.age();
                this.resume();
            });
    }

    /**
     * Ask again when what is asked changed while the last request was on its way.
     *
     * @returns {void}
     */
    private resume(): void {
        if (this.again) {
            this.tick();
        }
    }

    /**
     * Mark the last answer stale once it is STALE_MS old.
     *
     * @returns {void}
     */
    age(): void {
        if (this.state.answer && !this.state.stale && this.clock() - this.state.at >= STALE_MS) {
            this.emit({...this.state, stale: true});
        }
    }

    /**
     * Stop asking: the view went.
     *
     * @returns {void}
     */
    stop(): void {
        this.stopped = true;
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
    }

    /**
     * Hold a state and tell it.
     *
     * @param {object} state The state.
     * @returns {void}
     */
    private emit(state: LiveState): void {
        this.state = state;
        if (!this.stopped) {
            this.onChange(state);
        }
    }
}
