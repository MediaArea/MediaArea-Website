<?php

namespace Tests\AppBundle\AssetMapper;

use AppBundle\AssetMapper\BundleAssetCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\AssetMapper\MappedAsset;

class BundleAssetCompilerTest extends TestCase
{
    /**
     * @param string $eol End of the lines of the bundle and of its assets
     */
    #[DataProvider('endOfLineProvider')]
    public function testCompileScripts($eol)
    {
        $assets = [
            'bundles/app/js/first.js' => new MappedAsset(
                'bundles/app/js/first.js',
                publicPath: '/assets/bundles/app/js/first-abc.js',
                content: 'var first = 1;'.$eol.'//# sourceMappingURL=first.js.map'.$eol,
            ),
            'bundles/app/js/second.js' => new MappedAsset(
                'bundles/app/js/second.js',
                publicPath: '/assets/bundles/app/js/second-def.js',
                content: 'var second = 2;'.$eol,
            ),
        ];
        $bundle = new MappedAsset(
            'bundles/app/js/main.bundle.js',
            '/project/src/AppBundle/Resources/public/js/main.bundle.js',
            '/assets/bundles/app/js/main.bundle.js',
        );
        $content = '/* Scripts served as a single file */'.$eol
            .'/* @include "bundles/app/js/first.js" */'.$eol
            .'/* @include "bundles/app/js/second.js" */'.$eol;

        $compiler = new BundleAssetCompiler();
        $this->assertTrue($compiler->supports($bundle));

        // Each line is replaced by the content of the asset, without the reference to its source map
        $this->assertSame(
            '/* Scripts served as a single file */'.$eol
                .'var first = 1;'.$eol.$eol.$eol
                .'var second = 2;'.$eol.$eol,
            $compiler->compile($content, $bundle, $this->getAssetMapper($assets))
        );
        $this->assertSame(array_values($assets), $bundle->getDependencies());
    }

    /**
     * @param string $eol End of the lines of the bundle and of its assets
     */
    #[DataProvider('endOfLineProvider')]
    public function testCompileStylesheets($eol)
    {
        $assets = [
            'bundles/app/css/base.css' => new MappedAsset(
                'bundles/app/css/base.css',
                publicPath: '/assets/bundles/app/css/base-abc.css',
                content: 'body { background: url(../images/background.png); }'.$eol
                    .'a { background: url("/images/absolute.png"); }'.$eol
                    .'/*# sourceMappingURL=base.css.map */'.$eol,
            ),
        ];
        $bundle = new MappedAsset(
            'bundles/app/css/main.bundle.css',
            '/project/src/AppBundle/Resources/public/css/main.bundle.css',
            '/assets/bundles/app/css/main.bundle.css',
        );
        $content = '/* @include "bundles/app/css/base.css" */'.$eol;

        $compiler = new BundleAssetCompiler();
        $this->assertTrue($compiler->supports($bundle));

        // The relative URLs are the ones from the directory of the asset
        $this->assertSame(
            'body { background: url("/assets/bundles/app/images/background.png"); }'.$eol
                .'a { background: url("/images/absolute.png"); }'.$eol.$eol.$eol,
            $compiler->compile($content, $bundle, $this->getAssetMapper($assets))
        );
    }

    /**
     * @param string $eol End of the lines of the bundle and of its assets
     */
    #[DataProvider('endOfLineProvider')]
    public function testCompileStylesheetsForTheLightTheme($eol)
    {
        $assets = [
            'bundles/app/css/base.css' => new MappedAsset(
                'bundles/app/css/base.css',
                publicPath: '/assets/bundles/app/css/base-abc.css',
                content: 'body { color: var(--ma-text, #333); }'.$eol
                    .'.menu { border: 1px solid var(--ma-border, rgba(0, 0, 0, 0.15)); }'.$eol
                    .'.tabs { border-color: var(--ma-border, #eee) var( --ma-border , #ddd ); }'.$eol
                    .'.nested { color: var(--ma-link, var(--ma-text, #000)); }'.$eol
                    .'.other { width: calc(100% - 10px); color: var(--without-value); }'.$eol,
            ),
        ];
        $bundle = new MappedAsset(
            'bundles/payment/css/invoice.bundle.css',
            '/project/src/PaymentBundle/Resources/public/css/invoice.bundle.css',
            '/assets/bundles/payment/css/invoice.bundle.css',
        );
        $content = '/* @include-light "bundles/app/css/base.css" */'.$eol;

        $compiler = new BundleAssetCompiler();
        $this->assertTrue($compiler->supports($bundle));

        // Each variable is replaced by its value, the one of the light theme
        $this->assertSame(
            'body { color: #333; }'.$eol
                .'.menu { border: 1px solid rgba(0, 0, 0, 0.15); }'.$eol
                .'.tabs { border-color: #eee #ddd; }'.$eol
                .'.nested { color: #000; }'.$eol
                .'.other { width: calc(100% - 10px); color: var(--without-value); }'.$eol.$eol,
            $compiler->compile($content, $bundle, $this->getAssetMapper($assets))
        );
    }

    public static function endOfLineProvider()
    {
        return [
            'LF' => ["\n"],
            'CR LF, as in a checkout on Windows' => ["\r\n"],
        ];
    }

    public function testCompileUnknownAsset()
    {
        $bundle = new MappedAsset(
            'bundles/app/js/main.bundle.js',
            '/project/src/AppBundle/Resources/public/js/main.bundle.js',
            '/assets/bundles/app/js/main.bundle.js',
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to find the asset "bundles/app/js/unknown.js"');

        (new BundleAssetCompiler())->compile(
            '/* @include "bundles/app/js/unknown.js" */'."\n",
            $bundle,
            $this->getAssetMapper([])
        );
    }

    public function testOtherAssetsAreNotSupported()
    {
        $asset = new MappedAsset('bundles/app/js/social.js', '/project/src/AppBundle/Resources/public/js/social.js');

        $this->assertFalse((new BundleAssetCompiler())->supports($asset));
    }

    /**
     * @param MappedAsset[] $assets Assets by logical path
     */
    private function getAssetMapper(array $assets)
    {
        $assetMapper = $this->createStub(AssetMapperInterface::class);
        $assetMapper->method('getAsset')->willReturnCallback(static fn (string $path) => $assets[$path] ?? null);

        return $assetMapper;
    }
}
