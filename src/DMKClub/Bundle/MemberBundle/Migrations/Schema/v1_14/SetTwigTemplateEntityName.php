<?php

namespace DMKClub\Bundle\MemberBundle\Migrations\Schema\v1_14;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

use DMKClub\Bundle\MemberBundle\Entity\MemberFee;

class SetTwigTemplateEntityName implements Migration
{
    public function up(Schema $schema, QueryBag $queries): void
    {
        $table = $schema->getTable('dmkclub_basics_twigtemplate');
        if (!$table->hasColumn('entity_name')) {
            $table->addColumn('entity_name', 'string', [
                'notnull' => false,
                'length' => 255,
            ]);
        }

        $queries->addPostQuery(new SetTwigTemplateEntityNameQuery(MemberFee::class));
    }
}
