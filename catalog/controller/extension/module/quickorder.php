<?php
class ControllerExtensionModuleQuickOrder extends Controller {
	// Минимальное и максимальное время заполнения формы (сек), защита от ботов
	private $time_min = 2;
	private $time_max = 7200;
	// Интервал между отправками формы из одной сессии (сек)
	private $flood_interval = 20;

	public function index($setting = array()) {
		if (!$this->config->get('module_quickorder_status')) {
			return '';
		}

		$product_id = 0;

		if (isset($setting['product_id'])) {
			$product_id = (int)$setting['product_id'];
		} elseif (isset($this->request->get['product_id'])) {
			$product_id = (int)$this->request->get['product_id'];
		}

		if (!$product_id) {
			return '';
		}

		$this->load->language('extension/module/quickorder');

		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$product_info = $this->model_catalog_product->getProduct($product_id);

		if (!$product_info) {
			return '';
		}

		// Товара нет в наличии - кнопку не показываем
		if ($product_info['quantity'] <= 0 && $product_info['stock_status_id'] == 9) {
			return '';
		}

		$theme = $this->config->get('config_theme');

		if (!$theme) {
			$theme = 'fanes';
		}

		$this->document->addStyle('catalog/view/theme/' . $theme . '/stylesheet/quickorder.css');

		// Библиотека маски телефона (нужна для quickorder.js)
		if (!in_array('catalog/view/javascript/imask.js', $this->document->getScripts())) {
			$this->document->addScript('catalog/view/javascript/imask.js');
		}

		$this->document->addScript('catalog/view/javascript/quickorder.js');

		$width = (int)$this->config->get('theme_' . $theme . '_image_thumb_width');
		$height = (int)$this->config->get('theme_' . $theme . '_image_thumb_height');

		if (!$width) {
			$width = 228;
		}

		if (!$height) {
			$height = 228;
		}

		$data['product_id'] = $product_id;
		$data['name'] = $product_info['name'];
		$data['thumb'] = $this->model_tool_image->resize($product_info['image'], $width, $height);

		$data['price'] = $this->formatPrice($this->tax->calculate($product_info['price'], $product_info['tax_class_id'], $this->config->get('config_tax')));

		if ((float)$product_info['special']) {
			$data['special'] = $this->formatPrice($this->tax->calculate($product_info['special'], $product_info['tax_class_id'], $this->config->get('config_tax')));
		} else {
			$data['special'] = false;
		}

		$data['symbol_right'] = $this->currency->getSymbolRight($this->getCurrencyCode());

		$data['button_text'] = $this->getText('module_quickorder_button_text', 'button_text');
		$data['note'] = $this->getText('module_quickorder_note', '');
		$data['text_success'] = $this->getText('module_quickorder_success', 'text_success');

		$data['text_title'] = $this->language->get('text_title');
		$data['text_close'] = $this->language->get('text_close');
		$data['text_send'] = $this->language->get('text_send');
		$data['entry_name'] = $this->language->get('entry_name');
		$data['entry_phone'] = $this->language->get('entry_phone');

		$data['error_name'] = $this->language->get('error_name');
		$data['error_phone'] = $this->language->get('error_phone');
		$data['error_warning'] = $this->language->get('error_warning');

		$data['action'] = $this->url->link('extension/module/quickorder/add', '', true);
		$data['oq_ts'] = time();

		return $this->load->view('extension/module/quickorder', $data);
	}

