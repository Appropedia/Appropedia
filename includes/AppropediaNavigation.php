<?php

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
			$adminLink = [
				'href' => $adminTitle->getLocalURL(),
				'text' => $skinTemplate->msg( 'appropedia-admin-panel' )->text(),
				'icon' => 'unStar',
			];
			$adminItem = [ 'admin-panel' => $adminLink ];
			$items1 = array_slice( $links['user-menu'], 0, 2, true );
			$items2 = array_slice( $links['user-menu'], 2, null, true );
			$links['user-menu'] = $items1 + $adminItem + $items2;
		}
	}

	/**
	 * Remove upload tool from the toolbox
	 * because we already link to Special:UploadWizard from the main menu
	 * and because page tools should only refer to the current page
	 */
	public static function onSidebarBeforeOutput( Skin $skin, array &$sidebar ): void {
		unset( $sidebar['TOOLBOX']['upload'] );
	}

	/**
	 * Add links to the footer
	 */
	public static function onSkinAddFooterLinks( Skin $skin, string $key, array &$footerLinks ): void {
		if ( $key === 'places' ) {
			$policiesTitle = Title::newFromText( 'Policies', NS_PROJECT );
			$footerLinks['policies'] = $skin->makeLink( 'policies', [
				'text' => $skin->msg( 'appropedia-policies' )->text(),
				'href' => $policiesTitle->getLocalURL(),
			] );

			$contactTitle = Title::newFromText( 'Contact', NS_PROJECT );
			$footerLinks['contact'] = $skin->makeLink( 'contact', [
				'text' => $skin->msg( 'appropedia-contact' )->text(),
				'href' => $contactTitle->getLocalURL(),
			] );
		}
	}
}