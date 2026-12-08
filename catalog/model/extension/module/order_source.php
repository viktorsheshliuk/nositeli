<?php
class ModelExtensionModuleOrderSource extends Model {
	// Пишет источник заказа (одна строка на заказ)
	public function addOrderSource($order_id, array $source) {
		$fields = array(
			'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'utm_id',
			'gclid', 'gbraid', 'wbraid', 'dclid', 'fbclid',
			'gad_source', 'gad_campaignid',
			'landing_page', 'referrer', 'first_utm_source', 'first_landing_page'
		);

		$values = array("`order_id` = '" . (int)$order_id . "'");

		foreach ($fields as $field) {
			$value = isset($source[$field]) ? (string)$source[$field] : '';

			$values[] = "`" . $field . "` = '" . $this->db->escape($value) . "'";
		}

		$values[] = "`gads` = '" . (!empty($source['gads']) ? 1 : 0) . "'";
		$values[] = "`date_added` = NOW()";

		$sql = "INSERT INTO `" . DB_PREFIX . "order_source` SET " . implode(', ', $values) . " ON DUPLICATE KEY UPDATE " . implode(', ', array_slice($values, 1));

		try {
			$this->db->query($sql);
		} catch (Exception $e) {
			$this->log->write('order_source: ' . $e->getMessage());
		}
	}
}