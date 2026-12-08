<?php

use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Skin\Skin;
use MediaWiki\Title\Title;
use SMW\DataItems\Blob;
use SMW\DIProperty;
use SMW\DIWikiPage;
use SMW\StoreFactory;

/**
 * This class adds different kinds of metadata to the HTML
 */
class AppropediaMetadata {

	/**
	 * Set head links and meta tags
	 */
	public static function onBeforePageDisplay( OutputPage $out, Skin $skin ): void {
		$out->addLink( [ 'rel' => 'manifest', 'href' => '/manifest.json' ] );
		$out->addLink( [ 'rel' => 'icon', 'type' => 'image/png', 'sizes' => '32x32', 'href' => '/logos/favicon-32x32.png' ] );
		$out->addLink( [ 'rel' => 'icon', 'type' => 'image/png', 'sizes' => '16x16', 'href' => '/logos/favicon-16x16.png' ] );

		$title = $skin->getTitle();

		if ( $title->isSubpage() ) {
			self::setSubpageTitle( $title, $out );
		}

		$action = $out->getActionName();
		if ( $action === 'view' && $title->exists() && $title->isContentPage() ) {
			self::setOpenGraphTags( $title, $out );
			self::setStructuredData( $title, $out );
		}

		self::setBasicTags( $title, $out );
	}

	/**
	 * Hide default breadcrumbs because we make our own
 	 */
	public static function onSkinSubPageSubtitle( &$subpages, Skin $skin, OutputPage $out ) {
		return false;
	}

