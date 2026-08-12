<?php
/**
 * WbNoindexFix — заставляет __NOINDEX__ реально работать.
 *
 * На этой вики штатный механизм сломан двумя независимыми причинами:
 *  1) ApprovedRevs::removeRobotsTag (хук ParserBeforeInternalParse)
 *     принудительно ставит index,follow на каждой странице с одобренной
 *     ревизией — перебивая и __NOINDEX__, и $wgArticleRobotPolicies;
 *  2) в контентных пространствах имён __NOINDEX__ игнорируется ядром,
 *     пока не задан $wgExemptFromUserRobotsControl.
 *
 * Обход: BeforePageDisplay срабатывает ПОСЛЕ парсинга (и после хука
 * ApprovedRevs), а свойство noindex парсер пишет в page_props
 * БЕЗУСЛОВНО — читаем его напрямую и выставляем политику последними.
 */

namespace WbNoindexFix;

use MediaWiki\MediaWikiServices;

class Hooks {

	/**
	 * Политика, которую получает страница с __NOINDEX__:
	 * из индекса убрать, по ссылкам ходить можно.
	 */
	public const POLICY = 'noindex,follow';

	/**
	 * Чистое решение: форсировать ли noindex по свойствам страницы.
	 * Вынесено для юнит-тестов без MediaWiki.
	 *
	 * @param array $pagePropsByPageId результат PageProps::getProperties()
	 *   для свойства noindex: [ pageId => value ] (пусто = свойства нет)
	 * @return bool
	 */
	public static function shouldForceNoindex( array $pagePropsByPageId ): bool {
		return $pagePropsByPageId !== [];
	}

	/**
	 * Решение по ГЛАВНОЙ странице запроса, кэшированное на запрос:
	 * ParserBeforeInternalParse срабатывает на каждом парсе (включая
	 * скиновые футер/сайдбар), решение всегда одно и то же.
	 * @var bool|null
	 */
	private static $forceForRequest = null;

	private static function requestNeedsNoindex( $out ): bool {
		if ( self::$forceForRequest === null ) {
			$title = $out->getTitle();
			if ( !$title || !$title->exists() ) {
				self::$forceForRequest = false;
			} else {
				$props = MediaWikiServices::getInstance()->getPageProps()
					->getProperties( $title, 'noindex' );
				self::$forceForRequest = self::shouldForceNoindex( $props );
			}
		}
		return self::$forceForRequest;
	}

	/**
	 * @param \OutputPage $out
	 * @param \Skin $skin
	 */
	public static function onBeforePageDisplay( $out, $skin ) {
		if ( self::requestNeedsNoindex( $out ) ) {
			$out->setRobotPolicy( self::POLICY );
		}
	}

	/**
	 * Тот же хук, что использует ApprovedRevs для принудительного
	 * index,follow. Он срабатывает на КАЖДОМ парсе (в т.ч. поздних
	 * скиновых — после BeforePageDisplay), поэтому одного
	 * BeforePageDisplay недостаточно: последний выстрел остался бы
	 * за ApprovedRevs. Мы регистрируемся ПОЗЖЕ него (см. README:
	 * wfLoadExtension после ApprovedRevs) — на каждом событии
	 * последнее слово за нами.
	 *
	 * @param \Parser $parser
	 * @param string &$text
	 * @param mixed &$stripState
	 */
	public static function onParserBeforeInternalParse( $parser, &$text, &$stripState ) {
		$out = \RequestContext::getMain()->getOutput();
		if ( self::requestNeedsNoindex( $out ) ) {
			$out->setRobotPolicy( self::POLICY );
		}
	}
}
