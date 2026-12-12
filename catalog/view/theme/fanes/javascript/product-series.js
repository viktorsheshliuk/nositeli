;(function($) {
	'use strict';

	var $preview = null;
	var $previewImage = null;

	/* ======= Создание контейнера превью ======= */
	function ensurePreview() {
		if ($preview) {
			return;
		}

		$preview = $(
			'<div class="product-series-preview" aria-hidden="true">' +
				'<img class="product-series-preview__img" alt="" />' +
			'</div>'
		).appendTo(document.body);

		$previewImage = $preview.find('.product-series-preview__img');

		$previewImage.on('error', hidePreview);
	}

	/* ======= Позиционирование рядом с миниатюрой ======= */
	function positionPreview($item) {
		if (!$preview || !$item.length) {
			return;
		}

		var item = $item[0];
		var rect = item.getBoundingClientRect();
		var preview = $preview[0];
		var width = preview.offsetWidth;
		var height = preview.offsetHeight;
		var gap = 14;
		var margin = 10;
		var viewportWidth = document.documentElement.clientWidth || window.innerWidth;
		var viewportHeight = document.documentElement.clientHeight || window.innerHeight;
		var left = rect.right + gap;
		var top;

		/* Сначала пробуем справа, затем слева */
		if (left + width > viewportWidth - margin) {
			left = rect.left - width - gap;
		}

		/* Если не помещается ни справа, ни слева — центрируем по миниатюре */
		if (left < margin) {
			left = Math.max(margin, Math.min(rect.left + (rect.width - width) / 2, viewportWidth - width - margin));
		}

		top = rect.top + (rect.height - height) / 2;
		top = Math.max(margin, Math.min(top, viewportHeight - height - margin));

		$preview.css({
			left: left + 'px',
			top: top + 'px'
		});
	}

	/* ======= Показ / скрытие ======= */
	function showPreview($item) {
		var src = $item.attr('data-preview');
		var name = $item.attr('data-name') || '';

		if (!src) {
			return;
		}

		ensurePreview();

		if ($previewImage.attr('src') !== src) {
			$previewImage.attr('src', src);
		}

		$previewImage.attr('alt', name);
		$preview.addClass('is-visible').attr('aria-hidden', 'false');

		positionPreview($item);
	}

	function hidePreview() {
		if (!$preview) {
			return;
		}

		$preview.removeClass('is-visible').attr('aria-hidden', 'true');
	}

	/* ======= Инициализация ======= */
	$(function() {
		var $items = $('.product-series__item[data-preview]');

		if (!$items.length) {
			return;
		}

		$items.on('mouseenter focusin', function() {
			showPreview($(this));
		}).on('mouseleave focusout', function() {
			hidePreview();
		});

		$(window).on('scroll.productSeries resize.productSeries', hidePreview);

		$(document).on('keydown.productSeries', function(event) {
			if (event.key === 'Escape') {
				hidePreview();
			}
		});
	});
})(jQuery);
