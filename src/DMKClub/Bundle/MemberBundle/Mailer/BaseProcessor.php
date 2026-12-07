<?php

namespace DMKClub\Bundle\MemberBundle\Mailer;

use Doctrine\Persistence\ObjectManager;

use Oro\Bundle\ConfigBundle\Config\ConfigManager;
use Oro\Bundle\EmailBundle\Model\EmailTemplateInterface;
use Oro\Bundle\EmailBundle\Provider\EmailRenderer;
use Oro\Bundle\EmailBundle\Tools\EmailHolderHelper;
use Oro\Bundle\EmailBundle\Model\EmailHolderInterface;
use Oro\Bundle\EmailBundle\Sender\EmailModelSender;
use Oro\Bundle\EmailBundle\Form\Model\Email As EmailModel;
use Oro\Bundle\EmailBundle\Entity\EmailAttachment;
use Oro\Bundle\EmailBundle\Entity\EmailAttachmentContent;
use Oro\Bundle\EmailBundle\Form\Model\EmailAttachment As EmailFormAttachment;
use Oro\Bundle\UserBundle\Entity\UserInterface;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;

use DMKClub\Bundle\BasicsBundle\Model\TemplateNotFoundException;
use Oro\Bundle\EmailBundle\Entity\EmailTemplate;

/**
 * Ggf. ins BasicsBundle verschieben
 */
class BaseProcessor
{
    /** @var ObjectManager */
    protected $objectManager;

    /** @var ConfigManager */
    protected $configManager;

    /** @var EmailRenderer */
    protected $renderer;

    /** @var EmailHolderHelper */
    protected $emailHolderHelper;

    /** @var EmailModelSender */
    protected $mailer;

    /** @var EventDispatcherInterface */
    protected $eventDispatcher;

    /**
     * @param EventDispatcherInterface $eventDispatcher
     * @param ObjectManager $objectManager
     * @param ConfigManager $configManager
     * @param EmailRenderer $renderer
     * @param EmailHolderHelper $emailHolderHelper
     * @param EmailModelSender $mailer
     */
    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        ObjectManager $objectManager,
        ConfigManager $configManager,
        EmailRenderer $renderer,
        EmailHolderHelper $emailHolderHelper,
        EmailModelSender $mailer
    ) {
        $this->eventDispatcher   = $eventDispatcher;
        $this->objectManager   = $objectManager;
        $this->configManager     = $configManager;
        $this->renderer          = $renderer;
        $this->emailHolderHelper = $emailHolderHelper;
        $this->mailer            = $mailer;
    }

    /**
     * @param UserInterface $object
     * @param array         $templateData
     * @param string        $type
     *
     * @return int          The return value is the number of recipients who were accepted for delivery
     */
    protected function sendEmail(EmailHolderInterface $object, array $templateData, $type, $attachments = [])
    {
        list($subjectRendered, $templateRendered) = $templateData;

        $senderEmail = $this->configManager->get('oro_notification.email_notification_sender_email');
        $senderName  = $this->configManager->get('oro_notification.email_notification_sender_name');

        $toEmail = $this->emailHolderHelper->getEmail($object);
        if ($toEmail === null) {
            throw new \Exception('Email must not be null');
        }
        $toName = $toEmail; // FIXME

        $emailModel = new EmailModel();
        $emailModel
            ->setTo([$this->buildEmailAddressString($toEmail, $toName)])
            ->setFrom($this->buildEmailAddressString($senderEmail, $senderName))
            ->setSubject($subjectRendered)
            ->setBody($templateRendered)
            ->setType($type)
            ->setContexts([$object]);
        ;

        foreach ($attachments as $attachmentData) {
            /* @var $attachmentData \DMKClub\Bundle\BasicsBundle\Model\Attachment */
            $attachment = new EmailAttachment();
            $attachment->setFileName(basename($attachmentData->getFileName()));
            $content = new EmailAttachmentContent();
            $content->setContent(base64_encode($attachmentData->getContent()));
            $content->setContentTransferEncoding('base64'); // Das geht vermutlich besser...
            $attachment->setContent($content);
            $attachment->setContentType($attachmentData->getContentType());

            $formAttachment = new EmailFormAttachment();
            $formAttachment->setEmailAttachment($attachment);
            $emailModel->addAttachment($formAttachment);
        }
        return $this->mailer->send($emailModel);
    }

    protected function buildEmailAddressString($email, $name)
    {
        return $name ? sprintf('%s <%s>', $name, $email) : $email;
    }

    /**
     * @param string $emailTemplateName
     *
     * @return null|EmailTemplateInterface
     */
    protected function findEmailTemplateByName($emailTemplateName)
    {
        return $this->objectManager
            ->getRepository(EmailTemplate::class)
            ->findByName($emailTemplateName);
    }

    /**
     * @param UserInterface $emailHolder
     * @param string        $emailTemplateName
     * @param array         $emailTemplateParams
     *
     * @return int
     */
    public function getEmailTemplateAndSendEmail(
        EmailHolderInterface $emailHolder,
        $emailTemplateName,
        array $emailTemplateParams = [],
        array $attachments = []
    ) {
        $emailTemplate = $this->findEmailTemplateByName($emailTemplateName);
        if (!$emailTemplate) {
            throw new TemplateNotFoundException(sprintf('No email template "%s" found.', $emailTemplateName));
        }

        return $this->sendEmailTemplate($emailHolder, $emailTemplate, $emailTemplateParams, $attachments);
    }

    /**
     * @param EmailHolderInterface        $emailHolder
     * @param EmailTemplateInterface      $emailTemplate
     * @param array                       $emailTemplateParams
     * @param array                       $attachments
     *
     * @return int
     */
    public function sendEmailTemplate(
        EmailHolderInterface $emailHolder,
        EmailTemplateInterface $emailTemplate,
        array $emailTemplateParams = [],
        array $attachments = []
    ) {
        return $this->sendEmail(
            $emailHolder,
            $this->renderer->compileMessage($emailTemplate, $emailTemplateParams),
            $emailTemplate->getType(),
            $attachments
        );
    }

}
