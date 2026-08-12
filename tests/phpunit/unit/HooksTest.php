<?php
/**
 * Юнит-тесты WbNoindexFix. Запускаются БЕЗ MediaWiki:
 *   php phpunit.phar tests/phpunit/unit/HooksTest.php
 */

use PHPUnit\Framework\TestCase;
use WbNoindexFix\Hooks;

require_once __DIR__ . '/../../../includes/Hooks.php';

class HooksTest extends TestCase {

	public function testEmptyPropsMeanNoForce() {
		$this->assertFalse( Hooks::shouldForceNoindex( [] ) );
	}

	public function testAnyPropForcesNoindex() {
		// page_props для __NOINDEX__: значение пустая строка — важен факт наличия
		$this->assertTrue( Hooks::shouldForceNoindex( [ 22269 => '' ] ) );
		$this->assertTrue( Hooks::shouldForceNoindex( [ 1 => '', 2 => '' ] ) );
	}

	public function testPolicyIsNoindexButFollow() {
		// «только от индексации»: ссылки со страницы не отравляем
		$this->assertSame( 'noindex,follow', Hooks::POLICY );
		$this->assertStringNotContainsString( 'nofollow', Hooks::POLICY );
	}
}
