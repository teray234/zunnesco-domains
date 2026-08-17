<?php
/**
 * NameSilo registrar stub.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

/**
 * No fake success.
 */
class NameSiloAdapter extends StubRegistrarAdapter {

	/**
	 * @var string
	 */
	private $api_key;

	/**
	 * @param string $api_key Key.
	 */
	public function __construct( $api_key = '' ) {
		$this->api_key = (string) $api_key;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function driver() {
		return 'namesilo';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function configured() {
		return '' !== $this->api_key;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function known_tlds() {
		return array();
	}
}
