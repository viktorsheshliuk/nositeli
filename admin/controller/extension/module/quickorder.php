<?php
class ControllerExtensionModuleQuickOrder extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/quickorder');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting('module_quickorder', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
		}

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/module/quickorder', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/module/quickorder', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

		// Статус модуля
		if (isset($this->request->post['module_quickorder_status'])) {
			$data['module_quickorder_status'] = $this->request->post['module_quickorder_status'];
		} elseif ($this->config->get('module_quickorder_status') !== null) {
			$data['module_quickorder_status'] = $this->config->get('module_quickorder_status');
		} else {
			$data['module_quickorder_status'] = 1;
		}

		// Статус заказа
		if (isset($this->request->post['module_quickorder_order_status_id'])) {
			$data['module_quickorder_order_status_id'] = (int)$this->request->post['module_quickorder_order_status_id'];
		} elseif ($this->config->get('module_quickorder_order_status_id') !== null) {
			$data['module_quickorder_order_status_id'] = (int)$this->config->get('module_quickorder_order_status_id');
		} else {
			$data['module_quickorder_order_status_id'] = 13;
		}

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		// Многоязычные настройки
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		$fields = array('button_text', 'note', 'success');

		foreach ($fields as $field) {
			$key = 'module_quickorder_' . $field;

			if (isset($this->request->post[$key]) && is_array($this->request->post[$key])) {
				$data[$key] = $this->request->post[$key];
			} elseif (is_array($this->config->get($key))) {
				$data[$key] = $this->config->get($key);
			} else {
				$data[$key] = array();
			}

			$defaults = $this->language->get('text_default_' . $field);

			$data['default_' . $field] = is_array($defaults) ? $defaults : array();
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/quickorder', $data));
	}

	public function install() {
	}

	public function uninstall() {
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/module/quickorder')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}
}
