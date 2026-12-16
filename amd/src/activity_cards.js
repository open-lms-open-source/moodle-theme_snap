/**
 * This file is part of Moodle - http://moodle.org/
 *
 * Moodle is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Moodle is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
 *
 * @package
 * @copyright Copyright (c) 2025 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/aria', 'core/pagehelpers'], function(Aria, PageHelpers) {
    'use strict';

    // Core renders the subpanel menu item as a direct dropdown item child, see core/local/action_menu/subpanel.
    const SUBPANEL = '.dropdown-subpanel';
    const SUBPANEL_MENU_ITEM = '.dropdown-subpanel > .dropdown-item';
    const SUBPANEL_CONTENT = '.dropdown-subpanel-content';
    // The action menu (core's subpanel module uses the same selector).
    const MAIN_MENU = '[role="menu"]';
    // Tolerance for sub-pixel rounding in the geometry checks.
    const EPSILON = 0.5;
    // Inline position properties set by positionSubpanel(), cleared before every placement.
    const POSITION_PROPS = ['left', 'right', 'margin', 'width'];

    /**
     * Whether core shows the subpanel below its menu item (extra small screens and drawers).
     * Core toggles those subpanels on click itself, so Snap leaves them alone.
     *
     * @param {HTMLElement} subpanel The .dropdown-subpanel element.
     * @returns {boolean}
     */
    var usesCoreBelowLayout = function(subpanel) {
        return PageHelpers.isExtraSmall() || subpanel.classList.contains('dropdown');
    };

    /**
     * Shows a core action menu subpanel and hides the other subpanels of the same menu.
     *
     * Mirrors SubPanel.setVisibility(true) and SubPanel._hideOtherSubPanels() in
     * lib/amd/src/local/action_menu/subpanel.js, which core does not export. Keep both in sync
     * when merging core changes to that file.
     *
     * @param {HTMLElement} subpanel The .dropdown-subpanel element.
     * @param {boolean} visible
     */
    var setSubpanelVisibility = function(subpanel, visible) {
        const panel = subpanel.querySelector(SUBPANEL_CONTENT);
        const menuItem = subpanel.querySelector(SUBPANEL_MENU_ITEM);
        if (!panel || !menuItem) {
            return;
        }
        if (visible) {
            const mainMenu = subpanel.closest(MAIN_MENU);
            if (mainMenu) {
                mainMenu.querySelectorAll(SUBPANEL_CONTENT + '.show').forEach(function(other) {
                    const otherSubpanel = other.closest(SUBPANEL);
                    if (otherSubpanel && otherSubpanel !== subpanel) {
                        setSubpanelVisibility(otherSubpanel, false);
                    }
                });
            }
            Aria.unhide(panel);
        } else {
            Aria.hide(panel);
        }
        menuItem.setAttribute('aria-expanded', visible ? 'true' : 'false');
        panel.classList.toggle('show', visible);
        subpanel.classList.toggle('content-displayed', visible);
    };

    /**
     * Decides on which side of the action menu a subpanel goes. It stays where core and Snap put it (on the left)
     * unless it would go off-screen there; then it goes on the right side if it fits.
     *
     * The course index (TOC) does not matter here: the action menu is painted above it (see _course.scss).
     *
     * @param {HTMLElement} subpanel The .dropdown-subpanel element.
     * @param {HTMLElement} container The offset parent of the subpanel content.
     * @param {number} width The subpanel content width in its default position.
     * @param {number} offsetLeft The subpanel content offsetLeft in its default position.
     * @returns {{x: (number|null), originX: number}} x is null when the default position fits, otherwise the
     *     viewport x where the content must start.
     */
    var computePlacement = function(subpanel, container, width, offsetLeft) {
        const containerRect = container.getBoundingClientRect();
        const originX = containerRect.left + container.clientLeft;
        const mainMenu = subpanel.closest(MAIN_MENU);
        const menuRect = (mainMenu || subpanel).getBoundingClientRect();
        const viewportWidth = document.documentElement.clientWidth;
        const fits = function(x) {
            return x >= -EPSILON && x + width <= viewportWidth + EPSILON;
        };
        const currentX = originX + offsetLeft;
        if (fits(currentX)) {
            return {x: null, originX: originX};
        }
        const otherX = currentX < menuRect.left ? menuRect.right : menuRect.left - width;
        return {x: fits(otherX) ? otherX : null, originX: originX};
    };

    /**
     * Places an open subpanel beside the action menu: on its default side, or on the opposite side when the default
     * one would go off-screen.
     *
     * @param {HTMLElement} panel The .dropdown-subpanel-content element that is shown.
     */
    var positionSubpanel = function(panel) {
        // Clear any position set on a previous opening, so a resize to another layout starts clean.
        POSITION_PROPS.forEach(function(property) {
            panel.style.removeProperty(property);
        });
        const subpanel = panel.closest(SUBPANEL);
        // Extra small screens and drawers use core's "below the menu item" layout.
        if (!subpanel || usesCoreBelowLayout(subpanel)) {
            return;
        }
        const container = panel.offsetParent;
        if (!container) {
            return;
        }
        // Use layout sizes: the "animate-pop" scale animation would distort getBoundingClientRect() here.
        const width = panel.offsetWidth;
        const placement = computePlacement(subpanel, container, width, panel.offsetLeft);
        if (placement.x === null) {
            return;
        }
        // Keep the measured width: with other left/right values the content could grow over the menu.
        panel.style.width = width + 'px';
        panel.style.margin = '0';
        panel.style.right = 'auto';
        panel.style.left = (placement.x - placement.originX) + 'px';
    };

    /**
     * Places again every open subpanel inside the given element, for example after the layout changed.
     *
     * @param {HTMLElement} root
     */
    var positionOpenSubpanels = function(root) {
        root.querySelectorAll(SUBPANEL_CONTENT + '.show').forEach(positionSubpanel);
    };

    /**
     * Whether a class attribute change added or removed the given class.
     *
     * @param {MutationRecord} mutation
     * @param {string} className
     * @returns {boolean}
     */
    var classChanged = function(mutation, className) {
        const had = (mutation.oldValue || '').split(/\s+/).indexOf(className) !== -1;
        return had !== mutation.target.classList.contains(className);
    };

    /**
     * Initializes the subpanel behavior of every activity on the course page, resource cards included, the same
     * way as in Boost: core opens the subpanel on hover and focus and closes it when the pointer leaves it.
     * - Subpanels are placed beside the action menu, on the side where they are not off-screen, and placed again
     *   when the layout changes (resize, TOC opened or closed).
     * - Clicking a subpanel menu item always opens its subpanel. Core only opens it on hover on desktop, so after
     *   closing it with Escape it could not be reopened while the pointer stayed on the menu item.
     *
     * @param {HTMLElement} courseContent
     */
    var initSubpanelBehavior = function(courseContent) {
        // Subpanels are opened by core (hover, focus, keyboard) and by this module (click), so react to the "show" class.
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                const target = mutation.target;
                if (target.matches(SUBPANEL_CONTENT)) {
                    if (classChanged(mutation, 'show') && target.classList.contains('show')) {
                        // Core's SubPanel.setVisibility(true) never removes the aria-hidden it set when the subpanel
                        // was closed, so a reopened subpanel would stay hidden from assistive technologies.
                        if (target.hasAttribute('aria-hidden')) {
                            Aria.unhide(target);
                        }
                        positionSubpanel(target);
                    }
                } else if (target.matches(SUBPANEL) && classChanged(mutation, 'dropdown')) {
                    // Core switched between the side and the "below" layouts after a resize.
                    positionOpenSubpanels(target);
                }
            });
        });
        observer.observe(courseContent, {
            attributes: true,
            attributeFilter: ['class'],
            attributeOldValue: true,
            subtree: true,
        });

        // Width changes (window resize, TOC drawer opened or closed) move the action menu.
        if (window.ResizeObserver) {
            let lastWidth = courseContent.offsetWidth;
            new ResizeObserver(function() {
                const width = courseContent.offsetWidth;
                if (width !== lastWidth) {
                    lastWidth = width;
                    positionOpenSubpanels(courseContent);
                }
            }).observe(courseContent);
        }

        // Core's own click handler still runs after this one: it keeps the action menu open.
        courseContent.addEventListener('click', function(e) {
            const menuItem = e.target.closest(SUBPANEL_MENU_ITEM);
            if (!menuItem) {
                return;
            }
            const subpanel = menuItem.closest(SUBPANEL);
            // Core toggles on click when it shows the subpanel below the menu item.
            if (usesCoreBelowLayout(subpanel)) {
                return;
            }
            const panel = subpanel.querySelector(SUBPANEL_CONTENT);
            if (panel && !panel.classList.contains('show')) {
                setSubpanelVisibility(subpanel, true);
            }
        }, true);
    };

    return {
        /**
         * Initialize activity cards behavior. Called again when sections are loaded, so it only binds once
         * per course content element.
         */
        init: function() {
            const courseContent = document.querySelector('.course-content');
            if (!courseContent || courseContent.dataset.snapSubpanelsInitialized) {
                return;
            }
            courseContent.dataset.snapSubpanelsInitialized = '1';
            initSubpanelBehavior(courseContent);
        }
    };
});
