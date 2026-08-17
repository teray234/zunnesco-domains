<?php
/**
 * Availability search via control plane or sandbox adapter.
 *
 * @package Zunnesco\Domains
 */

namespace Zunnesco\Domains\Services;

use Zunnesco\Domains\Plugin;
use Zunnesco\Domains\Registrar\Adapters\SandboxAdapter;
use Zunnesco\Domains\Support\ControlPlaneClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exact + multi-TLD search.
 */
class SearchService {

	/**
	 * @var ControlPlaneClient
	 */
	private $plane;

	/**
	 * @param ControlPlaneClient $plane Client.
	 */
	public function __construct( ControlPlaneClient $plane ) {
		$this->plane = $plane;
	}

	/**
	 * @param mixed $query Query.
	 * @return array
	 */
	public function search( $query ) {
		$plugin = Plugin::instance();
		if ( $plugin->uses_control_plane() ) {
			$body = is_array( $query ) ? $query : array( 'q' => (string) $query );
			$res  = $this->plane->request( 'GET', '/api/v1/domains/search', array(), $body );
			if ( ! empty( $res['ok'] ) ) {
				return $res;
			}
		}

		$adapter = new SandboxAdapter();
		return $adapter->search( $query );
	}
}
