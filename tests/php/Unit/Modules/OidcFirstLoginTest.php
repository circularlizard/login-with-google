<?php
/**
 * Test OidcFirstLogin module class.
 */

declare( strict_types=1 );

namespace Circularlizard\OAuthLogin\Tests\Unit\Modules;

use WP_Mock;
use Circularlizard\OAuthLogin\Modules\OidcFirstLogin as Testee;
use Circularlizard\OAuthLogin\Tests\TestCase;
use Circularlizard\OAuthLogin\Interfaces\Module as ModuleInterface;

/**
 * Class OidcFirstLoginTest
 *
 * @coversDefaultClass \Circularlizard\OAuthLogin\Modules\OidcFirstLogin
 *
 * @package Circularlizard\OAuthLogin\Tests\Unit\Modules
 */
class OidcFirstLoginTest extends TestCase {
	/**
	 * @var Testee
	 */
	private $testee;

	/**
	 * Run before each test.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->testee = new Testee();
	}

	/**
	 * Clean up superglobals after each test.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		unset( $_GET['action'], $_GET['redirect_to'], $_REQUEST['redirect_to'] );
		parent::tearDown();
	}

	/**
	 * @covers ::name
	 */
	public function testName(): void {
		$this->assertSame( 'oidc_first_login', $this->testee->name() );
	}

	/**
	 * @covers ::name
	 */
	public function testImplementsModuleInterface(): void {
		$this->assertInstanceOf( ModuleInterface::class, $this->testee );
	}

	/**
	 * @covers ::init
	 */
	public function testInit(): void {
		WP_Mock::expectFilterAdded( 'login_body_class', array( $this->testee, 'login_classes' ) );
		WP_Mock::expectActionAdded( 'login_head', array( $this->testee, 'inject_styles' ) );
		WP_Mock::expectFilterAdded( 'login_message', array( $this->testee, 'inject_help_text' ) );
		WP_Mock::expectActionAdded( 'login_footer', array( $this->testee, 'add_backdoor_link' ), 20 );

		$this->testee->init();
		$this->assertConditionsMet();
	}

	/**
	 * @covers ::add_backdoor_link
	 */
	public function testAddBackdoorLinkPreservesValidRedirectTo(): void {
		$_GET['redirect_to'] = '/leader-dashboard/';

		WP_Mock::userFunction(
			'wp_unslash',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'wp_validate_redirect',
			array(
				'times'  => 1,
				'args'   => array( '/leader-dashboard/', '' ),
				'return' => '/leader-dashboard/',
			)
		);

		WP_Mock::userFunction(
			'wp_login_url',
			array(
				'times'  => 1,
				'return' => 'https://example.com/wp-login.php',
			)
		);

		WP_Mock::userFunction(
			'add_query_arg',
			array(
				'times'  => 1,
				'args'   => array(
					array(
						'action'      => 'native',
						'redirect_to' => '/leader-dashboard/',
					),
					'https://example.com/wp-login.php',
				),
				'return' => 'https://example.com/wp-login.php?action=native&redirect_to=%2Fleader-dashboard%2F',
			)
		);

		WP_Mock::userFunction(
			'esc_url',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'esc_html__',
			array(
				'return_arg' => 0,
			)
		);

		ob_start();
		$this->testee->add_backdoor_link();
		$output = ob_get_clean();

		$this->assertSame(
			'<a class="lwg-backdoor-link" href="https://example.com/wp-login.php?action=native&redirect_to=%2Fleader-dashboard%2F">Administrative Password Login</a>',
			$output
		);
	}

