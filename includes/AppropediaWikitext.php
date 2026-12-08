<?php

use MediaWiki\CommentStore\CommentStoreComment;
use MediaWiki\Content\ContentHandler;
use MediaWiki\Content\WikitextContent;
use MediaWiki\MediaWikiServices;
use MediaWiki\Page\WikiPage;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Storage\EditResult;
use MediaWiki\Title\Title;
use MediaWiki\User\User;
use MediaWiki\User\UserIdentity;

/**
 * This class fixes the wikitext of some pages
 * according to Appropedia standards for each namespace
 */
class AppropediaWikitext {

	/**
	 * This array will hold the fixes actually performed
	 * in order to generate an informative edit summary
	 */
	private static $fixes = [];

	/**
	 * This hook fires after each page save
	 * and triggers the fixes that will be performed by a bot account
	 */
	public static function onPageSaveComplete( WikiPage $wikiPage, UserIdentity $user, string $summary, int $flags, RevisionRecord $revisionRecord, EditResult $editResult ): void {

		// Prevent infinite loops
		$appropediaBot = MediaWikiServices::getInstance()->getMainConfig()->get( 'AppropediaBotAccount' );
		if ( $user->getName() === $appropediaBot ) {
			return;
		}

		// The main page is always an exception
		$title = $wikiPage->getTitle();
		if ( $title->isMainPage() ) {
			return;
		}

		// If a user reverts an edit done by this script, don't insist
		if ( $editResult->isRevert() ) {
			return;
		}

		// Only for wikitext
		$content = $wikiPage->getContent();
		if ( !( $content instanceof WikitextContent ) ) {
			return;
		}

		// Don't fix redirects
		if ( $title->isRedirect() ) {
			return;
		}

		// Don't fix new redirects either
		$wikitext = $content->getText();
		if ( preg_match( '/^#(.+ ?\[\[.+\]\])/', $wikitext ) ) {
			return;
		}

		// Do the fixes
		$fixed = self::fixWikitext( $wikitext, $title );

		// Check if anything changed
		if ( !self::$fixes || $fixed === null ) {
			return;
		}

		// Save the fixed wikitext
		self::saveWikitext( $fixed, $wikiPage, $appropediaBot );
	}

	/**
	 * Fix the given wikitext
	 */
	public static function fixWikitext( string $wikitext, Title $title ): string {
		$namespace = $title->getNamespace();
		switch ( $namespace ) {
			case NS_MAIN:
				$wikitext = self::fixContentPage( $wikitext, $title );
				break;
			case NS_USER:
				$wikitext = self::fixUserPage( $wikitext, $title );
				break;
			case NS_FILE:
				$wikitext = self::fixFilePage( $wikitext, $title );
				break;
			case NS_CATEGORY:
				$wikitext = self::fixCategoryPage( $wikitext, $title );
				break;
		}
		return $wikitext;
	}

	/**
	 * Fix the wikitext of a content page
	 */
	public static function fixContentPage( string $wikitext, Title $title ): string {

		// Don't touch automatic translations
		if ( preg_match( '/^{{Automatic translation notice/', $wikitext ) ) {
			return $wikitext;
		}

		// Append {{Page data}}
		if ( !preg_match( '/{{[Pp]age[_ ]data/', $wikitext ) ) {
			$wikitext .= "\n\n{{Page data}}";
			self::$fixes[] = 'Add [[Template:Page data]]';
		}

		return $wikitext;
	}

	/**
	 * Fix the wikitext of a user page
	 */
	public static function fixUserPage( string $wikitext, Title $title ): string {

		// Skip subpages
		if ( $title->isSubpage() ) {
			return $wikitext;
		}

		// Prepend {{User data}}
		if ( !preg_match( '/{{[Uu]ser[_ ]data/', $wikitext ) ) {
			$wikitext = "{{User data}}\n\n$wikitext";
			self::$fixes[] = 'Add [[Template:User data]]';
		}

		return $wikitext;
	}

	/**
	 * Fix the wikitext of a category page
	 */
	public static function fixCategoryPage( string $wikitext, Title $title ): string {

		// Prepend {{Category data}}
		if ( !preg_match( '/{{[Cc]ategory[_ ]data/', $wikitext ) ) {
			$wikitext = "{{Category data}}\n\n$wikitext";
			self::$fixes[] = 'Add [[Template:Category data]]';
		}

		return $wikitext;
	}

