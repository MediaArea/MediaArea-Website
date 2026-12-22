<?php

namespace MediaInfoBundle\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ZZLastControllerTest extends WebTestCase
{
    public function testLocaleRedirect()
    {
        $client = static::createClient();

        $client->request('GET', '/MediaInfo');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));

        $client->request('GET', '/MediaInfo/Download');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo/Download'));

        $client->request('GET', '/MediaInfo/Download/Ubuntu');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo/Download/Ubuntu'));
    }

    public function testMIRedirect()
    {
        $client = static::createClient();

        // Without locale
        $client->request('GET', '/MI');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));

        $client->request('GET', '/MI/');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));

        $client->request('GET', '/MI/Download');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo/Download'));

        $client->request('GET', '/MI/Download/Ubuntu');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo/Download/Ubuntu'));

        // With locale
        $client->request('GET', '/en/MI');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));

        $client->request('GET', '/en/MI/');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));

        $client->request('GET', '/en/MI/Download');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo/Download'));

        $client->request('GET', '/en/MI/Download/Ubuntu');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo/Download/Ubuntu'));
    }

    public function testNotFound()
    {
        $client = static::createClient();

        // Without locale
        $client->request('GET', '/test');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));
        $client->followRedirect();
        $this->assertEquals(200, $client->getResponse()->getStatusCode());

        $client->request('GET', '/test/test');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));

        // With locale
        $client->request('GET', '/en/MediaInfo/Prices');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));
    }

    /**
     * An unknown page is redirected to the closest existing page above it.
     */
    #[DataProvider('unknownPages')]
    public function testNotFoundUnderAPage(string $url, string $target)
    {
        $client = static::createClient();

        $client->request('GET', $url);
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect($target));
        $client->followRedirect();
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
    }

    public static function unknownPages(): array
    {
        return [
            ['/LeaveSD/nothing', '/LeaveSD'],
            ['/LeaveSD/man', '/LeaveSD'],
            ['/embARC/man', '/embARC'],
            ['/DVRescue/nothing', '/DVRescue'],
            ['/DVRescue/Download/Mageia', '/DVRescue/Download'],
            ['/DVRescue/Download/RHEL', '/DVRescue/Download'],
            ['/DVRescue/Download/SLE', '/DVRescue/Download'],
            ['/DVRescue/Download/openSUSE', '/DVRescue/Download'],
            ['/DVRescue/Download/nothing/nothing', '/DVRescue/Download'],
            ['/MediaConch/nothing?page=1', '/MediaConch'],
            ['/en/Repos/nothing', '/en/Repos'],
            ['/en/MediaInfo/nothing', '/en/MediaInfo'],
            ['/en/MediaInfo/nothing/nothing', '/en/MediaInfo'],
            ['/en/MediaInfo/Download/nothing', '/en/MediaInfo/Download'],
            ['/en/MediaInfo/Support/nothing/nothing', '/en/MediaInfo/Support'],
            ['/fr/MediaInfo/Download/nothing', '/fr/MediaInfo/Download'],
        ];
    }

    /**
     * No redirection to another website.
     */
    public function testNotFoundWithTwoSlashes()
    {
        $client = static::createClient();

        $client->request('GET', 'http://localhost//example.org/nothing/nothing');
        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/en/MediaInfo'));
    }

    public function testRemoveTrailingSlash()
    {
        $client = static::createClient();

        $client->request('GET', '/test/');
        $this->assertEquals(301, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/test'));

        $client->request('GET', '/test/test/');
        $this->assertEquals(301, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/test/test'));

        $client->request('GET', '/https://test.com/');
        $this->assertEquals(404, $client->getResponse()->getStatusCode());

        $client->request('GET', '/test>test/');
        $this->assertEquals(404, $client->getResponse()->getStatusCode());
    }
}