	// Создание заказа в 1 клик
	public function add() {
		$this->load->language('extension/module/quickorder');

		$json = array();

		if (!$this->config->get('module_quickorder_status')) {
			$json['error']['warning'] = $this->language->get('error_disabled');

			return $this->sendJson($json);
		}

		if ($this->request->server['REQUEST_METHOD'] != 'POST') {
			$json['error']['warning'] = $this->language->get('error_warning');

			return $this->sendJson($json);
		}

		// Honeypot: скрытое поле должно остаться пустым
		if (!empty($this->request->post['oq_company'])) {
			// Считаем отправителя ботом: отвечаем как при успехе, но заказ не создаём
			$json['success'] = $this->getText('module_quickorder_success', 'text_success');

			return $this->sendJson($json);
		}

		// Время заполнения формы
		$time = isset($this->request->post['oq_ts']) ? (int)$this->request->post['oq_ts'] : 0;
		$diff = time() - $time;

		if (!$time || $diff < $this->time_min || $diff > $this->time_max) {
			$json['error']['warning'] = $this->language->get('error_expired');

			return $this->sendJson($json);
		}

		// Ограничение частоты отправок из одной сессии
		if (isset($this->session->data['quickorder_last']) && (time() - (int)$this->session->data['quickorder_last']) < $this->flood_interval) {
			$json['error']['warning'] = $this->language->get('error_flood');

			return $this->sendJson($json);
		}

		// Имя
		$name = isset($this->request->post['name']) ? trim(strip_tags((string)$this->request->post['name'])) : '';

		if (utf8_strlen($name) < 2 || utf8_strlen($name) > 32 || preg_match('/[0-9]/', $name)) {
			$json['error']['name'] = $this->language->get('error_name');
		}

		// Телефон
		$phone = $this->parsePhone(isset($this->request->post['phone']) ? (string)$this->request->post['phone'] : '');

		if (!$phone) {
			$json['error']['phone'] = $this->language->get('error_phone');
		}

		if ($json) {
			$json['error']['warning'] = $this->language->get('error_warning');

			return $this->sendJson($json);
		}

		// Товар
		$product_id = isset($this->request->post['product_id']) ? (int)$this->request->post['product_id'] : 0;

		$this->load->model('catalog/product');

		$product_info = $this->model_catalog_product->getProduct($product_id);

		if (!$product_info) {
			$json['error']['warning'] = $this->language->get('error_product');

			return $this->sendJson($json);
		}

		// Товара нет в наличии
		if ($product_info['quantity'] <= 0 && $product_info['stock_status_id'] == 9) {
			$json['error']['warning'] = $this->language->get('error_stock');

			return $this->sendJson($json);
		}

		// Цена берётся только из базы данных
		$product_price = (float)$product_info['special'] > 0 ? (float)$product_info['special'] : (float)$product_info['price'];
		$price = $this->tax->calculate($product_price, $product_info['tax_class_id'], $this->config->get('config_tax'));

		$currency_code = $this->getCurrencyCode();
		$comment = $this->language->get('text_order_comment');

		$product = array(
			'product_id' => (int)$product_info['product_id'],
			'name'       => $product_info['name'],
			'model'      => $product_info['model'],
			'quantity'   => 1,
			'price'      => $price,
			'total'      => $price,
			'tax'        => 0,
			'reward'     => 0,
			'option'     => array()
		);

		$order_data = array(
			'invoice_prefix'          => $this->config->get('config_invoice_prefix'),
			'novaposhta_cn_ref'       => '',
			'store_id'                => (int)$this->config->get('config_store_id'),
			'store_name'              => $this->config->get('config_name'),
			'store_url'               => $this->config->get('config_url'),
			'customer_id'             => 0,
			'customer_group_id'       => (int)$this->config->get('config_customer_group_id'),
			'firstname'               => $name,
			'lastname'                => '',
			'email'                   => $this->language->get('text_email_not_set'),
			'telephone'               => $phone,
			'fax'                     => '',
			'custom_field'            => array(),
			'payment_firstname'       => $name,
			'payment_lastname'        => '',
			'payment_company'         => '',
			'payment_address_1'       => '',
			'payment_address_2'       => '',
			'payment_city'            => '',
			'payment_postcode'        => '',
			'payment_country'         => 'Украина',
			'payment_country_id'      => 220,
			'payment_zone'            => '',
			'payment_zone_id'         => 0,
			'payment_address_format'  => '',
			'payment_custom_field'    => array(),
			'payment_method'          => '', //$this->language->get('text_payment'),
			'payment_code'            => 'quickorder.quickorder',
			'shipping_firstname'      => $name,
			'shipping_lastname'       => '',
			'shipping_company'        => '',
			'shipping_address_1'      => '',
			'shipping_address_2'      => '',
			'shipping_city'           => '',
			'shipping_postcode'       => '',
			'shipping_country'        => 'Украина',
			'shipping_country_id'     => 220,
			'shipping_zone'           => '',
			'shipping_zone_id'        => 0,
			'shipping_address_format' => '',
			'shipping_custom_field'   => array(),
			'shipping_method'         => '',
			'shipping_code'           => '',
			'comment'                 => $comment,
			'total'                   => $price,
			'affiliate_id'            => 0,
			'commission'              => 0,
			'marketing_id'            => 0,
			'tracking'                => '',
			'language_id'             => (int)$this->config->get('config_language_id'),
			'currency_id'             => $this->currency->getId($currency_code),
			'currency_code'           => $currency_code,
			'currency_value'          => $this->currency->getValue($currency_code),
			'ip'                      => $this->request->server['REMOTE_ADDR'],
			'forwarded_ip'            => isset($this->request->server['HTTP_X_FORWARDED_FOR']) ? $this->request->server['HTTP_X_FORWARDED_FOR'] : '',
			'user_agent'              => isset($this->request->server['HTTP_USER_AGENT']) ? $this->request->server['HTTP_USER_AGENT'] : '',
			'accept_language'         => isset($this->request->server['HTTP_ACCEPT_LANGUAGE']) ? $this->request->server['HTTP_ACCEPT_LANGUAGE'] : '',
			'products'                => array($product),
			'vouchers'                => array(),
			'totals'                  => array(
				array(
					'code'       => 'sub_total',
					'title'      => $this->language->get('text_sub_total'),
					'value'      => $price,
					'sort_order' => 1
				),
				array(
					'code'       => 'total',
					'title'      => $this->language->get('text_total'),
					'value'      => $price,
					'sort_order' => 9
				)
			)
		);

		$this->load->model('checkout/order');

		try {
			$order_id = (int)$this->model_checkout_order->addOrder($order_data);
		} catch (Exception $e) {
			$this->log->write('QuickOrder: ' . $e->getMessage());

			$json['error']['warning'] = $this->language->get('error_warning');

			return $this->sendJson($json);
		}

		if (!$order_id) {
			$json['error']['warning'] = $this->language->get('error_warning');

			return $this->sendJson($json);
		}

		// Смена статуса: письмо администратору и уведомление в Telegram отправляются
		// штатными обработчиками событий addOrderHistory
		$this->model_checkout_order->addOrderHistory($order_id, $this->getOrderStatusId(), $comment, false, true);

		$this->session->data['quickorder_last'] = time();

		$json['success'] = $this->getText('module_quickorder_success', 'text_success');

		return $this->sendJson($json);
	}