	/**
	 * Fix the wikitext of a file page
	 */
	public static function fixFilePage( string $wikitext, Title $title ): string {

		// This ugly contraption is here because Extension:UploadWizard has hard-coded
		// the structure of the file pages it creates, so we can't modify them via config
		// Therefore, we check every single page save and if it has the structure of
		// a file page created by UploadWizard, we transform it to our preferred structure
		if ( preg_match( "/=={{int:filedesc}}==
{{Information
\|description={{[a-z]+\|1= *(?<description>[^@]*?) *}}(\n\|Other fields 1={{Prompt\| *(?<prompt>[^@]*?) *}})?
\|date=(?<date>[^\n]*)
\|source=(?<source>[^\n]*)
\|author=(?<author>[^\n]*)
\|permission=(?<permission>[^\n]*)
\|other versions=(?<otherVersions>[^\n]*)
}}

=={{int:license-header}}==
{{(?<license>[^\n}]*)}}(\n{{PD\-algorithm}})?\n*(?<categories>[^@]*)/s", $wikitext, $matches ) ) {

			// Get data
			$description = $matches['description'];
			$prompt = $matches['prompt'];
			$date = $matches['date'];
			$source = $matches['source'];
			$author = $matches['author'];
			$permission = $matches['permission'];
			$otherVersions = $matches['otherVersions'];
			$license = $matches['license'];
			$categories = $matches['categories'];

			// Normalize data
			if ( $prompt ) {
				$description = "{{AI notice}}\n\n$description\n\nPrompt: $prompt";
			}

			if ( $date === 'Unknown' ) {
				$date = null;
			}

			if ( $author === 'Unknown' || $author === '{{Unknown|author}}' ) {
				$author = null;
			} else if ( preg_match( '/\[\[([^|]+)\|[^]]+\]\]/', $author, $matches ) ) {
				$author = $matches[1];
			}

			if ( $source === '{{own}}' ) {
				$source = 'Own work';
			}

			if ( $license === 'subst:uwl' || $license === 'Permission_pending' ) {
				$license = null;
			} else if ( preg_match( '/self\|(.*)/', $license, $matches ) ) {
				$license = strtoupper( $matches[1] );
			} else {
				$license = strtoupper( $license );
			}
			switch ( $license ) {
				case 'CC-ZERO':
					$license = 'CC0-1.0';
					break;
				case 'PD':
				case 'PD-US':
				case 'PD-USGOV':
					$license = 'Public domain';
					break;
				case 'FAIR USE':
					$license = 'Fair use';
					break;
			}

			$params = [
				'date' => $date,
				'author' => $author,
				'source' => $source,
				'license' => $license,
			];
			$params = array_filter( $params );

			// Build wikitext
			$wikitext = "$description\n\n{{File data";
			foreach ( $params as $param => $value ) {
				$wikitext .= "\n| $param = $value";
			}
			$wikitext .= "\n}}";
			if ( $categories ) {
				$wikitext .= "\n\n$categories";
			}
			self::$fixes[] = 'Fix file page';
		}

		// Fix file pages created with the visual editor
		// Most is done from LocalSettings.php
		// here we just delink the author
		if ( preg_match( '/\| author = \[\[([^|]+)\|[^]]+\]\]/', $wikitext ) ) {
			$wikitext = preg_replace( '/\| author = \[\[([^|]+)\|[^]]+\]\]/', '| author = $1', $wikitext );
			self::$fixes[] = 'Delink author';
		}

		// Fix file pages created via Special:Upload
		if ( preg_match( "/== Summary ==\n(.*)\n== Licensing ==\n{{(.*)}}/s", $wikitext, $matches ) ) {
			$description = trim( $matches[1] );
			$license = $matches[2];
			$wikitext = "$description\n\n{{File data\n| license = $license\n}}";
			self::$fixes[] = 'Fix file page';
		}

		// Append {{File data}}
		if ( !preg_match( '/{{[Ff]ile[_ ]data/', $wikitext ) ) {
			$wikitext .= "\n\n{{File data}}";
			self::$fixes[] = 'Add [[Template:File data]]';
		}

		return $wikitext;
	}

	public static function saveWikitext( string $wikitext, WikiPage $wikiPage, string $appropediaBot ): void {
		$appropediaBotUser = User::newSystemUser( $appropediaBot );
		$updater = $wikiPage->newPageUpdater( $appropediaBotUser );
		$title = $wikiPage->getTitle();
		$content = ContentHandler::makeContent( $wikitext, $title );
		$updater->setContent( 'main', $content );
		$summary = implode( ' + ', self::$fixes );
		$comment = CommentStoreComment::newUnsavedComment( $summary );
		$updater->saveRevision( $comment, EDIT_SUPPRESS_RC | EDIT_FORCE_BOT | EDIT_MINOR | EDIT_INTERNAL );
	}
}
