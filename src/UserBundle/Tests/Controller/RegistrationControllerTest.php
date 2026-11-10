<?php

namespace UserBundle\Tests\Controller;

use AppBundle\Lib\Recaptcha\RecaptchaVerifier;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use UserBundle\Lib\TokenGenerator;
use UserBundle\Lib\UserManager;

class RegistrationControllerTest extends WebTestCase
{
    public function testRegisterNotConnected()
    {
        $client = static::createClient();

        $client->request('GET', '/register/');

        $this->assertEquals(200, $client->getResponse()->getStatusCode());
    }

    /**
     * Client for which the answer to the captcha, not checked with Google, is always the right one.
     */
    private function createClientWithoutCaptcha(): KernelBrowser
    {
        $client = static::createClient();
        // Keep the services between the display of the form and its submission
        $client->disableReboot();

        $verifier = $this->createStub(RecaptchaVerifier::class);
        $verifier->method('verify')->willReturn(true);
        static::getContainer()->set(RecaptchaVerifier::class, $verifier);

        return $client;
    }

    public function testRegisterFormWithoutCaptcha()
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/register/');
        $form = $crawler->selectButton('Register')->form();

        $email = 'usertest@mediaarea.net';
        $pass = static::getContainer()->get(TokenGenerator::class)->generateToken();
        $userManager = static::getContainer()->get(UserManager::class);

        $form->setValues(array(
            'fos_user_registration_form[email]' => $email,
            'fos_user_registration_form[plainPassword][first]' => $pass,
            'fos_user_registration_form[plainPassword][second]' => $pass,
        ));
        // The answer to the captcha is not sent with the form
        $crawler = $client->submit($form);

        $user = $userManager->findUserByEmail($email);
        if (null !== $user) {
            $userManager->deleteUser($user);
        }

        // The form is displayed again with the error of the captcha, the user is not created
        $this->assertEquals(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString(
            'This value is not a valid captcha.',
            $crawler->filter('form.fos_user_registration_register')->text()
        );
        $this->assertNull($user);
    }

    public function testRegisterFormWithoutUsername()
    {
        $client = $this->createClientWithoutCaptcha();

        $crawler = $client->request('GET', '/register/');
        $form = $crawler->selectButton('Register')->form();

        $email = 'usertest@mediaarea.net';
        $pass = static::getContainer()->get(TokenGenerator::class)->generateToken();
        $userManager = static::getContainer()->get(UserManager::class);

        $form->setValues(array(
            'fos_user_registration_form[email]' => $email,
            'fos_user_registration_form[plainPassword][first]' => $pass,
            'fos_user_registration_form[plainPassword][second]' => $pass,
        ));
        $client->submit($form);

        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/register/confirmed'));

        $user = $userManager->findUserByEmail($email);
        $this->assertNotNull($user);
        $this->assertNotNull($user->getUsername());
        $this->assertEquals(0, $user->getRealUserName());
        $userManager->deleteUser($user);
    }

    public function testRegisterFormWithUsername()
    {
        $client = $this->createClientWithoutCaptcha();

        $crawler = $client->request('GET', '/register/');
        $form = $crawler->selectButton('Register')->form();

        $email = 'usertest@mediaarea.net';
        $username = 'usertest';
        $pass = static::getContainer()->get(TokenGenerator::class)->generateToken();
        $userManager = static::getContainer()->get(UserManager::class);

        $form->setValues(array(
            'fos_user_registration_form[email]' => $email,
            'fos_user_registration_form[plainPassword][first]' => $pass,
            'fos_user_registration_form[plainPassword][second]' => $pass,
            'fos_user_registration_form[username]' => $username,
        ));
        $client->submit($form);

        $this->assertEquals(302, $client->getResponse()->getStatusCode());
        $this->assertTrue($client->getResponse()->isRedirect('/register/confirmed'));

        $user = $userManager->findUserByEmail($email);
        $this->assertNotNull($user);
        $this->assertEquals($username, $user->getUsername());
        $this->assertEquals(1, $user->getRealUserName());
        $this->assertEquals(1, $user->getNewsletter());
        $userManager->deleteUser($user);
    }
}