	/**
	 * @covers ::add_backdoor_link
	 */
	public function testAddBackdoorLinkRejectsExternalRedirectTo(): void {
		$_GET['redirect_to'] = 'https://evil.example.com';

		WP_Mock::userFunction(
			'wp_unslash',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'wp_validate_redirect',
			array(
				'times'  => 1,
				'args'   => array( 'https://evil.example.com', '' ),
				'return' => '',
			)
		);

		WP_Mock::userFunction(
			'wp_login_url',
			array(
				'times'  => 1,
				'return' => 'https://example.com/wp-login.php',
			)
		);

		WP_Mock::userFunction(
			'add_query_arg',
			array(
				'times'  => 1,
				'args'   => array(
					array(
						'action' => 'native',
					),
					'https://example.com/wp-login.php',
				),
				'return' => 'https://example.com/wp-login.php?action=native',
			)
		);

		WP_Mock::userFunction(
			'esc_url',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'esc_html__',
			array(
				'return_arg' => 0,
			)
		);

		ob_start();
		$this->testee->add_backdoor_link();
		$output = ob_get_clean();

		$this->assertSame(
			'<a class="lwg-backdoor-link" href="https://example.com/wp-login.php?action=native">Administrative Password Login</a>',
			$output
		);
	}

	/**
	 * @covers ::add_backdoor_link
	 */
	public function testAddBackdoorLinkOmitsRedirectToWhenNotPresent(): void {
		WP_Mock::userFunction(
			'wp_login_url',
			array(
				'times'  => 1,
				'return' => 'https://example.com/wp-login.php',
			)
		);

		WP_Mock::userFunction(
			'add_query_arg',
			array(
				'times'  => 1,
				'args'   => array(
					array(
						'action' => 'native',
					),
					'https://example.com/wp-login.php',
				),
				'return' => 'https://example.com/wp-login.php?action=native',
			)
		);

		WP_Mock::userFunction(
			'esc_url',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'esc_html__',
			array(
				'return_arg' => 0,
			)
		);

		ob_start();
		$this->testee->add_backdoor_link();
		$output = ob_get_clean();

		$this->assertSame(
			'<a class="lwg-backdoor-link" href="https://example.com/wp-login.php?action=native">Administrative Password Login</a>',
			$output
		);
	}

	/**
	 * @covers ::add_backdoor_link
	 */
	public function testAddBackdoorLinkFallsBackToRequestRedirectTo(): void {
		$_REQUEST['redirect_to'] = '/leader-dashboard/';

		WP_Mock::userFunction(
			'wp_unslash',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'wp_validate_redirect',
			array(
				'times'  => 1,
				'args'   => array( '/leader-dashboard/', '' ),
				'return' => '/leader-dashboard/',
			)
		);

		WP_Mock::userFunction(
			'wp_login_url',
			array(
				'times'  => 1,
				'return' => 'https://example.com/wp-login.php',
			)
		);

		WP_Mock::userFunction(
			'add_query_arg',
			array(
				'times'  => 1,
				'args'   => array(
					array(
						'action'      => 'native',
						'redirect_to' => '/leader-dashboard/',
					),
					'https://example.com/wp-login.php',
				),
				'return' => 'https://example.com/wp-login.php?action=native&redirect_to=%2Fleader-dashboard%2F',
			)
		);

		WP_Mock::userFunction(
			'esc_url',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'esc_html__',
			array(
				'return_arg' => 0,
			)
		);

		ob_start();
		$this->testee->add_backdoor_link();
		$output = ob_get_clean();

		$this->assertSame(
			'<a class="lwg-backdoor-link" href="https://example.com/wp-login.php?action=native&redirect_to=%2Fleader-dashboard%2F">Administrative Password Login</a>',
			$output
		);
	}

	/**
	 * @covers ::add_backdoor_link
	 */
	public function testAddBackdoorLinkHiddenWhenActionIsNative(): void {
		$_GET['action'] = 'native';

		WP_Mock::userFunction(
			'wp_unslash',
			array(
				'return_arg' => 0,
			)
		);

		WP_Mock::userFunction(
			'sanitize_text_field',
			array(
				'return_arg' => 0,
			)
		);

		ob_start();
		$this->testee->add_backdoor_link();
		$output = ob_get_clean();

		$this->assertSame( '', $output );
	}
}
