<?php

namespace DMKClub\Bundle\MemberBundle\Migrations\Schema\v1_14;

use Psr\Log\LoggerInterface;

use Oro\Bundle\MigrationBundle\Migration\ArrayLogger;
use Oro\Bundle\MigrationBundle\Migration\ParametrizedMigrationQuery;

/**
 * Assigns existing fee PDF templates to the MemberFee entity.
 */
class SetTwigTemplateEntityNameQuery extends ParametrizedMigrationQuery
{
    public function __construct(private readonly string $entityClass)
    {
    }

    public function getDescription()
    {
        $logger = new ArrayLogger();
        $this->doExecute($logger, true);

        return $logger->getMessages();
    }

    public function execute(LoggerInterface $logger)
    {
        $this->doExecute($logger);
    }

    private function doExecute(LoggerInterface $logger, bool $dryRun = false): void
    {
        $sql = 'UPDATE dmkclub_basics_twigtemplate
                SET entity_name = :entity
                WHERE entity_name IS NULL
                  AND generator = :generator';
        $params = [
            'entity' => $this->entityClass,
            'generator' => 'simplefee',
        ];

        $this->logQuery($logger, $sql, $params);
        if (!$dryRun) {
            $this->connection->executeStatement($sql, $params);
        }
    }
}
