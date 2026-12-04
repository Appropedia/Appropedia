<?php

use MediaWiki\Context\RequestContext;

/**
 * This class localizes various interface messages
 *
 * We use this class rather than editing the MediaWiki namespace
 * because editing the MediaWiki namespace only changes one language at a time,
 * whereas this class changes all languages at once
 * and also sends the messages for translation to translatewiki.net
 * @see https://translatewiki.net/wiki/Translating:Appropedia
 *
 * Note! When calling wfMessage, we specify the language code to prevent T302754
 */
class AppropediaMessages {

	public static function onMessagesPreLoad( string $title, string|bool &$message, string $code ): void {
		if ( $code === 'qqx' ) {
			return;
		}

		$parts = explode( '/', $title );
		$key = strtolower( $parts[0] );

		switch ( $key ) {
			case 'pagetitle':
				$message = wfMessage( 'appropedia-page-title' )->inLanguage( $code )->plain();
				break;

			// Remove unwanted elements from the footer
			// @see https://phabricator.wikimedia.org/T435469
			case 'privacy':
			case 'disclaimers':
				$message = '-';
				break;
			case 'lastmodifiedat':
			case 'retrievedfrom': // Print mode
				$message = '';
				break;

			// Hide these messages by making them empty
			// because there's no easy way to target them via CSS
			case 'newarticletext': // Useless and confusing message when creating a new page
			case 'createacct-username-help': // Special:CreateAccount
			case 'createacct-useuniquepass': // Special:CreateAccount
			case 'prefs-help-realname': // Special:CreateAccount and Special:Preferences
			case 'upload-form-label-not-own-work-local-generic-local': // Upload dialog in Extension:VisualEditor
				$message = '';
				break;

			case 'copyrightwarning':
				$message = wfMessage( 'appropedia-page-edit-warning' )->inLanguage( $code )->plain();
				break;

			case 'anoneditwarning':
				$message = wfMessage( 'appropedia-anon-edit-warning' )->inLanguage( $code )->plain();
				break;

			case 'editnotice-2':
				$context = RequestContext::getMain();
				$pageTitle = $context->getTitle();
				$userPage = $context->getUser()->getUserPage();
				if ( !$pageTitle || !$userPage ) {
					break;
				}
				$root = $pageTitle->getRootTitle();
				if ( $root->equals( $userPage ) || !$root->canHaveTalkPage() ) {
					break;
				}
				$link = $root->getTalkPage()->getFullURL( [ 'action' => 'edit', 'section' => 'new' ] );
				$message = wfMessage( 'appropedia-user-edit-warning', $link )->inLanguage( $code )->plain();
				break;

			case 'noarticletext':
				$pageTitle = RequestContext::getMain()->getTitle();
				if ( !$pageTitle ) {
					break;
				}
				$namespace = $pageTitle->getNamespace();
				$action = in_array( $namespace, [ NS_MAIN, NS_USER, NS_PROJECT, NS_HELP ], true ) ? 'veaction' : 'action';
				$preload = ( $namespace === NS_USER && !$pageTitle->isSubpage() ) ? 'Preload:User' : null;
				$link = $pageTitle->getFullURL( [ $action => 'edit', 'preload' => $preload ] );
				$text = wfMessage( 'appropedia-create-page' )->inLanguage( $code )->escaped();
				$button = '<span class="cdx-button cdx-button--fake-button--enabled cdx-button--action-progressive cdx-button--weight-primary">' . $text . '</span>';
				$message = "[$link $button]";
				break;

			case 'welcomecreation-msg':
				$userPage = RequestContext::getMain()->getUser()->getUserPage();
				if ( !$userPage ) {
					break;
				}
				$link = $userPage->getFullURL( [ 'veaction' => 'edit', 'preload' => 'Preload:User' ] );
				$text = wfMessage( 'appropedia-create-user-page' )->inLanguage( $code )->escaped();
				$button = '<span class="cdx-button cdx-button--fake-button--enabled cdx-button--action-progressive cdx-button--weight-primary">' . $text . '</span>';
				$message = "[$link $button]";
				break;

			// Special:UploadWizard
			case 'mwe-upwiz-add-file-0-free':
				$message = wfMessage( 'appropedia-select-files' )->inLanguage( $code )->plain();
				break;
			case 'mwe-upwiz-source-ownwork-purpose-option-personal-warning':
			case 'mwe-upwiz-source-ownwork-origin-option-others-freelicense':
			case 'mwe-upwiz-source-ownwork-origin-option-others-copyrighted-warning-text':
			case 'mwe-upwiz-source-ownwork-origin-option-others-unknown-warning-text':
			case 'mwe-upwiz-source-ownwork-origin-option-ai':
			case 'mwe-upwiz-license-unknown-warning':
			case 'mwe-upwiz-license-unknown-subhead':
				$message = wfMessage( 'appropedia-' . $key )->inLanguage( $code )->plain();
				break;

			// Upload dialog in Extension:VisualEditor
			case 'upload-form-label-not-own-work-message-generic-local':
				$message = wfMessage( 'appropedia-not-own-work', 'Special:UploadWizard' )->inLanguage( $code )->plain();
				break;

			// Extension:CategoryTree
			case 'categorytree-member-num':
				$message = '($4)';
				break;
		}
	}
}
