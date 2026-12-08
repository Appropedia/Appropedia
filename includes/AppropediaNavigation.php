<?php

use MediaWiki\MediaWikiServices;
use MediaWiki\Skin\Skin;
use MediaWiki\Skin\SkinTemplate;
use MediaWiki\Title\Title;

/**
 * This class customizes the various navigation menus
 */
class AppropediaNavigation {

	/**
	 * Add a link to the admin panel to the user menu of admins
	 */
	public static function onSkinTemplateNavigationUniversal( SkinTemplate $skinTemplate, array &$links ): void {
		$isAdmin = $skinTemplate->getAuthority()->isAllowed( 'editinterface' );
		if ( $isAdmin && isset( $links['user-menu'] ) ) {
			$adminTitle = Title::newFromText( 'Admin panel', NS_PROJECT );
			$link = [
				'href' => $adminTitle->getLocalURL(),
				'text' => $skinTemplate->msg( 'appropedia-admin-panel' )->text(),
				'icon' => 'unStar',
			];
			$items1 = array_slice( $links['user-menu'], 0, 2, true );
			$items2 = array_slice( $links['user-menu'], 2, null, true );
			$links['user-menu'] = $items1 + [ 'admin-panel' => $link ] + $items2;
		}
	}

	/**
	 * Remove upload tool from the toolbox because tools should only refer to the current page
	 */
	public static function onSidebarBeforeOutput( Skin $skin, array &$sidebar ): void {
		unset( $sidebar['TOOLBOX']['upload'] );
	}

	/**
	 * Add links to the footer
	 */
	public static function onSkinAddFooterLinks( Skin $skin, string $key, array &$footerlinks ): void {
		if ( $key === 'places' ) {
			$linkRenderer = MediaWikiServices::getInstance()->getLinkRenderer();

			$policiesTitle = Title::newFromText( 'Policies', NS_PROJECT );
			$policiesText = $skin->msg( 'appropedia-policies' )->text();
			$footerlinks['policies'] = $linkRenderer->makePreloadedLink( $policiesTitle, $policiesText );

			$contactTitle = Title::newFromText( 'Contact', NS_PROJECT );
			$contactText = $skin->msg( 'appropedia-contact' )->text();
			$footerlinks['contact'] = $linkRenderer->makePreloadedLink( $contactTitle, $contactText );
		}
	}
}