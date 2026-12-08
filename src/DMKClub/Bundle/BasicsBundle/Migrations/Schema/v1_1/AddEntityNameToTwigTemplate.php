<?php

namespace DMKClub\Bundle\BasicsBundle\Migrations\Schema\v1_1;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

class AddEntityNameToTwigTemplate implements Migration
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
    }
}
