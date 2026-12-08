<?php
class ModelExtensionModuleOrderSource extends Model {
	public function getOrderSource($order_id) {
		$sources = $this->getOrderSources(array($order_id));

		$order_id = (int)$order_id;

		return isset($sources[$order_id]) ? $sources[$order_id] : array();
	}

	public function getOrderSources(array $order_ids) {
		$result = array();

		$ids = array();

		foreach ($order_ids as $order_id) {
			$order_id = (int)$order_id;

			if ($order_id) {
				$ids[$order_id] = $order_id;
			}
		}

		if (!$ids) {
			return $result;
		}

		try {
			$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_source` WHERE `order_id` IN (" . implode(',', $ids) . ")");
		} catch (Exception $e) {
			$this->log->write('order_source: ' . $e->getMessage());

			return $result;
		}

		foreach ($query->rows as $row) {
			$result[(int)$row['order_id']] = $row;
		}

		return $result;
	}
}