<?php

use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;

/**
 * This class queries the database for the Appropedia Lua library
 */
class AppropediaLua extends Scribunto_LuaLibraryBase {

	public static function onScribuntoExternalLibraries( string $engine, array &$extraLibraries ) {
		$extraLibraries['appropedia'] = self::class;
	}

	public function register() {
		$this->getEngine()->registerInterface( __DIR__ . '/AppropediaLua.lua', [
			'emailDomain' => [ $this, 'emailDomain' ],
			'pageExists' => [ $this, 'pageExists' ],
		] );
	}

	/**
	 * Get the domain of the email of a user
	 * For example "bar.com" from "foo@bar.com"
	 *
	 * @param string $name User name
	 * @return array Array with the email domain or an empty string if the email is not set or the user does not exist
	 */
	public function emailDomain( $name ) {
		$domain = '';
		$services = MediaWikiServices::getInstance();
		$factory = $services->getUserFactory();
		$user = $factory->newFromName( $name );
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
	 *
	 * @param string $page Page name
	 * @return array Array with true if the page exists and false otherwise
	 */
	public function pageExists( $page ) {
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
