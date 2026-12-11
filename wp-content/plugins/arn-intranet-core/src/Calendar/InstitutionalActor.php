<?php
/** Server-resolved Google session authority for the institutional calendar.
 *
 * @package ArnIntranet
 */

declare(strict_types=1);
namespace Arn\Intranet\Calendar;

use Arn\Intranet\F112\ActorContext;
use Arn\Intranet\Identity\IdentityWpdb;
use Arn\Intranet\Identity\Institutional\PrincipalSource;
use Closure;
use DomainException;

// phpcs:disable Squiz.Commenting, WordPress.Security.EscapeOutput.ExceptionNotEscaped
/** Resolve just the current account, without a synthetic roster. */
final class InstitutionalActor {
	public readonly string $module;
	private ?int $id = null;

	public function __construct( private readonly IdentityWpdb $database, private readonly PrincipalSource $source, private readonly Closure $clock ) {
		$this->module = 'calendar';
	}

	public function connection(): IdentityWpdb {
		return $this->database;
	}

	public function currentId(): ?int {
		return $this->id;
	}

	public function read(): ?ActorContext {
		$current = $this->source->current();
		if ( null === $current ) {
			return null;
		}
		$actor = new ActorContext( $current[1], $current[2], array(), array(), $current[0] );
		return $actor->valid( ( $this->clock )() ) ? $actor : null;
	}

	public function locked(): array {
		$this->id = null;
		$actor    = $this->read();
		if ( null === $actor || ! $this->database->inTransaction() ) {
			throw new DomainException( 'Acesso ao Calendário recusado.' );
		}
		$this->id = $actor->id();
		return array( $this->id => $actor );
	}

	public function unchanged( ActorContext $actor ): bool {
		$current = $this->read();
		return null !== $current && (array) $current->principal === (array) $actor->principal;
	}
}
