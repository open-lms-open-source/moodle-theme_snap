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

    var initialized = false;
    var subpanelsInitialized = false;

    // Core renders the subpanel menu item as a direct dropdown item child, see core/local/action_menu/subpanel.
    const SUBPANEL_MENU_ITEM = '.dropdown-subpanel > .dropdown-item';
    const SUBPANEL_CONTENT = '.dropdown-subpanel-content';
    // Snap drawers (course index / TOC and blocks) are painted above dropdowns, so subpanels must not open under them.
    const OPEN_DRAWERS = '.drawer.show';

    /**
     * Determines if an item is a Snap resource card.
     * @param {HTMLElement} item
     * @returns {boolean} True if the item should be treated as a resource card.
     */
    var isSnapResourceCard = function(item) {
        if (item.classList.contains('modtype_resource')) {
            return !item.querySelector('.snap-resource-figure');
        } else if (item.classList.contains('modtype_folder')) {
            return !!item.querySelector('.activity-name-area');
        } else if (
            item.classList.contains('modtype_url') ||
            item.classList.contains('modtype_imscp') ||
            item.classList.contains('modtype_lightboxgallery')
        ) {
            return true;
        }
        return false;
    };

    /**
     * Initializes the single-click behavior of Snap dropdown menus.
     */
    var initResourceCardDropdownBehavior = function() {
        const body = document.body;

        if (!body.classList.contains('snap-resource-card') ||
            !(body.classList.contains('format-weeks') || body.classList.contains('format-topics')) ||
            document.querySelector('.moodle-dialogue-base') ||
            document.querySelector('.modal-dialog')) {
            return;
        }

        const courseContent = document.querySelector('.course-content');
        if (!courseContent) {
            return;
        }

        const BREAKPOINT_MIN = 600;
        const containerWidth = courseContent.offsetWidth;
        if (containerWidth < BREAKPOINT_MIN) {
            return;
        }

        // Only initialize listeners once to avoid duplicates.
        if (initialized) {
            return;
        }
        initialized = true;

        const setMenuState = function(menu, open) {
            menu.classList.toggle('show', open);
            menu.setAttribute('aria-hidden', String(!open));
            const parent = menu.closest('.dropdown-subpanel');
            if (parent) {
                parent.classList.toggle('content-displayed', open);
                const menuItem = parent.querySelector(SUBPANEL_MENU_ITEM);
                if (menuItem) {
                    menuItem.setAttribute('aria-expanded', open ? 'true' : 'false');
                }
            }
        };

        const isMenuOpen = function(menu) {
            return menu.classList.contains('show');
        };

        const closeMenu = function(menu) {
            setMenuState(menu, false);
        };

        const openMenu = function(menu) {
            setMenuState(menu, true);
        };

        const closeAllMenusInWrapper = function(wrapper, exceptMenu) {
            wrapper.querySelectorAll('.dropdown-subpanel-content').forEach(function(menu) {
                if (menu !== exceptMenu) {
                    closeMenu(menu);
                }
            });
        };

        const closeAllMenus = function() {
            document.querySelectorAll('.dropdown-subpanel-content.show').forEach(closeMenu);
        };

        /**
         * Returns the resource card subpanel menu item the event was raised on, if any.
         *
         * @param {Event} e
         * @returns {HTMLElement|null} The subpanel menu item, or null when the event is not on a resource card.
         */
        const resourceCardMenuItem = function(e) {
            const menuItem = e.target.closest(SUBPANEL_MENU_ITEM);
            if (!menuItem) {
                return null;
            }
            const wrapper = menuItem.closest('li.activity-wrapper');
            if (!wrapper || !isSnapResourceCard(wrapper)) {
                return null;
            }
            return menuItem;
        };

        // Cards open their subpanels on click, so core's hover and focus previews are suppressed. Leaving mouseout
        // and focusin active would close the subpanel again as soon as the cursor travels towards it.
        ['mouseover', 'mouseout', 'focusin'].forEach(function(eventName) {
            courseContent.addEventListener(eventName, function(e) {
                if (resourceCardMenuItem(e)) {
                    e.stopImmediatePropagation();
                }
            }, true);
        });

        // Handle click toggle
        courseContent.addEventListener('click', function(e) {
            const toggle = resourceCardMenuItem(e);
            if (!toggle) {
                return;
            }

            const subpanel = toggle.closest('.dropdown-subpanel');
            const menu = subpanel && subpanel.querySelector('.dropdown-subpanel-content');
            if (!menu) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            const isOpen = isMenuOpen(menu);
            closeAllMenusInWrapper(toggle.closest('li.activity-wrapper'), menu);
            if (isOpen) {
                closeMenu(menu);
            } else {
                openMenu(menu);
            }
        }, true);

        // Close menus when clicking outside
        courseContent.addEventListener('click', function(e) {
            if (e.target.closest('.dropdown-subpanel')) {
                return;
            }
            const openMenus = document.querySelectorAll('.dropdown-subpanel-content.show');
            if (openMenus.length === 0) {
                return;
            }
            closeAllMenus();
        }, true);
    };

    /**
     * Returns the horizontal space a subpanel can use: the viewport minus the open drawers beside the menu.
     *
     * @param {HTMLElement} subpanel The .dropdown-subpanel element.
     * @param {DOMRect} anchorRect The subpanel element rectangle.
     * @returns {{min: number, max: number}} The usable horizontal range in viewport coordinates.
     */
    var getAvailableRange = function(subpanel, anchorRect) {
        const range = {min: 0, max: document.documentElement.clientWidth};
        const anchorCenter = anchorRect.left + anchorRect.width / 2;
        document.querySelectorAll(OPEN_DRAWERS).forEach(function(drawer) {
            if (drawer.contains(subpanel)) {
                return;
            }
            const rect = drawer.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) {
                return;
            }
            if (rect.right <= anchorCenter) {
                range.min = Math.max(range.min, rect.right);
            } else if (rect.left >= anchorCenter) {
                range.max = Math.min(range.max, rect.left);
            }
        });
        return range;
    };

    /**
     * Places an open subpanel where it is fully visible: on its default side, on the opposite side,
     * or below the menu item when neither side has room. It never goes under a drawer or off-screen.
     *
     * @param {HTMLElement} panel The .dropdown-subpanel-content element that has just been shown.
     */
    var positionSubpanel = function(panel) {
        // Clear any position set on a previous opening, so a resize to another layout starts clean.
        panel.style.removeProperty('left');
        panel.style.removeProperty('right');
        panel.style.removeProperty('top');
        panel.style.removeProperty('margin');
        const subpanel = panel.closest('.dropdown-subpanel');
        // Extra small screens and drawers use core's "below the menu item" layout.
        if (!subpanel || subpanel.classList.contains('dropdown')) {
            return;
        }

        const container = panel.offsetParent;
        if (!container) {
            return;
        }
        // Use layout sizes: the "animate-pop" scale animation would distort getBoundingClientRect() here.
        const containerRect = container.getBoundingClientRect();
        const originX = containerRect.left + container.clientLeft;
        const originY = containerRect.top + container.clientTop;
        const width = panel.offsetWidth;
        const currentX = originX + panel.offsetLeft;
        const anchorRect = subpanel.getBoundingClientRect();
        const range = getAvailableRange(subpanel, anchorRect);
        const fits = function(x) {
            return x >= range.min && x + width <= range.max;
        };
        if (fits(currentX)) {
            return;
        }

        const leftX = anchorRect.left - width;
        const rightX = anchorRect.right;
        const opensLeft = currentX < anchorRect.left;
        const sides = opensLeft ? [leftX, rightX] : [rightX, leftX];
        const sideX = sides.find(fits);
        let targetX;
        if (sideX !== undefined) {
            targetX = sideX;
        } else {
            // Not enough room on either side: show it below the menu item, kept inside the usable range.
            const item = subpanel.querySelector(SUBPANEL_MENU_ITEM) || subpanel;
            const itemRect = item.getBoundingClientRect();
            targetX = Math.max(range.min, Math.min(itemRect.left, range.max - width));
            panel.style.top = (itemRect.bottom - originY) + 'px';
        }
        panel.style.margin = '0';
        panel.style.right = 'auto';
        panel.style.left = (targetX - originX) + 'px';
    };

    /**
     * Opens a core action menu subpanel, closing the other subpanels of the same menu, as core does.
     *
     * Mirrors SubPanel.setVisibility(true) and SubPanel._hideOtherSubPanels() in
     * lib/amd/src/local/action_menu/subpanel.js, which core does not export. Keep both in sync
     * when merging core changes to that file.
     *
     * @param {HTMLElement} subpanel The .dropdown-subpanel element.
     */
    var openCoreSubpanel = function(subpanel) {
        const mainMenu = subpanel.closest('[role="menu"]');
        if (mainMenu) {
            mainMenu.querySelectorAll(SUBPANEL_CONTENT + '.show').forEach(function(other) {
                const otherSubpanel = other.closest('.dropdown-subpanel');
                if (otherSubpanel === subpanel) {
                    return;
                }
                Aria.hide(other);
                other.classList.remove('show');
                otherSubpanel.classList.remove('content-displayed');
                const otherItem = otherSubpanel.querySelector(SUBPANEL_MENU_ITEM);
                if (otherItem) {
                    otherItem.setAttribute('aria-expanded', 'false');
                }
            });
        }
        const panel = subpanel.querySelector(SUBPANEL_CONTENT);
        const menuItem = subpanel.querySelector(SUBPANEL_MENU_ITEM);
        Aria.unhide(panel);
        menuItem.setAttribute('aria-expanded', 'true');
        panel.classList.add('show');
        subpanel.classList.add('content-displayed');
    };

    /**
     * Initializes the subpanel behavior shared by every activity on the course page:
     * - Subpanels are placed where they are fully visible (not under the TOC, not off-screen).
     * - Clicking the subpanel menu item of a regular activity opens the subpanel. Core only opens it
     *   on hover on desktop, so it could not be reopened while the pointer stayed on the menu item.
     */
    var initSubpanelBehavior = function() {
        const courseContent = document.querySelector('.course-content');
        if (!courseContent || subpanelsInitialized) {
            return;
        }
        subpanelsInitialized = true;

        // Subpanels are opened by core (hover, focus, keyboard) and by this module (click), so react to the "show" class.
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                const panel = mutation.target;
                if (!panel.matches(SUBPANEL_CONTENT)) {
                    return;
                }
                const wasOpen = (mutation.oldValue || '').split(' ').indexOf('show') !== -1;
                const isOpen = panel.classList.contains('show');
                if (isOpen && !wasOpen) {
                    positionSubpanel(panel);
                }
            });
        });
        observer.observe(courseContent, {
            attributes: true,
            attributeFilter: ['class'],
            attributeOldValue: true,
            subtree: true,
        });

        courseContent.addEventListener('click', function(e) {
            const menuItem = e.target.closest(SUBPANEL_MENU_ITEM);
            if (!menuItem) {
                return;
            }
            const wrapper = menuItem.closest('li.activity-wrapper');
            // Resource cards have their own click toggle.
            if (wrapper && isSnapResourceCard(wrapper) && initialized) {
                return;
            }
            const subpanel = menuItem.closest('.dropdown-subpanel');
            // Core already toggles on click when it shows the subpanel below the menu item.
            if (PageHelpers.isExtraSmall() || subpanel.classList.contains('dropdown')) {
                return;
            }
            const panel = subpanel.querySelector(SUBPANEL_CONTENT);
            if (panel && !panel.classList.contains('show')) {
                openCoreSubpanel(subpanel);
            }
        }, true);
    };

    return {
        /**
         * Initialize activity cards behavior.
         */
        init: function() {
            initResourceCardDropdownBehavior();
            initSubpanelBehavior();
        }
    };
});