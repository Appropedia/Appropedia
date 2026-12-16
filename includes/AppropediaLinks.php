<?php

use MediaWiki\MediaWikiServices;

/**
 * This class makes "external" links such as [https://www.appropedia.org/Water Water] display as internal links
 */
class AppropediaLinks {

	public static function onLinkerMakeExternalLink( &$url, &$text, &$link, &$attribs, $linktype ) {
		$parts = parse_url( $url );
		$serverName = MediaWikiServices::getInstance()->getMainConfig()->get( 'ServerName' );
		if ( $parts and array_key_exists( 'host', $parts ) and $parts['host'] === $serverName ) {
			$attribs['target'] = '_self';
			$attribs['class'] = str_replace( 'external', '', $attribs['class'] );
		}
	}
}