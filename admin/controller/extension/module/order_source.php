<?php
class ControllerExtensionModuleOrderSource extends Controller {
	// Событие admin/view/sale/order_info/before
	public function orderInfo(&$route, &$data, &$template) {
		$order_id = $this->getOrderId($data);

		if (!$order_id) {
			return;
		}

		$this->load->language('extension/module/order_source');
		$this->load->model('extension/module/order_source');

		$data['order_source_labels'] = array(
			'heading' => $this->language->get('heading_title'),
			'text_unknown_short' => $this->language->get('text_unknown_short'),
			'text_no_data' => $this->language->get('text_no_data'),
			'text_utm_source' => $this->language->get('text_utm_source'),
			'text_utm_medium' => $this->language->get('text_utm_medium'),
			'text_utm_campaign' => $this->language->get('text_utm_campaign'),
			'text_utm_content' => $this->language->get('text_utm_content'),
			'text_utm_term' => $this->language->get('text_utm_term'),
			'text_utm_id' => $this->language->get('text_utm_id'),
			'text_gclid' => $this->language->get('text_gclid'),
			'text_gbraid' => $this->language->get('text_gbraid'),
			'text_wbraid' => $this->language->get('text_wbraid'),
			'text_dclid' => $this->language->get('text_dclid'),
			'text_fbclid' => $this->language->get('text_fbclid'),
			'text_landing_page' => $this->language->get('text_landing_page'),
			'text_referrer' => $this->language->get('text_referrer'),
			'text_first_touch' => $this->language->get('text_first_touch'),
			'text_date_added' => $this->language->get('text_date_added'),
			'text_gads' => $this->language->get('text_gads'),
			'text_google_ads' => $this->language->get('text_google_ads'),
			'text_yes' => $this->language->get('text_yes'),
			'text_direct' => $this->language->get('text_direct')
		);

		$data['order_source'] = $this->prepareSource($this->model_extension_module_order_source->getOrderSource($order_id));
	}

	// Событие admin/view/sale/order_list/before
	public function orderListBefore(&$route, &$data, &$template) {
		if (empty($data['orders'])) {
			return;
		}

		$order_ids = array();

		foreach ($data['orders'] as $order) {
			$order_ids[] = (int)$order['order_id'];
		}

		$this->load->language('extension/module/order_source');
		$this->load->model('extension/module/order_source');

		$sources = $this->model_extension_module_order_source->getOrderSources($order_ids);

		$map = array();

		foreach ($order_ids as $order_id) {
			if (!$order_id) {
				continue;
			}

			if (!empty($sources[$order_id])) {
				$map[$order_id] = array(
					'label' => $this->getShortLabel($sources[$order_id]),
					'style' => $this->getLabelStyle($sources[$order_id]),
					'title' => $this->getTitle($sources[$order_id])
				);
			} else {
				$map[$order_id] = array(
					'label' => $this->language->get('text_unknown'),
					'style' => 'default',
					'title' => $this->language->get('text_no_data')
				);
			}
		}

		$data['order_source_map'] = $map;
	}

	// Событие admin/view/sale/order_list/after
	public function orderListAfter(&$route, &$data, &$output) {
		if (empty($data['order_source_map'])) {
			return;
		}

		$this->load->language('extension/module/order_source');

		$config = array(
			'heading' => $this->language->get('text_order_list_column'),
			'map' => $data['order_source_map']
		);

		$json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		$template = <<<'HTML'
<script type="text/javascript">
$(document).ready(function () {
	var cfg = __CONFIG__;

	var $table = $('#form-order table').first();

	if (!$table.length) {
		return;
	}

	var $head = $table.find('thead tr').first();

	if ($head.data('order-source-column')) {
		return;
	}

	$head.data('order-source-column', true);
	$head.find('td').eq(2).after($('<td class="text-left">').text(cfg.heading));

	$table.find('tbody tr').each(function () {
		var $row = $(this);
		var $checkbox = $row.find('input[name="selected[]"]').first();

		if (!$checkbox.length) {
			$row.find('td[colspan]').attr('colspan', function (index, value) {
				return parseInt(value, 10) + 1;
			});

			return;
		}

		var info = cfg.map[$checkbox.val()];
		var $cell = $('<td class="text-left">');

		if (info) {
			var $label = $('<span class="label">').addClass('label-' + (info.style || 'default')).text(info.label);

			if (info.title) {
				$label.attr('title', info.title).css('cursor', 'help');
			}

			$cell.append($label);
		} else {
			$cell.text('—');
		}

		$row.find('td').eq(2).after($cell);
	});
});
</script>
HTML;

		$output .= str_replace('__CONFIG__', $json, $template);
	}
	private function getOrderId(&$data) {
		if (!empty($data['order_id'])) {
			return (int)$data['order_id'];
		}

		if (!empty($this->request->get['order_id'])) {
			return (int)$this->request->get['order_id'];
		}

		return 0;
	}

	// Приводит строку из БД к виду, удобному для шаблона
	private function prepareSource(array $source) {
		if (!$source) {
			return false;
		}

		return array(
			'rows' => $this->getRows($source),
			'google_ads' => $this->isGoogleAds($source) ? 1 : 0,
			'utm_source' => $source['utm_source'],
			'utm_medium' => $source['utm_medium'],
			'utm_campaign' => $source['utm_campaign'],
			'utm_content' => $source['utm_content'],
			'utm_term' => $source['utm_term'],
			'utm_id' => $source['utm_id'],
			'gclid' => $source['gclid'],
			'gbraid' => $source['gbraid'],
			'wbraid' => $source['wbraid'],
			'dclid' => $source['dclid'],
			'fbclid' => $source['fbclid'],
			'gads' => (int)$source['gads'],
			'landing_page' => $source['landing_page'],
			'landing_page_link' => $this->getCatalogLink($source['landing_page']),
			'referrer' => $source['referrer'],
			'first_utm_source' => $source['first_utm_source'],
			'first_landing_page' => $source['first_landing_page'],
			'short' => $this->getShortLabel($source),
			'label_style' => $this->getLabelStyle($source)
		);
	}

