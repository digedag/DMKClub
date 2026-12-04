<?php

namespace DMKClub\Bundle\MemberBundle\Migrations\Schema\v1_13;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

class AddWriteOffForeignKey implements Migration
{
    private const INDEX_NAME = 'IDX_B0418BD96E742A36';
    private const FK_NAME = 'FK_B0418BD96E742A36';

    public function up(Schema $schema, QueryBag $queries)
    {
        $table = $schema->getTable('dmkclub_member_fee');

        if (!$table->hasIndex(self::INDEX_NAME)) {
            $table->addIndex(['written_off_by'], self::INDEX_NAME);
        }

        if (!$table->hasForeignKey(self::FK_NAME)) {
            $table->addForeignKeyConstraint(
                'oro_user',
                ['written_off_by'],
                ['id'],
                ['onDelete' => 'SET NULL'],
                self::FK_NAME
            );
        }
    }
}
