# Extension:Appropedia

Extension:Appropedia contains all PHP code specific to Appropedia.

Many features that were developed specifically for Appropedia have been turned into standalone extensions. However, some features are so specific that cannot be turned into extensions, so we clump them all together in this extension:

* [AppropediaArraymap](AppropediaArraymap.php) - Defines the #arraymap parser function
* [AppropediaCategories](AppropediaCategories.php) - Handles automatic categorization for [Appropedia's admin panel](https://www.appropedia.org/Appropedia:Admin_panel)
* [AppropediaLinks](AppropediaLinks.php) - Makes "external" links pointing to Appropedia display as internal links
* [AppropediaLua](AppropediaLua.php) - Appropedia's Lua library for [Appropedia's Lua module](https://www.appropedia.org/Module:Appropedia)
* [AppropediaMessages](AppropediaMessages.php) - Handles custom interface messages, localized from [Appropedia's project at TranslateWiki](https://translatewiki.net/wiki/Translating:Appropedia)
* [AppropediaNavigation](AppropediaNavigation.php) - Customizes Appropedia's sidebar and footer
* [AppropediaPDF](AppropediaPDF.php) - REST API endpoint that returns a PDF containing a specified set of pages, using the [wkhtmltopdf](https://wkhtmltopdf.org/usage/wkhtmltopdf.txt) library
* [AppropediaOKH](AppropediaOKH.php) - REST API endpoint that returns a YAML file containing the [Open Know How Manifest](https://github.com/iop-alliance/OpenKnowHow/blob/master/src/schema/okh.schema.json) for a given project
* [AppropediaSearch](AppropediaSearch.php) - Customizes Appropedia's UX/UI at [Special:Search](https://www.appropedia.org/Special:Search)
* [AppropediaWikitext](AppropediaWikitext.php) - Forces Appropedia's wikitext conventions after every edit (like adding {{[Page data](https://www.appropedia.org/Template:Page_data)}} to content pages)

This extension also contains a few custom maintenance scripts:

* [addLicense](maintenance/addLicense.php) - Adds a license to {{Page data}} according to the year when the page was created
* [deleteBrokenRedirects](maintenance/deleteBrokenRedirects.php) - Deletes all [broken redirects](https://www.appropedia.org/Special:BrokenRedirects)
* [deleteDuplicateFiles](maintenance/deleteDuplicateFiles.php) - Deletes all [duplicate files](https://www.appropedia.org/Special:ListDuplicatedFiles)
* [deleteUnusedRedirects](maintenance/deleteUnusedRedirects.php) - Deletes all unused redirects (redirects with no incoming links)
* [fixWikitext](maintenance/fixWikitext.php) - Forces Appropedia's wikitext conventions on all pages
* [generateKiwixList](maintenance/generateKiwixList.php) - Generates [kiwix.tsv](https://www.appropedia.org/kiwix.tsv) for use by the [Kiwix scraper](https://farm.openzim.org/recipes/appropedia_en_all/config)
* [generateOpenKnowHowManifests](maintenance/generateOpenKnowHowManifests.php) - Generates an Open Know How Manifest for each project in Appropedia and then generates [list.json](https://www.appropedia.org/manifests/list.json) for use by scrapers
* [removeRedundantDisplayTitles](maintenance/removeRedundantDisplayTitles.php) - Remove the "title" parameter from {{Page data}} when it is identical to the real title of the page
