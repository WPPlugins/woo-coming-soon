/* Products Coming Soon for WooCommerce - admin script */
(function ($) {
	'use strict';

	$(function () {
		/* Product edit screen: show extra fields only while "Coming Soon" is ticked. */
		var $box = $('.woo-cs-box');
		if ($box.length) {
			var sync = function () {
				$box.find('.woo-cs-when-on').toggle($box.find('#woo_cs_enabled').is(':checked'));
			};
			$box.on('change', '#woo_cs_enabled', sync);
			$box.on('change', '#woo_cs_stock_based', function () {
				$box.find('.woo-cs-stock-fields').toggle($(this).is(':checked'));
			});
			sync();
		}

		/* Products created by old versions can carry the legacy "coming_soon" post status. */
		if (window.wooCsAdmin && window.wooCsAdmin.legacyStatus) {
			var $status = $('select#post_status');
			if ($status.length && !$status.find('option[value="coming_soon"]').length) {
				$status.append($('<option>', { value: 'coming_soon', text: window.wooCsAdmin.label, selected: true }));
			}
		}

		/* Media picker (site mode background image and logo). */
		$('.woo-cs-media-select').on('click', function (event) {
			event.preventDefault();
			if (!window.wp || !wp.media) { return; }
			var $btn = $(this);
			var frame = wp.media({
				title: window.wooCsAdmin ? window.wooCsAdmin.chooseImage : 'Choose image',
				button: { text: window.wooCsAdmin ? window.wooCsAdmin.useImage : 'Use this image' },
				library: { type: 'image' },
				multiple: false
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				var url = (attachment.sizes && attachment.sizes.medium) ? attachment.sizes.medium.url : attachment.url;
				$('#' + $btn.data('target')).val(attachment.id);
				$('#' + $btn.data('preview')).empty().append($('<img>', { src: url, alt: '' }));
			});
			frame.open();
		});

		$('.woo-cs-media-remove').on('click', function (event) {
			event.preventDefault();
			$('#' + $(this).data('target')).val('');
			$('#' + $(this).data('preview')).empty();
		});
	});
})(jQuery);
