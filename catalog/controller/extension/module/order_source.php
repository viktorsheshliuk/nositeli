<?php
class ControllerExtensionModuleOrderSource extends Controller {
	// Параметры, которые запоминаем из URL
	private $fields = array('utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'utm_id', 'gclid', 'gbraid', 'wbraid', 'dclid', 'fbclid', 'gad_source', 'gad_campaignid');

	// Cookie и срок её жизни (90 дней)
	private $cookie_name = 'oc_order_source';
	private $cookie_expire = 7776000;

	/**
	 * Событие catalog/view/common/header/before
	 * Ловит UTM-метки и клик-иды из URL, запоминает их в cookie и сессии.
	 */
	public function capture(&$route, &$data, &$output) {
		$source = array();

		$new_touch = false;

		foreach ($this->fields as $field) {
			$value = '';

			if (isset($this->request->get[$field])) {
				$value = $this->cleanTag($this->request->get[$field]);
			}

			if ($value !== '') {
				$new_touch = true;
			}

			$source[$field] = $value;
		}

		$source['gads'] = 0;

		if (!empty($this->request->get['gads'])) {
			$source['gads'] = 1;

			$new_touch = true;
		}

		$current = $this->getStored();

		if (!$new_touch) {
			// Меток в адресе нет — просто восстанавливаем сохранённый источник в сессии
			if ($current && empty($this->session->data['order_source'])) {
				$this->session->data['order_source'] = $current;
			}

			return;
		}

		// Первое касание не перезаписываем
		$source['first_utm_source'] = !empty($current['first_utm_source']) ? $current['first_utm_source'] : $source['utm_source'];
		$source['first_landing_page'] = !empty($current['first_landing_page']) ? $current['first_landing_page'] : $this->getLandingPage();

		// Последнее касание
		$source['landing_page'] = $this->getLandingPage();

		$referrer = $this->getReferrer();

		$source['referrer'] = $referrer ? $referrer : (!empty($current['referrer']) ? $current['referrer'] : '');

		$this->setStored($source);
	}

	/**
	 * Событие catalog/model/checkout/order/addOrder/after
	 * Пишет источник в таблицу order_source сразу после создания заказа.
	 */
	public function saveOrder(&$route, &$args, &$output) {
		$order_id = (int)$output;

		if (!$order_id) {
			return;
		}

		$source = $this->getStored();

		if (!$source || !$this->hasTraffic($source)) {
			return;
		}

		$this->load->model('extension/module/order_source');

		$this->model_extension_module_order_source->addOrderSource($order_id, $source);
	}

	// Есть ли хоть один признак источника трафика
	private function hasTraffic(array $source) {
		foreach (array('utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'gbraid', 'wbraid', 'dclid', 'fbclid', 'gad_campaignid') as $field) {
			if (!empty($source[$field])) {
				return true;
			}
		}

		return !empty($source['gads']);
	}

	private function clean($value, $length = 255) {
		if (is_array($value)) {
			return '';
		}

		$value = trim(strip_tags((string)$value));

		if (function_exists('mb_substr')) {
			return mb_substr($value, 0, $length, 'UTF-8');
		}

		return substr($value, 0, $length);
	}

	// Значение метки: чистим и раскодируем проценты
	// (Google Ads может присылать кириллицу в виде %D0%BA...)
	private function cleanTag($value) {
		return rawurldecode($this->clean($value));
	}

	private function getLandingPage() {
		$uri = isset($this->request->server['REQUEST_URI']) ? $this->request->server['REQUEST_URI'] : '';

		// в REQUEST_URI иногда приходят HTML-энтити вместо амперсандов
		$uri = str_replace(array('&amp;', '&#38;'), '&', $uri);

		// метки и клик-иды хранятся в отдельных колонках — в странице входа оставляем только путь
		$position = strpos($uri, '?');

		if ($position !== false) {
			$uri = substr($uri, 0, $position);
		}

		return $this->clean($uri, 511);
	}

	private function getReferrer() {
		if (empty($this->request->server['HTTP_REFERER'])) {
			return '';
		}

		$host = parse_url($this->request->server['HTTP_REFERER'], PHP_URL_HOST);

		if (!$host) {
			return '';
		}

		// внутренние переходы реферером не считаем
		if (!empty($this->request->server['SERVER_NAME']) && strcasecmp($host, $this->request->server['SERVER_NAME']) === 0) {
			return '';
		}

		return $this->clean($host);
	}

	// Источник: из сессии, иначе из cookie
	private function getStored() {
		if (!empty($this->session->data['order_source']) && is_array($this->session->data['order_source'])) {
			return $this->session->data['order_source'];
		}

		if (!empty($this->request->cookie[$this->cookie_name])) {
			$data = json_decode(urldecode($this->request->cookie[$this->cookie_name]), true);

			if (is_array($data) && $data) {
				return $data;
			}
		}

		return array();
	}

	private function setStored(array $source) {
		$this->session->data['order_source'] = $source;

		if (headers_sent()) {
			return;
		}

		setcookie($this->cookie_name, json_encode($source, JSON_UNESCAPED_UNICODE), array(
			'expires'  => time() + $this->cookie_expire,
			'path'	 => '/',
			'samesite' => 'Lax'
		));
	}
}