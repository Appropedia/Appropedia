<?php

use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use SMW\DataItems\Property;
use SMW\DataItems\WikiPage;
use SMW\DIWikiPage;
use SMW\StoreFactory;

/**
 * This class adds different kinds of metadata to the HTML
 */
class AppropediaMetadata {

	/**
	 * Set head links and meta tags
	 */
	public static function onBeforePageDisplay( OutputPage $out, Skin $skin ) {
		$out->addLink( [ 'rel' => 'manifest', 'href' => '/manifest.json' ] );
		$out->addLink( [ 'rel' => 'icon', 'type' => 'image/png', 'sizes' => '32x32', 'href' => '/logos/favicon-32x32.png' ] );
		$out->addLink( [ 'rel' => 'icon', 'type' => 'image/png', 'sizes' => '16x16', 'href' => '/logos/favicon-16x16.png' ] );
		self::setSubpageTitle( $out, $skin );
		self::setTitleTags( $out, $skin );
		self::setDescriptionTag( $out, $skin );
		self::setOpenGraphTags( $out, $skin );
		self::setStructuredData( $out, $skin );
	}

	/**
	 * Link subpages to their parent pages directly from the title in a breadcrumb-style
	 *
	 * Important!!! This only works because of a one-line change to includes/Output/OutputPage.php
	 * that prevents MediaWiki from sanitizing the page title. This is the only change we've done
	 * to MediaWiki's source code and it's well worth the little maintenance overhead.
	 */
	public static function setSubpageTitle( OutputPage $out, Skin $skin ) {
		$title = $skin->getTitle();
		if ( !$title->isSubpage() ) {
			return;
		}

		// Prioritize the display title
		$services = MediaWikiServices::getInstance();
		$pageID = $title->getArticleID();
		$pageProps = $services->getPageProps();
		$properties = $pageProps->getProperties( $title, 'displaytitle' );
		if ( array_key_exists( $pageID, $properties ) ) {
			$pageTitle = $properties[ $pageID ];
		} else {
			$pageTitle = $title->getSubpageText();
		}

		$linkRenderer = $services->getLinkRenderer();
		while ( $title->isSubpage() ) {
			$parent = $title->getBaseTitle();
			$parentID = $parent->getArticleID();
			$parentProps = $services->getPageProps();
			$parentProperties = $parentProps->getProperties( $parent, 'displaytitle' );
			if ( array_key_exists( $parentID, $parentProperties ) ) {
				$parentText = $parentProperties[ $parentID ];
			} else if ( $parent->isSubpage() ) {
				$parentText = $parent->getSubpageText();
			} else {
				$parentText = $parent->getFullText();
			}
			if ( $parent->exists() ) {
				$parentLink = $linkRenderer->makeLink( $parent, $parentText );
				$pageTitle = $parentLink . '<span style="margin: 0 .3em;">/</span>' . $pageTitle;
			} else {
				$pageTitle = $parentText . '/' . $pageTitle;
			}
			$title = $parent;
		}

		$out->setPageTitle( $pageTitle );
	}

	/**
	 * Hide the default breadcrumbs because we make our own
 	 */
	public static function onSkinSubPageSubtitle( &$subpages, Skin $skin, OutputPage $out ) {
		return false;
	}

	/**
	 * Set or refine the title meta tags for SEO purposes
	 */
	public static function setTitleTags( OutputPage $out, Skin $skin ) {

		// If the 'Page title tag' semantic property is set, just use it and be done
		$title = $skin->getTitle();
		if ( $title->isContentPage() ) {
			$property = Property::newFromUserLabel( 'Page title tag' );
			$subject = WikiPage::newFromText( $title );
			$store = StoreFactory::getStore();
			$data = $store->getSemanticData( $subject );
			$values = $data->getPropertyValues( $property );
			if ( $values ) {
				$titleTag = array_shift( $values );
				$out->setHTMLTitle( $titleTag );
				$out->addMeta( 'title', $titleTag );
				$out->addMeta( 'og:title', $titleTag );
				return;
			}
		}

		// Set the <meta name="title"> and <meta name="og:title"> tags
		$pageTitle = $out->getPageTitle();
		$pageTitle = strip_tags( $pageTitle );
		$pageTitle = html_entity_decode( $pageTitle );
		$out->addMeta( 'title', $pageTitle );
		$out->addMeta( 'og:title', $pageTitle );

		// If the default <title> tag is too long, remove "Appropedia, the sustainability wiki"
		$htmlTitle = $out->getHTMLTitle();
		if ( strlen( $htmlTitle ) > 65 ) {
			$out->setHTMLTitle( $pageTitle );
		}
	}

