<?php
namespace DMKClub\Bundle\MemberBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use Oro\Bundle\EmailBundle\Entity\EmailTemplate;
use Oro\Bundle\LocaleBundle\Model\LocaleSettings;

use DMKClub\Bundle\MemberBundle\Entity\MemberFee;
use DMKClub\Bundle\MemberBundle\Mailer\Processor;
use DMKClub\Bundle\BasicsBundle\Model\TemplateNotFoundException;

/**
 * Send membership fees to member by email.
 */
#[AsCommand(
    name: 'dmkclub:send:fee',
    description: 'Command to send a number of fees by email to member'
)]
class SendFeeMailsCommand extends Command
{

    const NAME = 'dmkclub:send:fee';

    const FLUSH_BATCH_SIZE = 100;

    protected $output;

    /** @var LoggerInterface */
    private $logger;

    /** @var TranslatorInterface */
    private $translator;

    /** @var LocaleSettings */
    private $localeSettings;

    /** @var EntityManagerInterface */
    private $entityManager;

    /** @var Processor */
    private $mailer;

    public function __construct(
        EntityManagerInterface $entityManager,
        Processor $mailer,
        LoggerInterface $logger,
        TranslatorInterface $translator,
        LocaleSettings $localeSettings
    ) {
        parent::__construct();

        $this->entityManager = $entityManager;
        $this->mailer = $mailer;
        $this->logger = $logger;
        $this->translator = $translator;
        $this->localeSettings = $localeSettings;
    }

    protected function configure()
    {
        $this
            ->addArgument('ids', InputArgument::REQUIRED, 'commaseperated id of fees to send')
            ->addOption(
                'template',
                't',
                InputOption::VALUE_REQUIRED,
                'ID or name of the email template used to send the fee'
            );
    }

    /**
     *
     * @return EntityManagerInterface
     */
    protected function getEntityManager()
    {
        return $this->entityManager;
    }

    /**
     *
     * @return Processor
     */
    protected function getMailer()
    {
        return $this->mailer;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->initLanguage();

        $this->output = $output;
        $ids = $input->getArgument('ids');
        try {
            $template = $this->resolveEmailTemplate($input->getOption('template'));
            $result = $this->processEmails(explode(',', $ids), $template);
            $output->writeln(sprintf('<info>Job finished</info> with %d processed fees and %d errors', $result['cnt'], $result['errors']));
        } catch (\Exception $e) {
            $output->writeln(sprintf('<error>Job failed</error>'));
            $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    protected function resolveEmailTemplate($templateOption): EmailTemplate
    {
        if (!$templateOption) {
            throw new \InvalidArgumentException('The "--template" option is required.');
        }

        $repository = $this->getEntityManager()->getRepository(EmailTemplate::class);
        if (ctype_digit((string) $templateOption)) {
            /** @var EmailTemplate|null $template */
            $template = $repository->find((int) $templateOption);
        } else {
            /** @var EmailTemplate|null $template */
            $template = $repository->findOneBy([
                'name' => $templateOption,
                'entityName' => MemberFee::class,
            ]);
        }

        if (!$template) {
            throw new \InvalidArgumentException(sprintf('Email template "%s" not found.', $templateOption));
        }

        if ($template->getEntityName() !== MemberFee::class) {
            throw new \InvalidArgumentException(sprintf(
                'Email template "%s" is not assigned to "%s".',
                $template->getName(),
                MemberFee::class
            ));
        }

        return $template;
    }

    protected function processEmails($feeIds, EmailTemplate $template)
    {
        $iteration = 0;
        $errorCnt = 0;
        foreach ($feeIds as $feeId) {
            $iteration ++;
            $entity = $this->getEntityManager()
                ->getRepository(MemberFee::class)
                ->find($feeId);
            if (!$entity instanceof MemberFee) {
                $msg = sprintf('Fee mailing failed: member fee with id "%s" not found.', $feeId);
                $this->log($msg);
                $this->output->writeln($msg);
                $errorCnt += 1;
                continue;
            }

            try {
                $this->assertTemplateMatchesFee($template, $entity);

                // SEND EMAIL
                $this->getMailer()->sendBillToMemberEmail($entity, $template);
            } catch (TemplateNotFoundException $tnfe) {
                $this->output->writeln($tnfe->getMessage());
                $this->log($tnfe->getMessage());
                // Ohne Template wird keine Mail verschickt werden.
                throw $tnfe;
            } catch (\Exception $e) {
                $msg = sprintf('Fee mailing failed for member %s (%s), fee-id: %d, Error: %s', $entity->getMember()
                    ->getName(), $entity->getMember()
                    ->getId(), $entity->getId(), $e->getMessage());
                $this->log($msg);
                $this->output->writeln($msg);
                // Diese Exception wird nicht weitergegeben, damit der Rest versendet wird
                $errorCnt += 1;
            }

            if (($iteration % self::FLUSH_BATCH_SIZE) === 0) {
                $this->getEntityManager()->flush();
                $this->getEntityManager()->clear();
            }
        }
        return [
            'cnt' => $iteration,
            'errors' => $errorCnt
        ];
    }

    protected function assertTemplateMatchesFee(EmailTemplate $template, MemberFee $fee): void
    {
        $templateOrganization = $template->getOrganization();
        $feeOrganization = $fee->getOrganization();
        if ($templateOrganization && $feeOrganization
            && $templateOrganization->getId() !== $feeOrganization->getId()
        ) {
            throw new \InvalidArgumentException(sprintf(
                'Email template "%s" belongs to another organization than member fee %d.',
                $template->getName(),
                $fee->getId()
            ));
        }
    }

    protected function log($msg)
    {
        $this->logger->critical($msg);
    }

    protected function initLanguage()
    {
        $this->translator->setLocale($this->localeSettings->getLanguage());
    }
}
