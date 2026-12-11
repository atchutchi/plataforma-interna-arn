<?php
/** Isolated SQL acceptance for the Google-backed institutional calendar.
 *
 * @package ArnIntranet
 */

// phpcs:disable WordPress.DB, WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.ExceptionNotEscaped
use Arn\Intranet\Authorization\{AccountState, Grant, Role, Scope};
use Arn\Intranet\Authorization\Storage\{ChangeContext, WpdbAuthorizationRepository};
use Arn\Intranet\Calendar\{AgendaSelection, EventContent, EventRepository, InstitutionalActor};
use Arn\Intranet\F112\Audience;
use Arn\Intranet\Identity\{IdentityWpdb, LocalIdentityLink, WpdbIdentityLinkRepository};
use Arn\Intranet\Identity\Institutional\{MaintenanceGate, MigrationReceipts, MigrationRunner, PrincipalSource, SessionIssuer};

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) || ! current_user_can( 'manage_options' ) || defined( 'ARN_INSTITUTIONAL_IDENTITY_ENABLED' ) || defined( 'ARN_INSTITUTIONAL_CALENDAR_ENABLED' ) ) {
	throw new RuntimeException( 'Apenas laboratório isolado.' );
}
define( 'ARN_INSTITUTIONAL_IDENTITY_ENABLED', true );
define( 'ARN_INSTITUTIONAL_CALENDAR_ENABLED', true );
$prefix   = 'arn_agenda_' . bin2hex( random_bytes( 6 ) ) . '_';
$dir      = sys_get_temp_dir() . '/' . $prefix;
$operator = get_current_user_id();
$cookie   = $_COOKIE[ LOGGED_IN_COOKIE ] ?? null;
$https    = $_SERVER['HTTPS'] ?? null;
$database = new IdentityWpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
$database->set_prefix( $prefix );
$users   = array();
$gate    = null;
$checks  = 0;
$assert  = static function ( bool $ok ) use ( &$checks ): void {
	if ( ! $ok ) {
		throw new RuntimeException( 'Calendário: asserção ' . ( $checks + 1 ) );
	}
	++$checks;
};
$refused = static function ( callable $operation ) use ( $assert ): void {
	try {
		$operation();
	} catch ( DomainException ) {
		$assert( true );
		return;
	}
	$assert( false );
};
mkdir( $dir, 0700 );
try {
	$gate = new MaintenanceGate( $dir, ABSPATH, true );
	$gate->exclusive();
	$receipts = new MigrationReceipts( $gate, hash( 'sha256', $prefix ) );
	$runner   = new MigrationRunner( $database, $gate, $receipts );
	$runner->apply( $operator, 'calendar-synthetic' );
	$assert( in_array( 'calendar', array_column( $receipts->all(), 'phase' ), true ) );
	$runner->release( $operator );

	$auth    = new WpdbAuthorizationRepository( $database );
	$links   = new WpdbIdentityLinkRepository( $database );
	$clock   = static fn(): int => time();
	$source  = new PrincipalSource( $links, $auth, static fn(): bool => true, $clock, null, static fn( int $id ) => $database->inTransaction() ? $auth->findInTransaction( $id ) : $auth->find( $id ) );
	$issuer  = new SessionIssuer( $source );
	$actors  = new InstitutionalActor( $database, $source, $clock );
	$events  = new EventRepository( $database, $actors, $clock, str_repeat( 's', 32 ) );
	$context = new ChangeContext( $operator, 'Ensaio fictício', 'fixture/calendar', time() );
	foreach ( array( 'editor', 'reader', 'admin' ) as $name ) {
		$user = wp_insert_user(
			array(
				'user_login' => $prefix . $name,
				'user_email' => $prefix . $name . '@example.invalid',
				'user_pass'  => wp_generate_password( 40 ),
				'role'       => 'admin' === $name ? 'administrator' : 'subscriber',
			)
		);
		$assert( is_int( $user ) );
		$users[ $name ] = $user;
		$auth->createAccount( $user, $context );
		$auth->changeState( $user, AccountState::Active, 1, $context );
		$auth->createGrant( new Grant( $user, Role::Employee, Scope::institutional(), time() - 1, null ), 2, $context );
		$links->create( new LocalIdentityLink( $user, 'accounts.google.com', $prefix . $name, false, false ), $operator );
		$links->changeState( $user, true, true, $operator );
	}
	$editor_grant = $auth->createGrant( new Grant( $users['editor'], Role::InstitutionalEventManager, Scope::institutional(), time() - 1, null ), 3, $context );

	$_SERVER['HTTPS'] = 'on';
	$login            = static function ( int $user ) use ( $issuer, $links ): void {
		wp_set_current_user( $user );
		$token                       = $issuer->issue( $links->findForUser( $user ) );
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user, time() + 3600, 'logged_in', $token );
	};
	$all              = new EventContent( 'Sessão geral da ARN', 'Evento fictício', Audience::all(), 'presencial', 'Sala do laboratório', '', true, null, null, '2030-01-15', '2030-01-16' );
	$unit             = new EventContent( 'Apenas unidade', 'Evento fictício', Audience::unit( 'LAB-A' ), 'presencial', 'Sala do laboratório', '', true, null, null, '2030-01-15', '2030-01-16' );
	$view             = AgendaSelection::parse( array( 'month' => '2030-01' ) );
	$login( $users['editor'] );
	$refused( static fn() => $events->create( $unit, 'Fora do piloto' ) );
	$draft = $events->create( $all, 'Preparar evento' );
	$assert( null === $events->publishedDetail( $draft->id ) );

	foreach ( array( 'reader', 'admin' ) as $name ) {
		$login( $users[ $name ] );
		$assert( 0 === $events->publishedList( $view )['total'] );
		$refused( static fn() => $events->create( $all, 'Tentativa sem concessão' ) );
		$refused( static fn() => $events->publish( $draft->id, $draft->revision, 'Tentativa sem concessão' ) );
	}
	$login( $users['editor'] );
	$published = $events->publish( $draft->id, $draft->revision, 'Evento aprovado para toda a ARN' );
	foreach ( $users as $user ) {
		$login( $user );
		$assert( 1 === $events->publishedList( $view )['total'] );
		$assert( $all->title === $events->publishedDetail( $published->id )['title'] );
	}

	$login( $users['editor'] );
	$second = $events->create( $all, 'Segundo rascunho' );
	$auth->revokeGrant( $users['editor'], $editor_grant, 4, $context );
	$refused( static fn() => $events->publish( $second->id, $second->revision, 'Sessão anterior à revogação' ) );
	$login( $users['editor'] );
	$refused( static fn() => $events->publish( $second->id, $second->revision, 'Sem concessão editorial' ) );
	$assert( null === $events->publishedDetail( $second->id ) );
	wp_set_current_user( 0 );
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
	$assert( null === $events->publishedDetail( $published->id ) );
	$refused( static fn() => $events->publishedList( $view ) );
} finally {
	$gate?->close();
	wp_set_current_user( $operator );
	// Delete only anchors created for this test prefix and its synthetic accounts.
	global $wpdb;
	$wpdb->delete(
		$wpdb->posts,
		array(
			'post_type'    => 'arn_evento',
			'post_excerpt' => 'arn-f112:' . $prefix . ':calendar',
		)
	);
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $users as $user ) {
		wp_delete_user( $user );
	}
	foreach ( array( 'arn_calendar_versions', 'arn_calendar_audit', 'arn_calendar_notifications', 'arn_calendar_objects', 'arn_calendar_schema', 'arn_authz_grants', 'arn_authz_audit', 'arn_authz_accounts', 'arn_authz_schema', 'arn_identity_audit', 'arn_identity_links' ) as $suffix ) {
		if ( false === $database->query( $database->prepare( 'DROP TABLE IF EXISTS %i', $prefix . $suffix ) ) ) {
			throw new RuntimeException( 'A limpeza do ensaio falhou.' );
		}
	}
	$database->close();
	foreach ( glob( $dir . '/*' ) as $file ) {
		unlink( $file );
	}
	rmdir( $dir );
	if ( null !== $cookie ) {
		$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie;
	} else {
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
	}
	if ( null !== $https ) {
		$_SERVER['HTTPS'] = $https;
	} else {
		unset( $_SERVER['HTTPS'] );
	}
}
WP_CLI::success( 'Calendário institucional: ' . $checks . ' verificações SQL.' );
