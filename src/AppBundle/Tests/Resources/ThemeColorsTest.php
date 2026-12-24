<?php

namespace Tests\AppBundle\Resources;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * The colours of the dark theme are variables: colors.css gives them, the stylesheets and the templates use them as
 * var(--ma-name, colour of the light theme).
 */
class ThemeColorsTest extends TestCase
{
    private const COLORS = 'src/AppBundle/Resources/public/css/colors.css';

    public function testTheTwoListsOfColorsAreTheSame()
    {
        // One list for the dark theme of the system, one for the dark theme chosen by the visitor
        $lists = self::getLists();

        $this->assertCount(2, $lists);
        $this->assertNotEmpty($lists[0]);
        $this->assertSame($lists[0], $lists[1]);
    }

    public function testEachVariableUsedIsInTheListAndHasAColorForTheLightTheme()
    {
        $used = [];
        foreach (self::getFiles() as $file) {
            // Without the comments, which tell how the variables are written
            $content = preg_replace('{/\*.*?\*/}s', '', $file->getContents());

            // Without the colour of the light theme, the light theme would have no colour at all
            $this->assertDoesNotMatchRegularExpression('/var\(\s*--ma-[\w-]+\s*\)/', $content, $file->getPathname());

            preg_match_all('/var\(\s*(--ma-[\w-]+)\s*,/', $content, $matches);
            $used = array_merge($used, $matches[1]);
        }
        $used = array_values(array_unique($used));
        $listed = array_keys(self::getLists()[0]);
        sort($used);
        sort($listed);

        // A variable which is not in the list has the colour of the light theme in the dark theme,
        // a variable of the list which is not used is to remove
        $this->assertSame($listed, $used);
    }

    /**
     * @return array[] Colours by name of variable, for each list of colors.css
     */
    private static function getLists()
    {
        $content = file_get_contents(self::getProjectDir().'/'.self::COLORS);
        $content = preg_replace('{/\*.*?\*/}s', '', $content);

        $lists = [];
        preg_match_all('/\{([^{}]*--ma-[^{}]*)\}/', $content, $blocks);
        foreach ($blocks[1] as $block) {
            preg_match_all('/(--ma-[\w-]+)\s*:\s*([^;]+);/', $block, $declarations);
            $lists[] = array_combine($declarations[1], array_map('trim', $declarations[2]));
        }

        return $lists;
    }

    /**
     * @return Finder Stylesheets and templates of the site
     */
    private static function getFiles()
    {
        $projectDir = self::getProjectDir();

        return (new Finder())
            ->files()
            ->in([$projectDir.'/src', $projectDir.'/app/Resources/views'])
            ->name(['*.css', '*.twig'])
            ->notPath(self::COLORS);
    }

    private static function getProjectDir()
    {
        return \dirname(__DIR__, 4);
    }
}