	// Идентификатор статуса заказа для заказов в 1 клик
	private function getOrderStatusId() {
		$order_status_id = (int)$this->config->get('module_quickorder_order_status_id');

		if ($order_status_id) {
			$query = $this->db->query("SELECT order_status_id FROM `" . DB_PREFIX . "order_status` WHERE order_status_id = '" . (int)$order_status_id . "' LIMIT 1");

			if (!$query->num_rows) {
				$order_status_id = 0;
			}
		}

		if (!$order_status_id) {
			$order_status_id = (int)$this->config->get('config_order_status_id');
		}

		return $order_status_id;
	}

	// Приведение телефона к виду +38 (067) 123-45-67
	private function parsePhone($phone) {
		$digits = preg_replace('/[^0-9]/', '', $phone);

		if (strlen($digits) == 10 && substr($digits, 0, 1) == '0') {
			$digits = '38' . $digits;
		}

		if (strlen($digits) != 12 || substr($digits, 0, 2) != '38') {
			return '';
		}

		return '+38 (' . substr($digits, 2, 3) . ') ' . substr($digits, 5, 3) . '-' . substr($digits, 8, 2) . '-' . substr($digits, 10, 2);
	}

	// Многоязычное значение из настроек модуля
	private function getText($key, $language_key) {
		$value = $this->config->get($key);
		$language_id = (int)$this->config->get('config_language_id');

		if (is_array($value) && !empty($value[$language_id])) {
			return $value[$language_id];
		}

		if ($language_key) {
			return $this->language->get($language_key);
		}

		return '';
	}

	// Код валюты текущего пользователя
	private function getCurrencyCode() {
		if (isset($this->session->data['currency'])) {
			return $this->session->data['currency'];
		}

		return $this->config->get('config_currency');
	}

	// Форматирование цены без символа валюты
	private function formatPrice($price) {
		return str_replace('.00', '', $this->currency->format($price, $this->getCurrencyCode(), '', false));
	}

	// Вывод JSON и завершение работы метода
	private function sendJson($json) {
		$this->response->addHeader('Content-Type: application/json; charset=utf-8');
		$this->response->setOutput(json_encode($json));
	}
}