	/**
	 * Set the description meta tag for SEO purposes
	 */
	public static function setDescriptionTag( OutputPage $out, Skin $skin ) {
		$title = $skin->getTitle();
		if ( $title->isContentPage() ) {
			$property = Property::newFromUserLabel( 'Page description' );
			$subject = WikiPage::newFromText( $title );
			$store = StoreFactory::getStore();
			$data = $store->getSemanticData( $subject );
			$values = $data->getPropertyValues( $property );
			if ( $values ) {
				$description = array_shift( $values );
				$out->addMeta( 'description', $description );
			}
		}
	}

	/**
	 * Set Open Graph tags for SEO purposes
	 * @see https://ogp.me/
	 */
	public static function setOpenGraphTags( OutputPage $out, Skin $skin ) {
		$out->addMeta( 'og:site_name', 'Appropedia, the sustainability wiki' );
		$title = $skin->getTitle();
		if ( $title->isContentPage() ) {
			$out->addMeta( 'og:type', 'article' );
		}
	}

	/**
	 * Set structured data for enriched search results
	 * @see https://developers.google.com/search/docs/appearance/structured-data/search-gallery
 	 */
	public static function setStructuredData( OutputPage $out, Skin $skin ) {
		$action = $out->getActionName();
		if ( $action !== 'view' ) {
			return;
		}
		$title = $skin->getTitle();
		if ( !$title->isContentPage() ) {
			return;
		}
		$elements = array_merge(
			self::getStructuredArticle( $title ),
			self::getStructuredBreadcrumb( $title ),
			self::getStructuredImages( $out )
		);
		$json = json_encode( $elements, JSON_UNESCAPED_SLASHES );
		$out->addScript( '<script type="application/ld+json">' . $json . '</script>' );
	}

	/**
	 * Get the structured data for the current page
	 * @see https://developers.google.com/search/docs/appearance/structured-data/article
 	 */
	public static function getStructuredArticle( $title ) {
		$article = [
			'@context' => 'https://schema.org',
    		'@type' => 'Article',
    		'headline' => $title->getSubpageText()
		];

		// Publication date
		$services = MediaWikiServices::getInstance();
		$revisionLookup = $services->getRevisionLookup();
		$firstRevision = $revisionLookup->getFirstRevision( $title );
		$timestamp = $firstRevision->getTimestamp();
		$timestamp = wfTimestamp( TS_ISO_8601, $timestamp );
		$article[ 'datePublished' ] = $timestamp;

		// Modification date
		$timestamp = $title->getTouched();
		$timestamp = wfTimestamp( TS_ISO_8601, $timestamp );
		$article[ 'dateModified' ] = $timestamp;

		$subject = DIWikiPage::newFromTitle( $title );
		$store = StoreFactory::getStore();
		$data = $store->getSemanticData( $subject );

		// Image
		$property = Property::newFromUserLabel( 'Page image' );
		$values = $data->getPropertyValues( $property );
		if ( $values ) {
			$value = array_shift( $values ); // Each page should have only one main image
			$fileTitle = $value->getTitle();
			$group = $services->getRepoGroup();
			$repo = $group->getLocalRepo();
			$file = $repo->newFile( $fileTitle );
			$article[ 'image' ] = $file->getFullUrl();
		}

		// Authors
		$authors = [];
		$userFactory = $services->getUserFactory();
		$property = Property::newFromUserLabel( 'Page authors' );
		$values = $data->getPropertyValues( $property );
		foreach ( $values as $value ) {
			$name = $value->getTitle()->getText();
			$user = $userFactory->newFromName( $name );
			if ( $user && $user->isRegistered() ) {
				$author = [
					'@type' => 'Person',
					'name' => $user->getRealName() ?: $name,
					'url' => $user->getUserPage()->getFullURL()
				];
			} else {
				$author = [ 'name' => $name ];
			}
			$authors[] = $author;
		}
		$article[ 'author' ] = $authors;

		return [ $article ];
	}

