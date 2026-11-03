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
 * Scroll to and blink the activity that was just created or modified.
 *
 * @module     theme_snap/new_activity_highlight
 * @copyright  Copyright (c) 2026 Open LMS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const HIGHLIGHT_CLASS = 'highlight-new-activity';
const USER_SCROLL_EVENTS = ['wheel', 'touchstart', 'keydown'];

/**
 * Module whose blink has not finished yet. While set, the page is brought back to it
 * if something else (e.g. the course index) moves the page away.
 * @type {HTMLElement|null}
 */
let pendingModule = null;

/**
 * Stop bringing the page back to the module, the user is scrolling on their own.
 */
const releasePending = () => {
    pendingModule = null;
    USER_SCROLL_EVENTS.forEach((type) => window.removeEventListener(type, releasePending));
};

/**
 * Smooth scroll the pending module to the middle of the viewport.
 */
const scrollToPending = () => {
    pendingModule?.scrollIntoView({behavior: 'smooth', block: 'center'});
};

/**
 * Scroll to and blink the module stored in sessionStorage, once its section is visible.
 * If a previous highlight is still running, scroll back to it instead.
 */
export const highlightNewMod = () => {
    if (pendingModule) {
        scrollToPending();
        return;
    }
    const newMod = sessionStorage.getItem('newMod');
    if (!newMod) {
        return;
    }
    const moduleEl = document.getElementById('module-' + newMod);
    const activityItem = moduleEl?.querySelector('.activity-item');
    if (!activityItem) {
        // Section not shown yet - keep the flag for when it is.
        return;
    }
    sessionStorage.removeItem('newMod'); // Blink once.

    pendingModule = moduleEl;
    USER_SCROLL_EVENTS.forEach((type) => window.addEventListener(type, releasePending, {passive: true}));
    activityItem.addEventListener('animationend', releasePending, {once: true});

    // Blink only once the activity is on screen, so the animation is not spent while scrolling.
    const observer = new IntersectionObserver((entries) => {
        if (!entries[0].isIntersecting) {
            return;
        }
        observer.disconnect();
        // Re-add the class (forcing a reflow) so the blink replays if it lingered.
        activityItem.classList.remove(HIGHLIGHT_CLASS);
        void activityItem.offsetWidth;
        activityItem.classList.add(HIGHLIGHT_CLASS);
    }, {threshold: 0.5});
    observer.observe(activityItem);

    // Let the section visibility change be laid out before measuring the scroll target.
    window.requestAnimationFrame(() => window.requestAnimationFrame(scrollToPending));
};
