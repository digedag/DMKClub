<?php

namespace DMKClub\Bundle\MemberBundle\DataGrid\Extension\MassAction;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use Oro\Bundle\DataGridBundle\Datasource\Orm\IterableResultInterface;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionHandlerArgs;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionHandlerInterface;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionResponse;
use Oro\Bundle\DataGridBundle\Extension\MassAction\MassActionResponseInterface;
use Oro\Bundle\SecurityBundle\Authentication\TokenAccessorInterface;
use Oro\Bundle\UserBundle\Entity\User;

use DMKClub\Bundle\BasicsBundle\Datasource\ORM\NoOrderingIterableResult;
use DMKClub\Bundle\MemberBundle\Entity\Manager\MemberFeeManager;

/**
 * Schreibt den offenen Restbetrag der ausgewählten Beiträge ab.
 */
class MemberFeeWriteOffHandler implements MassActionHandlerInterface
{
    private const FLUSH_BATCH_SIZE = 100;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TranslatorInterface $translator,
        private AuthorizationCheckerInterface $securityFacade,
        private MemberFeeManager $feeManager,
        private TokenAccessorInterface $tokenAccessor,
        private LoggerInterface $logger
    ) {
    }

    public function handle(MassActionHandlerArgs $args): MassActionResponseInterface
    {
        $results = new NoOrderingIterableResult($args->getResults()->getSource());
        $results->setBufferSize(self::FLUSH_BATCH_SIZE);

        $this->entityManager->beginTransaction();
        try {
            set_time_limit(0);
            $reason = $this->resolveReason($args);
            $date = $this->resolveDate($args);
            $count = $this->writeOffFees($results, $reason, $date);
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Exception $e) {
            $this->logger->error('Writing off member fees failed.', [
                'exception' => $e,
                'stack' => $e->getTraceAsString(),
            ]);
            $this->entityManager->rollback();

            return new MassActionResponse(false, $e->getMessage(), []);
        }

        $message = $args->getMassAction()
            ->getOptions()
            ->offsetGetByPath('[messages][success]', 'dmkclub.member.memberfee.action.write_off.success');

        return new MassActionResponse(
            $count > 0,
            $this->translator->trans($message, ['%count%' => $count]),
            ['count' => $count]
        );
    }

    private function writeOffFees(IterableResultInterface $results, string $reason, \DateTimeInterface $date): int
    {
        $user = $this->tokenAccessor->getUser();
        $user = $user instanceof User ? $user : null;
        $count = 0;

        foreach ($results as $result) {
            $entity = $this->feeManager->getMemberFeeRepository()->find($result->getValue('id'));
            if (null === $entity || !$this->securityFacade->isGranted('EDIT', $entity)) {
                continue;
            }

            if ($this->feeManager->writeOff($entity, $reason, $user, $date)) {
                $this->entityManager->persist($entity);
                $count++;
                if (($count % self::FLUSH_BATCH_SIZE) === 0) {
                    $this->entityManager->flush();
                }
            }
        }

        return $count;
    }

    private function resolveReason(MassActionHandlerArgs $args): string
    {
        $reason = trim((string) ($args->getData()['writeOffReason'] ?? ''));
        if ('' === $reason) {
            $reason = $this->translator->trans('dmkclub.member.memberfee.write_off.default_reason');
        }

        return $reason;
    }

    private function resolveDate(MassActionHandlerArgs $args): \DateTimeInterface
    {
        $value = trim((string) ($args->getData()['writeOffDate'] ?? ''));
        if ('' !== $value) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (false !== $date) {
                return $date;
            }
        }

        return new \DateTimeImmutable('today');
    }
}