	/**
	 * Get the structured data for breadcrumb navigation
	 * @see https://developers.google.com/search/docs/appearance/structured-data/breadcrumb
 	 */
	public static function getStructuredBreadcrumb( $title ) {
		if ( !$title->isSubpage() ) {
			return [];
		}

		// First get all the titles in the breadcrumb chain
		$titles = [ $title ];
		while ( $title->isSubpage() ) {
			$parent = $title->getBaseTitle();
			$title = $parent;
			$titles[] = $title;
		}

		// Then make an item for each
		$items = [];
		$titles = array_reverse( $titles );
		foreach ( $titles as $key => $title ) {
			$item = [
				'@type' => 'ListItem',
				'position' => $key + 1,
				'name' => $title->getSubpageText()
			];
			if ( $key !== array_key_last( $titles ) ) {
				$item[ 'item' ] = $title->getFullUrl();
			}
			$items[] = $item;
		}

		$breadcrumb = [
			'@context' => 'https://schema.org',
			'@type' => 'BreadcrumbList',
			'itemListElement' => $items
		];
		return [ $breadcrumb ];
	}

	/**
	 * Get the structured data for images
	 * @see https://developers.google.com/search/docs/appearance/structured-data/image-license-metadata
 	 */
	public static function getStructuredImages( OutputPage $out ) {
		$images = [];
		$licenses = [
			'CC-BY-SA-4.0' => 'https://creativecommons.org/licenses/by-sa/4.0/',
			'CC-BY-SA-3.0' => 'https://creativecommons.org/licenses/by-sa/3.0/',
			'CC-BY-SA-2.0' => 'https://creativecommons.org/licenses/by-sa/2.0/',
			'CC-BY-NC-SA-4.0' => 'https://creativecommons.org/licenses/by-nc-sa/4.0/',
			'CC-BY-NC-SA-3.0' => 'https://creativecommons.org/licenses/by-nc-sa/3.0/',
			'CC-BY-NC-SA-2.0' => 'https://creativecommons.org/licenses/by-nc-sa/2.0/',
			'CC-BY-4.0' => 'https://creativecommons.org/licenses/by/4.0/',
			'CC-BY-3.0' => 'https://creativecommons.org/licenses/by/3.0/',
			'CC-BY-2.5' => 'https://creativecommons.org/licenses/by/2.5/',
			'CC-BY-2.0' => 'https://creativecommons.org/licenses/by/2.0/',
			'CC0-1.0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
			'CERN-OHL-S' => 'https://ohwr.org/cern_ohl_s_v2.pdf',
			'MIT' => 'https://mit-license.org/',
			'GPL' => 'https://www.gnu.org/licenses/gpl-2.0.html',
			'LGPL' => 'https://www.gnu.org/licenses/lgpl-3.0.html',
			'GFDL' => 'https://www.gnu.org/licenses/fdl-1.3.html',
			'Public domain' => 'https://en.wikipedia.org/wiki/Public_domain',
			'Fair use' => 'https://en.wikipedia.org/wiki/Fair_use',
			'Copyright' => 'https://en.wikipedia.org/wiki/Copyright',
		];
		$services = MediaWikiServices::getInstance();
		$group = $services->getRepoGroup();
		$repo = $group->getLocalRepo();
		$fileOptions = $out->getFileSearchOptions();
		$fileNames = array_keys( $fileOptions );
		foreach ( $fileNames as $fileName ) {
			$file = $repo->newFile( $fileName );

			$image = [
				'@context' => 'https://schema.org',
				'@type' => 'ImageObject',
				'acquireLicensePage' => 'https://www.appropedia.org/Appropedia:Licensing',
				'contentUrl' => $file->getFullUrl()
			];

			$title = Title::newFromText( $fileName, NS_FILE );
			$subject = DIWikiPage::newFromTitle( $title );
			$store = StoreFactory::getStore();
			$data = $store->getSemanticData( $subject );

			$property = Property::newFromUserLabel( 'File license' );
			$values = $data->getPropertyValues( $property );
			if ( $values ) {
				$first = array_shift( $values ); // Only support the first license
				$license = $first->getString();
				if ( isset( $licenses[ $license ] ) ) {
					$image[ 'license' ] = $licenses[ $license ];
				}
			}

			$property = Property::newFromUserLabel( 'File author' );
			$values = $data->getPropertyValues( $property );
			if ( $values ) {
				$first = array_shift( $values ); // Only support the first author
				$author = $first->getString();
				$image[ 'creator' ] = [ '@type' => 'Person', 'name' => $author ];
				$image[ 'creditText' ] = 'by ' . $author;
				$image[ 'copyrightNotice' ] = '© ' . $author;
				if ( isset( $license ) ) {
					$image[ 'copyrightNotice' ] .= ', licensed under ' . $license;
				}
			}

			$images[] = $image;
		}
		return $images;
	}
}