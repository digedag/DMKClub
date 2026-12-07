<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Command;

use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\EmailBundle\Entity\EmailTemplate;
use Oro\Bundle\EmailBundle\Entity\Repository\EmailTemplateRepository;
use Oro\Bundle\LocaleBundle\Model\LocaleSettings;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Translation\Translator;

use DMKClub\Bundle\MemberBundle\Command\SendFeeMailsCommand;
use DMKClub\Bundle\MemberBundle\Entity\Member;
use DMKClub\Bundle\MemberBundle\Entity\MemberFee;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberFeeRepository;
use DMKClub\Bundle\MemberBundle\Mailer\Processor;

class SendFeeMailsCommandTest extends TestCase
{
    public function testSendsWithSelectedTemplate(): void
    {
        $template = new EmailTemplate();
        $template->setName('Rechnung');
        $template->setEntityName(MemberFee::class);

        $fee = new MemberFee();

        $templateRepository = $this->createMock(EmailTemplateRepository::class);
        $templateRepository->expects(self::once())
            ->method('find')
            ->with(15)
            ->willReturn($template);

        $feeRepository = $this->createMock(MemberFeeRepository::class);
        $feeRepository->expects(self::once())
            ->method('find')
            ->with(92200)
            ->willReturn($fee);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturnMap([
            [EmailTemplate::class, $templateRepository],
            [MemberFee::class, $feeRepository],
        ]);

        $processor = $this->createMock(Processor::class);
        $processor->expects(self::once())
            ->method('sendBillToMemberEmail')
            ->with($fee, $template);

        $tester = new CommandTester($this->createCommand($entityManager, $processor));
        $exitCode = $tester->execute(['ids' => '92200', '--template' => '15']);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('1 processed fees and 0 errors', $tester->getDisplay());
    }

    public function testFailsWithoutTemplateOption(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $processor = $this->createMock(Processor::class);
        $processor->expects(self::never())->method('sendBillToMemberEmail');

        $tester = new CommandTester($this->createCommand($entityManager, $processor));
        $exitCode = $tester->execute(['ids' => '92200']);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('The "--template" option is required.', $tester->getDisplay());
    }

    public function testRejectsTemplateForAnotherEntity(): void
    {
        $template = new EmailTemplate();
        $template->setName('Aufnahmemail');
        $template->setEntityName(Member::class);

        $templateRepository = $this->createMock(EmailTemplateRepository::class);
        $templateRepository->method('find')->with(26)->willReturn($template);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturnMap([
            [EmailTemplate::class, $templateRepository],
        ]);

        $processor = $this->createMock(Processor::class);
        $processor->expects(self::never())->method('sendBillToMemberEmail');

        $tester = new CommandTester($this->createCommand($entityManager, $processor));
        $exitCode = $tester->execute(['ids' => '92200', '--template' => '26']);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('is not assigned to', $tester->getDisplay());
    }

    private function createCommand(
        EntityManagerInterface $entityManager,
        Processor $processor
    ): SendFeeMailsCommand {
        $localeSettings = $this->createMock(LocaleSettings::class);
        $localeSettings->method('getLanguage')->willReturn('de');

        return new SendFeeMailsCommand(
            $entityManager,
            $processor,
            $this->createMock(LoggerInterface::class),
            new Translator('de'),
            $localeSettings
        );
    }
}