	// Строки таблицы для карточки заказа (пустые поля не выводим)
	private function getRows(array $source) {
		$rows = array();

		$fields = array(
			'utm_source' => 'text_utm_source',
			'utm_medium' => 'text_utm_medium',
			'utm_campaign' => 'text_utm_campaign',
			'utm_content' => 'text_utm_content',
			'utm_term' => 'text_utm_term',
			'utm_id' => 'text_utm_id'
		);

		foreach ($fields as $field => $text) {
			if (!empty($source[$field])) {
				$rows[] = array('label' => $this->language->get($text), 'value' => $source[$field], 'link' => '', 'title' => '');
			}
		}

		$click_ids = array(
			'gclid' => 'text_gclid',
			'gbraid' => 'text_gbraid',
			'wbraid' => 'text_wbraid',
			'dclid' => 'text_dclid',
			'fbclid' => 'text_fbclid'
		);

		foreach ($click_ids as $field => $text) {
			if (!empty($source[$field])) {
				$rows[] = array('label' => $this->language->get($text), 'value' => $this->shorten($source[$field], 28), 'link' => '', 'title' => $source[$field]);
			}
		}

		if (!empty($source['gads'])) {
			$rows[] = array('label' => $this->language->get('text_gads'), 'value' => $this->language->get('text_yes'), 'link' => '', 'title' => '');
		}

		if (!empty($source['landing_page'])) {
			$rows[] = array('label' => $this->language->get('text_landing_page'), 'value' => $source['landing_page'], 'link' => $this->getCatalogLink($source['landing_page']), 'title' => '');
		}

		if (!empty($source['referrer'])) {
			$rows[] = array('label' => $this->language->get('text_referrer'), 'value' => $source['referrer'], 'link' => '', 'title' => '');
		}

		if (!empty($source['first_utm_source']) || !empty($source['first_landing_page'])) {
			$value = trim($source['first_utm_source'] . ' ' . $source['first_landing_page']);

			$rows[] = array('label' => $this->language->get('text_first_touch'), 'value' => $value, 'link' => '', 'title' => '');
		}

		if (!empty($source['date_added'])) {
			$rows[] = array('label' => $this->language->get('text_date_added'), 'value' => date($this->language->get('datetime_format'), strtotime($source['date_added'])), 'link' => '', 'title' => '');
		}

		return $rows;
	}

	private function shorten($value, $length) {
		if (function_exists('mb_strlen')) {
			if (mb_strlen($value, 'UTF-8') <= $length) {
				return $value;
			}

			return mb_substr($value, 0, $length, 'UTF-8') . '...';
		}

		if (strlen($value) <= $length) {
			return $value;
		}

		return substr($value, 0, $length) . '...';
	}

	private function isGoogleAds(array $source) {
		if (!empty($source['gads']) || !empty($source['gclid']) || !empty($source['gbraid']) || !empty($source['wbraid']) || !empty($source['dclid'])) {
			return true;
		}

		return (strtolower($source['utm_source']) == 'google' && strtolower($source['utm_medium']) == 'cpc');
	}

	private function getLabelStyle(array $source) {
		if ($this->isGoogleAds($source)) {
			return 'success';
		}

		$utm_source = strtolower($source['utm_source']);

		if (in_array($utm_source, array('facebook', 'fb', 'instagram', 'ig', 'meta'))) {
			return 'primary';
		}

		if ($utm_source || !empty($source['utm_medium'])) {
			return 'info';
		}

		return 'default';
	}

	private function getShortLabel(array $source) {
		$label = array();

		if (!empty($source['utm_source'])) {
			$label[] = $source['utm_source'];
		}

		if (!empty($source['utm_medium'])) {
			$label[] = $source['utm_medium'];
		}

		if ($label) {
			return implode(' / ', $label);
		}

		if ($this->isGoogleAds($source)) {
			return $this->language->get('text_google_ads');
		}

		if (!empty($source['fbclid'])) {
			return $this->language->get('text_facebook_ads');
		}

		return $this->language->get('text_direct');
	}

	private function getTitle(array $source) {
		$parts = array();

		if (!empty($source['utm_campaign'])) {
			$parts[] = $this->language->get('text_utm_campaign') . ': ' . $source['utm_campaign'];
		}

		if (!empty($source['utm_content'])) {
			$parts[] = $this->language->get('text_utm_content') . ': ' . $source['utm_content'];
		}

		if (!empty($source['utm_term'])) {
			$parts[] = $this->language->get('text_utm_term') . ': ' . $source['utm_term'];
		}

		if (!empty($source['landing_page'])) {
			$parts[] = $this->language->get('text_landing_page') . ': ' . $source['landing_page'];
		}

		return implode('; ', $parts);
	}

	private function getCatalogLink($uri) {
		if (!$uri) {
			return '';
		}

		$base = defined('HTTP_CATALOG') ? HTTP_CATALOG : '';

		if ($base && substr($base, -1) != '/') {
			$base .= '/';
		}

		return $base . ltrim($uri, '/');
	}
}