	/**
	 * Make breadcrumbs directly in the title
	 *
	 * Important!!! This only works because of a one-line change to includes/Output/OutputPage.php
	 * that prevents MediaWiki from sanitizing the page title. This is the only change we've done
	 * to MediaWiki's source code and it's well worth the little maintenance overhead.
	 */
	private static function setSubpageTitle( Title $title, OutputPage $out ): void {
		$pageTitle = self::getDisplayTitle( $title ) ?? $title->getSubpageText();

		$linkRenderer = MediaWikiServices::getInstance()->getLinkRenderer();
		while ( $title->isSubpage() ) {
			$parent = $title->getBaseTitle();
			$displayTitle = self::getDisplayTitle( $parent );
			if ( $displayTitle ) {
				$parentText = $displayTitle;
			} elseif ( $parent->isSubpage() ) {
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
	 * Set or refine the title and description meta tags for SEO purposes
	 */
	private static function setBasicTags( Title $title, OutputPage $out ): void {
		$titleTag = $out->getHTMLTitle();
		$titleTag = strip_tags( $titleTag );
		$titleTag = html_entity_decode( $titleTag );

		// If the default title tag is too long, remove "Appropedia, the sustainability wiki"
		if ( mb_strlen( $titleTag ) > 65 ) {
			$titleTag = $out->getPageTitle();
			$titleTag = strip_tags( $titleTag );
			$titleTag = html_entity_decode( $titleTag );
		}

		$semanticTitle = self::getSemanticValue( $title, 'Page title tag' );
		if ( $semanticTitle ) {
			$titleTag = $semanticTitle;
		} else if ( $title->isSubpage() && !self::getDisplayTitle( $title ) )  {
			$titleTag = $title->getSubpageText();
		}

		$out->setHTMLTitle( $titleTag );
		$out->addMeta( 'title', $titleTag );

		$description = self::getSemanticValue( $title, 'Page description' );
		if ( $description ) {
			$out->addMeta( 'description', $description );
		}
	}

	/**
	 * Set Open Graph tags for SEO purposes
	 * @see https://ogp.me
	 */
	private static function setOpenGraphTags( Title $title, OutputPage $out ): void {
		$out->addMeta( 'og:site_name', 'Appropedia, the sustainability wiki' );
		$out->addMeta( 'og:type', 'article' );
		$out->addMeta( 'og:url', $title->getFullUrl() );

		$titleTag = self::getSemanticValue( $title, 'Page title tag' );
		if ( $titleTag ) {
			$out->addMeta( 'og:title', $titleTag );
		} else {
			$pageTitle = $out->getPageTitle();
			$pageTitle = strip_tags( $pageTitle );
			$pageTitle = html_entity_decode( $pageTitle );
			$out->addMeta( 'og:title', $pageTitle );
		}

		$image = self::getSemanticValue( $title, 'Page image' );
		if ( $image ) {
			$repoGroup = MediaWikiServices::getInstance()->getRepoGroup();
			$repo = $repoGroup->getLocalRepo();
			$file = $repo->newFile( $image );
			if ( $file && $file->exists() ) {
				$out->addMeta( 'og:image', $file->getFullUrl() );
			}
		}

		$description = self::getSemanticValue( $title, 'Page description' );
		if ( $description ) {
			$out->addMeta( 'og:description', $description );
		}
	}

	/**
	 * Set structured data for enriched search results
	 * @see https://developers.google.com/search/docs/appearance/structured-data/search-gallery
 	 */
	private static function setStructuredData( Title $title, OutputPage $out ): void {
		$elements = array_merge(
			self::getStructuredArticle( $title ),
			self::getStructuredBreadcrumb( $title ),
			self::getStructuredImages( $out )
		);
		$json = json_encode( $elements, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
		$out->addScript( '<script type="application/ld+json">' . $json . '</script>' );
	}

	/**
	 * Get the structured data for the current page
	 * @see https://developers.google.com/search/docs/appearance/structured-data/article
 	 */
	private static function getStructuredArticle( Title $title ): array {
		$article = [
			'@context' => 'https://schema.org',
    		'@type' => 'Article'
		];

		// Display title
		$article[ 'headline' ] = $title->getSubpageText();
		$displayTitle = self::getDisplayTitle( $title );
		if ( $displayTitle ) {
			$article[ 'headline' ] = html_entity_decode( strip_tags( $displayTitle ) );
		}

		// Publication date
		$revisionLookup = MediaWikiServices::getInstance()->getRevisionLookup();
		$firstRevision = $revisionLookup->getFirstRevision( $title );
		if ( $firstRevision ) {
			$timestamp = $firstRevision->getTimestamp();
			$timestamp = wfTimestamp( TS_ISO_8601, $timestamp );
			$article[ 'datePublished' ] = $timestamp;
		}

		// Modification date
		$touched = $title->getTouched();
		if ( $touched ) {
			$touched = wfTimestamp( TS_ISO_8601, $touched );
			$article[ 'dateModified' ] = $touched;
		}

		// Image
		$image = self::getSemanticValue( $title, 'Page image' );
		if ( $image ) {
			$repoGroup = MediaWikiServices::getInstance()->getRepoGroup();
			$repo = $repoGroup->getLocalRepo();
			$file = $repo->newFile( $image );
			if ( $file && $file->exists() ) {
				$article[ 'image' ] = $file->getFullUrl();
			}
		}

		// Authors
		$values = self::getSemanticValues( $title, 'Page authors' );
		if ( $values ) {
			$authors = [];
			$userFactory = MediaWikiServices::getInstance()->getUserFactory();
			foreach ( $values as $value ) {
				$user = $userFactory->newFromName( $value );
				if ( $user && $user->isRegistered() ) {
					$author = [
						'@type' => 'Person',
						'name' => $user->getRealName() ?: $value,
						'url' => $user->getUserPage()->getFullUrl()
					];
				} else {
					$author = [ 'name' => $value ];
				}
				$authors[] = $author;
			}
			$article[ 'author' ] = $authors;
		}

		return [ $article ];
	}

	/**
	 * Get the structured data for breadcrumb navigation
	 * @see https://developers.google.com/search/docs/appearance/structured-data/breadcrumb
 	 */
	private static function getStructuredBreadcrumb( Title $title ): array {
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
			$item = [ '@type' => 'ListItem' ];

			$item[ 'position' ] = $key + 1;

			$item[ 'name' ] = $title->getSubpageText();
			$displayTitle = self::getDisplayTitle( $title );
			if ( $displayTitle ) {
				$item[ 'name' ] = html_entity_decode( strip_tags( $displayTitle ) );
			}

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

	private const LICENSE_URLS = [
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

	/**
	 * Get the structured data for images
	 * @see https://developers.google.com/search/docs/appearance/structured-data/image-license-metadata
 	 */
	private static function getStructuredImages( OutputPage $out ): array {
		$images = [];
		$repoGroup = MediaWikiServices::getInstance()->getRepoGroup();
		$repo = $repoGroup->getLocalRepo();
		$fileOptions = $out->getFileSearchOptions();
		$fileNames = array_keys( $fileOptions );
		foreach ( $fileNames as $fileName ) {
			$file = $repo->newFile( $fileName );
			if ( !$file || !$file->exists() ) {
				continue;
			}

			$fileTitle = $file->getTitle();
			$fileLicense = self::getSemanticValue( $fileTitle, 'File license' );
			$fileLicenseUrl = $fileLicense ? ( self::LICENSE_URLS[ $fileLicense ] ?? null ) : null;
			$fileLicenseUrl = self::LICENSE_URLS[ $fileLicense ] ?? null;
			$fileAuthor = self::getSemanticValue( $fileTitle, 'File author' );
			if ( !$fileLicenseUrl && !$fileAuthor ) {
				continue;
			}

			$image = [
				'@context' => 'https://schema.org',
				'@type' => 'ImageObject',
				'acquireLicensePage' => 'https://www.appropedia.org/Appropedia:Licensing',
				'contentUrl' => $file->getFullUrl()
			];

			if ( $fileLicenseUrl ) {
				$image[ 'license' ] = $fileLicenseUrl;
			}

			if ( $fileAuthor ) {
				$image[ 'creator' ] = [ '@type' => 'Person', 'name' => $fileAuthor ];
				$image[ 'creditText' ] = 'by ' . $fileAuthor;
				$image[ 'copyrightNotice' ] = '© ' . $fileAuthor;
				if ( $fileLicense ) {
					$image[ 'copyrightNotice' ] .= ', licensed under ' . $fileLicense;
				}
			}

			$images[] = $image;
		}
		return $images;
	}

	/**
	 * Helper method to get an array of values for a semantic property
 	 */
	private static function getSemanticValues( Title $title, string $propertyLabel ): array {
		$values = [];
		$store = StoreFactory::getStore();
		$subject = DIWikiPage::newFromTitle( $title );
		$property = DIProperty::newFromUserLabel( $propertyLabel );
		$propertyValues = $store->getSemanticData( $subject )->getPropertyValues( $property );
		foreach ( $propertyValues as $propertyValue ) {
			if ( $propertyValue instanceof Blob ) {
				$values[] = $propertyValue->getString();
			}
			if ( $propertyValue instanceof DIWikiPage ) {
				$pageTitle = $propertyValue->getTitle();
				if ( $pageTitle ) {
					$values[] = $pageTitle->getText();
				}
			}
		}
		return $values;
	}

	/**
	 * Helper method to get a single value for a semantic property
 	 */
	private static function getSemanticValue( Title $title, string $propertyLabel ): ?string {
		$value = null;
		$values = self::getSemanticValues( $title, $propertyLabel );
		if ( $values ) {
			$value = $values[0];
		}
		return $value;
	}

	/**
	 * Helper method to get the display title of a given page
 	 */
	private static function getDisplayTitle( Title $title ): ?string {
		$displayTitle = null;
		$pageID = $title->getArticleID();
		$pageProps = MediaWikiServices::getInstance()->getPageProps();
		$properties = $pageProps->getProperties( $title, 'displaytitle' );
		if ( array_key_exists( $pageID, $properties ) ) {
			$displayTitle = $properties[ $pageID ];
		}
		return $displayTitle;
	}
}