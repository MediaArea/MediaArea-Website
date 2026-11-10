<?php

namespace UserBundle\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use UserBundle\Lib\UserManager;

class UserControllerTest extends WebTestCase
{
    /**
     * @var string|null Name of the guest user created by the test
     */
    private $guest;

    protected function tearDown(): void
    {
        if (null !== $this->guest && static::$booted) {
            $userManager = static::getContainer()->get(UserManager::class);
            $user = $userManager->findUserByUsername($this->guest);
            if (null !== $user) {
                $userManager->deleteUser($user);
            }
        }

        parent::tearDown();
    }

    public function testGuestRegisterNotConnected()
    {
        $client = static::createClient();

        $client->request('GET', '/guest/register');

        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('http://localhost/login'));
    }

    public function testGuestRegisterRefused()
    {
        $client = static::createClient();

        // A page of MediaConchOnline makes a guest user of the visitor
        $client->request('GET', '/MediaConchOnline/checker');
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->guest = explode(':', $client->getCookieJar()->get('guest')->getValue())[0];

        $crawler = $client->request('GET', '/guest/register');
        $this->assertEquals(200, $client->getResponse()->getStatusCode());

        $form = $crawler->selectButton('Register')->form();
        $name = $form->getFormNode()->getAttribute('name');
        $form->setValues(array(
            $name.'[email]' => 'guesttest@mediaarea.net',
            $name.'[username]' => 'guesttest',
            $name.'[plainPassword][first]' => 'a password',
            $name.'[plainPassword][second]' => 'another password',
        ));
        $crawler = $client->submit($form);

        // The form is displayed again, with what the visitor entered
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $form = $crawler->selectButton('Register')->form();
        $this->assertEquals('guesttest', $form->get($name.'[username]')->getValue());

        // The visitor is still the guest user, who is not changed: the corrected form can be sent
        $client->request('GET', '/guest/register');
        $this->assertEquals(200, $client->getResponse()->getStatusCode());

        $userManager = static::getContainer()->get(UserManager::class);
        $this->assertNull($userManager->findUserByUsername('guesttest'));
        $user = $userManager->findUserByUsername($this->guest);
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('ROLE_GUEST'));
    }
}
