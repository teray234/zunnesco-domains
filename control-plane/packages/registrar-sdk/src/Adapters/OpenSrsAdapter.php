<?php
/**
 * OpenSRS registrar stub.
 *
 * @package Zunnesco\Domains\Registrar
 */

namespace Zunnesco\Domains\Registrar\Adapters;

/**
 * No fake success.
 */
class OpenSrsAdapter extends StubRegistrarAdapter {

	/**
	 * @var string
	 */
	private $username;

	/**
	 * @var string
	 */
	private $private_key;

	/**
	 * @param string $username    User.
	 * @param string $private_key Key.
	 */
	public function __construct( $username = '', $private_key = '' ) {
		$this->username    = (string) $username;
		$this->private_key = (string) $private_key;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function driver() {
		return 'opensrs';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function configured() {
		return '' !== $this->username && '' !== $this->private_key;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function known_tlds() {
		return array();
	}
}
