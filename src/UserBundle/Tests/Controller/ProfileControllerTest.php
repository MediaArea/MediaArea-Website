<?php

namespace UserBundle\Tests\Controller;

use UserBundle\Lib\UserManager;

class ProfileControllerTest extends UserAbstractControllerTestCase
{
    public function testProfileNotConnected()
    {
        $client = static::createClient();

        $client->request('GET', '/profile/');

        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('http://localhost/login'));
    }

    public function testProfileConnected()
    {
        $client = $this->createRegularUserClient();

        $crawler = $client->request('GET', '/profile/');

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(
            'Email: test@mediaarea.net',
            trim($crawler->filter('.fos_user_user_show .panel-body p')->text())
        );
    }

    public function testProfileEdit()
    {
        $client = $this->createRegularUserClient();

        $crawler = $client->request('GET', '/profile/edit');
        $form = $crawler->selectButton('Update')->form();

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(
            'test@mediaarea.net',
            trim($form->get('fos_user_profile_form[email]')->getValue())
        );
    }

    public function testProfileEditRefused()
    {
        $client = $this->createRegularUserClient();

        $crawler = $client->request('GET', '/profile/edit');
        $form = $crawler->selectButton('Update')->form();
        $form->setValues(array(
            'fos_user_profile_form[username]' => 'another-name',
            'fos_user_profile_form[current_password]' => 'not the password',
        ));
        $crawler = $client->submit($form);

        // The form is displayed again, with what the user entered
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $form = $crawler->selectButton('Update')->form();
        $this->assertEquals('another-name', $form->get('fos_user_profile_form[username]')->getValue());

        // The user is still logged in and is not changed
        $crawler = $client->request('GET', '/profile/');
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertEquals(
            'Email: test@mediaarea.net',
            trim($crawler->filter('.fos_user_user_show .panel-body p')->text())
        );
        $this->assertNull(static::getContainer()->get(UserManager::class)->findUserByUsername('another-name'));
    }
}
