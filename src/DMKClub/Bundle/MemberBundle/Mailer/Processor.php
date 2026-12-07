<?php

namespace DMKClub\Bundle\MemberBundle\Mailer;

use Doctrine\Persistence\ObjectManager;
use Gaufrette\File;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\EmailBundle\Entity\EmailTemplate;
use Oro\Bundle\EmailBundle\Provider\EmailRenderer;
use Oro\Bundle\EmailBundle\Tools\EmailHolderHelper;
use Oro\Bundle\EmailBundle\Sender\EmailModelSender;

use DMKClub\Bundle\BasicsBundle\Model\Attachment;
use DMKClub\Bundle\MemberBundle\Entity\MemberFee;
use DMKClub\Bundle\MemberBundle\Event\CreatePdf4EmailEvent;
use DMKClub\Bundle\BasicsBundle\PDF\Manager;

class Processor extends BaseProcessor
{
    /** @var Manager */
    protected $pdfManager;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        ObjectManager $objectManager,
        ConfigManager $configManager,
        EmailRenderer $renderer,
        EmailHolderHelper $emailHolderHelper,
        EmailModelSender $mailer,
        Manager $pdfManager)
    {
        parent::__construct($eventDispatcher, $objectManager, $configManager, $renderer, $emailHolderHelper, $mailer);
        $this->pdfManager = $pdfManager;
    }
    /**
     * @param MemberFee     $fee
     * @param EmailTemplate $template
     *
     * @return int number of emails sent
     */
    public function sendBillToMemberEmail(MemberFee $fee, EmailTemplate $template)
    {
        $member = $fee->getMember();
        // Create PDF
        $file = $this->buildFeePdf($fee);
        $event = new CreatePdf4EmailEvent($file);
        $this->eventDispatcher->dispatch($event, CreatePdf4EmailEvent::EVENT_NAME);
        $file = $event->getPdfFile();

        $attachment = new Attachment($file);
        $file->delete();

        return $this->sendEmailTemplate(
            $member,
            $template,
            ['entity' => $fee],
            [$attachment]
        );
    }

    /**
     *
     * @param MemberFee $fee
     * @return File
     */
    protected function buildFeePdf(MemberFee $fee):File
    {
        return $this->pdfManager->buildPdf($fee);
    }
}
