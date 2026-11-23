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
 * Loads the contents editor of the "Add new section" form the first time the form is shown.
 *
 * The editor initialises the YUI2-based file picker, so rendering it with the course page would load YUI2
 * (and its window "unload" listener) on every page view by a course editor.
 *
 * @module     theme_snap/new_section_editor
 * @copyright  Copyright (c) 2026 Open LMS (https://www.openlms.net)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Templates from 'core/templates';
import Notification from 'core/notification';
import Pending from 'core/pending';

let loading = null;

/**
 * Load the editor into its placeholder, once per page.
 *
 * @returns {Promise|null} Resolves when the editor is in the page, or null when the form is not on the page.
 */
export const load = () => {
    if (loading) {
        return loading;
    }
    const container = document.getElementById('snap-new-section-editor');
    if (!container) {
        return null;
    }

    const pending = new Pending('theme_snap/new_section_editor:load');
    loading = Fragment.loadFragment('theme_snap', 'new_section_editor', container.dataset.contextid, {
        draftitemid: container.dataset.draftitemid,
    })
    .then((html, js) => Templates.replaceNodeContents(container, html, js))
    .catch((error) => {
        // Allow a retry the next time the form is shown.
        loading = null;
        return Notification.exception(error);
    })
    .always(() => pending.resolve());

    return loading;
};
