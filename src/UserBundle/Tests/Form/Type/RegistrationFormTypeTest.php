<?php

namespace UserBundle\Tests\Form\Type;

use EWZ\Bundle\RecaptchaBundle\Form\Type\EWZRecaptchaType;
use EWZ\Bundle\RecaptchaBundle\Locale\LocaleResolver;
use EWZ\Bundle\RecaptchaBundle\Validator\Constraints\IsTrue as RecaptchaTrue;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\ConstraintValidatorFactoryInterface;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validation;
use UserBundle\Form\Type\GuestRegisterFormType;
use UserBundle\Form\Type\RegistrationFormType;
use UserBundle\Tests\TestUser;

class RegistrationFormTypeTest extends ValidatorExtensionTypeTestCase
{
    public function testSubmitWithoutUsername(): void
    {
        $user = new TestUser();
        $form = $this->factory->create(RegistrationFormType::class, $user);
        $formData = [
            'email' => 'usertest@mediaarea.net',
            'plainPassword' => [
                'first' => 'test123',
                'second' => 'test123',
            ],
            'name' => 'test',
            'country' => 'GB',
            'language' => 'en_US',
            'professional' => 1,
            'companyName' => 'test',
            'newsletter' => 0,
            'companyUrl' => '',
        ];
        $form->submit($formData);
        $this->assertTrue($form->isSynchronized());
        $this->assertTrue($form->isValid());
        $this->assertSame($user, $form->getData());
        $this->assertSame('usertest@mediaarea.net', $user->getEmail());
        $this->assertSame('test123', $user->getPlainPassword());
        $this->assertNotNull($user->getUsername());
        $this->assertEquals(0, $user->getRealUserName());
        $this->assertSame('test', $user->getName());
        $this->assertSame('GB', $user->getCountry());
        $this->assertSame('en_US', $user->getLanguage());
        $this->assertSame(1, $user->getProfessional());
        $this->assertSame('test', $user->getCompanyName());
        $this->assertEquals(0, $user->getNewsletter());
    }

    public function testSubmitWithUsername(): void
    {
        $user = new TestUser();
        $form = $this->factory->create(RegistrationFormType::class, $user);
        $formData = [
            'username' => 'usertest',
            'email' => 'usertest@mediaarea.net',
            'plainPassword' => [
                'first' => 'test123',
                'second' => 'test123',
            ],
            'companyUrl' => '',
        ];
        $form->submit($formData);
        $this->assertTrue($form->isSynchronized());
        $this->assertTrue($form->isValid());
        $this->assertSame($user, $form->getData());
        $this->assertSame('usertest@mediaarea.net', $user->getEmail());
        $this->assertSame('test123', $user->getPlainPassword());
        $this->assertSame('usertest', $user->getUsername());
        $this->assertNull($user->getName());
        $this->assertNull($user->getCountry());
        $this->assertNull($user->getLanguage());
        $this->assertNull($user->getProfessional());
        $this->assertNull($user->getCompanyName());
    }

    public function testSubmitWithCompanyUrl(): void
    {
        $user = new TestUser();
        $form = $this->factory->create(RegistrationFormType::class, $user);
        $formData = [
            'username' => 'usertest',
            'email' => 'usertest@mediaarea.net',
            'plainPassword' => [
                'first' => 'test123',
                'second' => 'test123',
            ],
            'companyUrl' => 'my company',
        ];
        $form->submit($formData);
        $this->assertTrue($form->isSynchronized());
        $this->assertFalse($form->isValid());
    }

    /**
     * @dataProvider captchaProvider
     */
    public function testCaptchaIsChecked(string $type, array $options, bool $rightAnswer): void
    {
        $form = $this->createFactoryWithCaptcha($rightAnswer)->create($type, new TestUser(), $options);
        $form->submit([
            'username' => 'usertest',
            'email' => 'usertest@mediaarea.net',
            'plainPassword' => [
                'first' => 'test123',
                'second' => 'test123',
            ],
            'companyUrl' => '',
        ]);

        $this->assertTrue($form->isSynchronized());
        $this->assertSame($rightAnswer, $form->isValid());
        $this->assertCount($rightAnswer ? 0 : 1, $form->get('recaptcha')->getErrors());
    }

    public function captchaProvider(): array
    {
        // The registration form is validated in the "UserRegistration" group (configuration of FOSUserBundle)
        return [
            'right answer' => [RegistrationFormType::class, ['validation_groups' => ['UserRegistration']], true],
            'wrong answer' => [RegistrationFormType::class, ['validation_groups' => ['UserRegistration']], false],
            'no validation group, right answer' => [RegistrationFormType::class, [], true],
            'no validation group, wrong answer' => [RegistrationFormType::class, [], false],
            'guest, right answer' => [GuestRegisterFormType::class, [], true],
            'guest, wrong answer' => [GuestRegisterFormType::class, [], false],
        ];
    }

    /**
     * Factory of forms which are validated, the answer to the captcha being the right one or not.
     */
    private function createFactoryWithCaptcha(bool $rightAnswer): FormFactoryInterface
    {
        $context = null;
        $captchaValidator = $this->getMockBuilder(ConstraintValidatorInterface::class)->getMock();
        $captchaValidator->method('initialize')->willReturnCallback(
            static function (ExecutionContextInterface $currentContext) use (&$context): void {
                $context = $currentContext;
            }
        );
        $captchaValidator->method('validate')->willReturnCallback(
            static function ($value, Constraint $constraint) use (&$context, $rightAnswer): void {
                if (!$rightAnswer) {
                    $context->addViolation($constraint->message);
                }
            }
        );

        $validators = new ConstraintValidatorFactory();
        $validatorFactory = $this->getMockBuilder(ConstraintValidatorFactoryInterface::class)->getMock();
        $validatorFactory->method('getInstance')->willReturnCallback(
            static function (Constraint $constraint) use ($validators, $captchaValidator) {
                return $constraint instanceof RecaptchaTrue ? $captchaValidator : $validators->getInstance($constraint);
            }
        );

        $validator = Validation::createValidatorBuilder()
            ->setConstraintValidatorFactory($validatorFactory)
            ->getValidator();

        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension($validator))
            ->addTypes($this->getTypes())
            ->getFormFactory();
    }

    /**
     * @return array
     */
    protected function getTypes()
    {
        $localeResolver = new LocaleResolver('en', false, new RequestStack());

        return \array_merge(parent::getTypes(), [
            new RegistrationFormType('UserBundle\Tests\TestUser'),
            new \FOS\UserBundle\Form\Type\RegistrationFormType('UserBundle\Tests\TestUser'),
            new EWZRecaptchaType('test-key', false, false, $localeResolver),
        ]);
    }
}
