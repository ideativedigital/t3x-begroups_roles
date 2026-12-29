/***************************************************************
 *  Copyright notice
 *
 *  (c) 2016 Nicole Cordes <cordes@cps-it.de>, CPS-IT GmbH
 *
 *  All rights reserved
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 ***************************************************************/

/**
 * Module: @ichhabrecht/begroups-roles/Toolbar/RoleSwitcher.js
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import RegularEvent from '@typo3/core/event/regular-event.js';
import { ModuleStateStorage } from '@typo3/backend/storage/module-state-storage.js';

new RegularEvent('click', async (event, target) => {
	event.preventDefault();
	const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.role_switch).post({ role: target.dataset.role });
	const data = await response.resolve();

	// Reset currently selected pid in pagetree
	ModuleStateStorage.update('web', 0);

	// Redirecting to main route
	document.location.assign(data.redirectUrl);
}).delegateTo(document, '#ichhabrecht-begroupsroles-backend-toolbaritems-roleswitcher .dropdown-menu a[data-role]');
