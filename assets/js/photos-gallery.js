/**
 * Frontend photo gallery and lightbox functionality.
 *
 * @package Noiesmo_Adventure_Manager
 */

document.addEventListener(
	'DOMContentLoaded',
	function () {
		document.querySelectorAll( '.lap-photo-gallery-instance' ).forEach(
			function (instance) {
				const gallery = instance.querySelector( '.lap-photo-gallery' );
				const dialog  = instance.querySelector( '.lap-photo-lightbox' );

				if ( ! gallery || ! dialog) {
					return;
				}

				const dialogImage = dialog.querySelector( 'img' );
				const dialogTitle = dialog.querySelector( '.lap-photo-lightbox-title' );
				const closeButton = dialog.querySelector( '.lap-photo-close' );

				if ( ! dialogImage || ! dialogTitle || ! closeButton) {
					return;
				}

				gallery.querySelectorAll( '.lap-photo-enlarge' ).forEach(
					function (link) {
						link.addEventListener(
							'click',
							function (event) {
								event.preventDefault();

								dialogImage.src         = link.href;
								dialogImage.alt         = link.dataset.photoTitle || '';
								dialogTitle.textContent = link.dataset.photoTitle || '';

								dialog.showModal();
							}
						);
					}
				);

				closeButton.addEventListener(
					'click',
					function () {
						dialog.close();
						dialogImage.src = '';
					}
				);

				dialog.addEventListener(
					'click',
					function (event) {
						if (event.target === dialog) {
							dialog.close();
							dialogImage.src = '';
						}
					}
				);

				dialog.addEventListener(
					'close',
					function () {
						dialogImage.src = '';
					}
				);
			}
		);
	}
);
