<?php

use MediaWiki\Extension\Scribunto\Engines\LuaCommon\LibraryBase;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;

/**
 * This class queries the database for the Appropedia Lua library
 */
class AppropediaLua extends LibraryBase {

	public static function onScribuntoExternalLibraries( string $engine, array &$extraLibraries ): void {
		if ( $engine === 'lua' ) {
			$extraLibraries['appropedia'] = self::class;
		}
	}

	public function register(): void {
		$this->getEngine()->registerInterface( __DIR__ . '/AppropediaLua.lua', [
			'emailDomain' => [ $this, 'emailDomain' ],
			'pageExists' => [ $this, 'pageExists' ],
		] );
	}

	/**
	 * Get the domain of the email of a user
	 * For example "bar.com" from "foo@bar.com"
	 */
	public function emailDomain( string $name ): array {
		$domain = '';
		$user = MediaWikiServices::getInstance()->getUserFactory()->newFromName( $name );
		if ( $user ) {
			$email = $user->getEmail();
			if ( $email ) {
				$domain = substr( $email, strpos( $email, '@' ) + 1 );
			}
		}
		return [ $domain ];
	}

	/**
	 * Check if the given page exists
	 */
	public function pageExists( string $page ): array {
		$this->incrementExpensiveFunctionCount();
		$title = Title::newFromText( $page );
		if ( !$title ) {
			return [ false ];
		}
		if ( $title->isKnown() ) {
			return [ true ];
		}
		return [ false ];
	}
}
