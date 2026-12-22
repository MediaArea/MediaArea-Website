<?php

namespace Tests\AppBundle;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;

class AppKernelTest extends TestCase
{
    /**
     * @param array       $parameters mailer_* parameters as they are written in parameters.yml, "%" is written "%%"
     * @param string      $expected   DSN the mailer is configured with
     * @param string|null $user       User name the mailer reads in this DSN
     * @param string|null $password   Password the mailer reads in this DSN
     */
    #[DataProvider('mailerDsnProvider')]
    public function testSetMailerDsn(array $parameters, $expected, $user = null, $password = null)
    {
        $parameters += [
            'mailer_transport' => 'smtp',
            'mailer_host' => '127.0.0.1',
            'mailer_user' => null,
            'mailer_password' => null,
        ];

        $container = new ContainerBuilder();
        $container->setParameter('other_parameter', 'from another parameter');
        foreach ($parameters as $name => $value) {
            $container->setParameter($name, $value);
        }

        \AppKernel::setMailerDsn($container);

        // The configuration of the framework refers to the parameter: "dsn: '%mailer_dsn%'"
        $container->setParameter('dsn_of_the_framework', '%mailer_dsn%');
        $container->getParameterBag()->resolve();
        $resolved = $container->getParameter('dsn_of_the_framework');

        $this->assertSame($expected, $resolved);

        $dsn = Dsn::fromString($resolved);
        $this->assertSame($user, $dsn->getUser());
        $this->assertSame($password, $dsn->getPassword());
    }

    public function testSmtpTimeout()
    {
        $container = new ContainerBuilder();
        $container->setParameter('mailer_transport', 'smtp');
        $container->setParameter('mailer_host', '127.0.0.1');
        $container->setParameter('mailer_user', null);
        $container->setParameter('mailer_password', null);

        \AppKernel::setMailerDsn($container);
        $container->getParameterBag()->resolve();

        $transport = (new EsmtpTransportFactory())->create(Dsn::fromString($container->getParameter('mailer_dsn')));

        // As with Swift Mailer. Without it, it is the default_socket_timeout setting of PHP (60 seconds)
        $this->assertSame(30.0, $transport->getStream()->getTimeout());
    }

    public static function mailerDsnProvider()
    {
        return [
            'no credentials' => [[], 'smtp://127.0.0.1?auto_tls=false&timeout=30'],
            'no host' => [['mailer_host' => null], 'smtp://127.0.0.1?auto_tls=false&timeout=30'],
            'other host' => [['mailer_host' => 'mail.example.com'], 'smtp://mail.example.com?auto_tls=false&timeout=30'],
            'user and password' => [
                ['mailer_user' => 'user', 'mailer_password' => 'secret'],
                'smtp://user:secret@127.0.0.1?auto_tls=false&timeout=30',
                'user',
                'secret',
            ],
            'user without password' => [
                ['mailer_user' => 'user@example.com'],
                'smtp://user%40example.com@127.0.0.1?auto_tls=false&timeout=30',
                'user@example.com',
            ],
            'characters with a meaning in a URL' => [
                ['mailer_user' => 'user@example.com', 'mailer_password' => 'p@ss:w/rd#1?x+y&z=a b"c\'d\\e'],
                'smtp://user%40example.com:p%40ss%3Aw%2Frd%231%3Fx%2By%26z%3Da%20b%22c%27d%5Ce@127.0.0.1?auto_tls=false&timeout=30',
                'user@example.com',
                'p@ss:w/rd#1?x+y&z=a b"c\'d\\e',
            ],
            'percent sign' => [
                ['mailer_user' => 'user', 'mailer_password' => '100%% sure'],
                'smtp://user:100%25%20sure@127.0.0.1?auto_tls=false&timeout=30',
                'user',
                '100% sure',
            ],
            'reference to another parameter' => [
                ['mailer_user' => 'user', 'mailer_password' => '%other_parameter%'],
                'smtp://user:from%20another%20parameter@127.0.0.1?auto_tls=false&timeout=30',
                'user',
                'from another parameter',
            ],
            'sendmail' => [['mailer_transport' => 'sendmail'], 'sendmail://default'],
            'mail' => [['mailer_transport' => 'mail'], 'native://default'],
            'no transport' => [['mailer_transport' => null], 'null://null'],
            'null transport' => [['mailer_transport' => 'null'], 'null://null'],
            'DSN' => [
                ['mailer_transport' => 'smtp://user%%40example.com:secret@mail.example.com:587'],
                'smtp://user%40example.com:secret@mail.example.com:587',
                'user@example.com',
                'secret',
            ],
        ];
    }
}
