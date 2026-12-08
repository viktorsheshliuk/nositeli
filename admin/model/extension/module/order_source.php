<?php
class ModelExtensionModuleOrderSource extends Model {
	public function getOrderSource($order_id) {
		$order_id = (int)$order_id;

		if (!$order_id) {
			return array();
		}

		try {
			$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_source` WHERE `order_id` = '" . $order_id . "'");
		} catch (Exception $e) {
			$this->log->write('order_source: ' . $e->getMessage());

			return array();
		}

		return $query->num_rows ? $query->row : array();
	}
}