<?php

namespace DMKClub\Bundle\MemberBundle\Migrations\Schema\v1_12;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

class AddWriteOffToMemberFee implements Migration
{
    public function up(Schema $schema, QueryBag $queries)
    {
        $table = $schema->getTable('dmkclub_member_fee');

        if (!$table->hasColumn('written_off_total')) {
            $table->addColumn('written_off_total', 'integer', ['notnull' => false, 'default' => 0]);
        }
        if (!$table->hasColumn('written_off_at')) {
            $table->addColumn('written_off_at', 'date', ['notnull' => false]);
        }
        if (!$table->hasColumn('written_off_reason')) {
            $table->addColumn('written_off_reason', 'string', ['notnull' => false, 'length' => 255]);
        }
        if (!$table->hasColumn('written_off_by')) {
            $table->addColumn('written_off_by', 'integer', ['notnull' => false]);
        }
    }
}
