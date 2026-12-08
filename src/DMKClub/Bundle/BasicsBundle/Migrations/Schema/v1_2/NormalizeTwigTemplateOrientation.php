<?php

namespace DMKClub\Bundle\BasicsBundle\Migrations\Schema\v1_2;

use Doctrine\DBAL\Schema\Schema;
use Oro\Bundle\MigrationBundle\Migration\Migration;
use Oro\Bundle\MigrationBundle\Migration\QueryBag;

/**
 * Normalisiert gespeicherte Ausrichtungswerte auf die technischen Kürzel.
 *
 * Das Formular hat die Labels "Portrait" und "Landscape" als Wert gespeichert,
 * weil die Auswahlliste invertiert aufgebaut war.
 */
class NormalizeTwigTemplateOrientation implements Migration
{
    public function up(Schema $schema, QueryBag $queries): void
    {
        $queries->addPostQuery(
            "UPDATE dmkclub_basics_twigtemplate SET orientation = 'P' WHERE LOWER(orientation) = 'portrait'"
        );
        $queries->addPostQuery(
            "UPDATE dmkclub_basics_twigtemplate SET orientation = 'L' WHERE LOWER(orientation) = 'landscape'"
        );
    }
}
