<?php
/**
 * Generic HTTP/EPP stub. Delayed in Core.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

/**
 * Interface present; operations return not configured.
 */
class GenericHttpEppAdapter extends StubRegistrarAdapter {

	/**
	 * {@inheritdoc}
	 */
	protected function driver() {
		return 'generic_http_epp';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function configured() {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function known_tlds() {
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function not_configured( $op, $data ) {
		$result         = parent::not_configured( $op, $data );
		$result['code'] = 'DELAYED';
		$result['note'] = 'Generic HTTP/EPP is delayed in Core. Broad EPP operation is not enabled.';
		return $result;
	}
}
