/**
 * Admin confirmation handling for Noiesmo Adventure Manager.
 *
 * @package Noiesmo_Adventure_Manager
 */

(function () {
	'use strict';

	document.addEventListener(
		'submit',
		function (event) {
			if ( ! event.target.matches( '.lap-clear-delay-form' )) {
				return;
			}

			if ( ! window.confirm( 'Are you sure you want to clear this delay notification?' )) {
				event.preventDefault();
			}
		}
	);
})();
