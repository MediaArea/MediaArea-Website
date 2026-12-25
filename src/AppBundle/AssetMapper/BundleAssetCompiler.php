<?php

namespace AppBundle\AssetMapper;

use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\Compiler\AssetCompilerInterface;
use Symfony\Component\AssetMapper\MappedAsset;
use Symfony\Component\Filesystem\Path;

/**
 * Serves several stylesheets or several scripts as a single file.
 *
 * A "*.bundle.css" or "*.bundle.js" file lists the assets it is made of, one per line:
 *
 *     /* @include "bundles/app/js/jquery.min.js" *\/
 *
 * Each line is replaced by the content of the asset. The lines may end with CR LF, as in a checkout on Windows.
 *
 * A stylesheet may be included for the light theme only:
 *
 *     /* @include-light "bundles/app/css/base.css" *\/
 *
 * Each var(--name, value) of the asset is then replaced by its value, which is the one of the light theme (the dark
 * theme gives a value to the variable, see colors.css). For what is rendered by a tool which does not know the
 * variables of CSS: the PDF invoices, made by mPDF.
 */
class BundleAssetCompiler implements AssetCompilerInterface
{
    private const INCLUDE_PATTERN = '{^[ \t]*/\* @include(-light)? "([^"]+)" \*/[ \t]*(?=\r?$)}m';
    private const SOURCE_MAP_PATTERN = '{^[ \t]*(?://|/\*)[#@] sourceMappingURL=\S+(?:[ \t]*\*/)?[ \t]*(?=\r?$)}m';
    private const RELATIVE_URL_PATTERN = '{url\(\s*+(["\']?)(?!/|\#|%23|data:|https?:)([^"\')\s]++)\1\s*+\)}';
    // var(--name, value), the value may hold parentheses as in rgba(0, 0, 0, 0.15)
    private const VARIABLE_PATTERN = '{var\(\s*--[\w-]+\s*,\s*((?:[^()]++|\((?:[^()]++|\([^()]*+\))*+\))*+)\)}';

    public function supports(MappedAsset $asset): bool
    {
        return 1 === preg_match('/\.bundle\.(css|js)$/', $asset->sourcePath);
    }

    /**
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    public function compile(string $content, MappedAsset $asset, AssetMapperInterface $assetMapper): string
    {
        return preg_replace_callback(self::INCLUDE_PATTERN, function (array $matches) use ($asset, $assetMapper) {
            $included = $assetMapper->getAsset($matches[2]);
            if (null === $included) {
                throw new \RuntimeException(sprintf(
                    'Unable to find the asset "%s" included in "%s".',
                    $matches[2],
                    $asset->sourcePath
                ));
            }

            // The bundle changes when one of its assets changes
            $asset->addDependency($included);

            $includedContent = $included->content ?? file_get_contents($included->sourcePath);

            // The source map of the asset is not the one of the bundle
            $includedContent = preg_replace(self::SOURCE_MAP_PATTERN, '', $includedContent);

            if ('css' === $asset->publicExtension) {
                // The relative URLs are the ones from the directory of the asset
                $directory = \dirname($included->publicPath);
                $includedContent = preg_replace_callback(
                    self::RELATIVE_URL_PATTERN,
                    static fn (array $url) => 'url("'.Path::join($directory, $url[2]).'")',
                    $includedContent
                );
            }

            if ('' !== $matches[1]) {
                // The values of the light theme in place of the variables, the ones inside a value included
                do {
                    $includedContent = preg_replace_callback(
                        self::VARIABLE_PATTERN,
                        static fn (array $variable) => trim($variable[1]),
                        $includedContent,
                        -1,
                        $count
                    );
                } while ($count > 0);
            }

            return $includedContent;
        }, $content);
    }
}
