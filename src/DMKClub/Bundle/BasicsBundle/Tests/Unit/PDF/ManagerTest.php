<?php

namespace DMKClub\Bundle\BasicsBundle\Tests\Unit\PDF;

use Monolog\Logger;
use Oro\Bundle\GaufretteBundle\FileManager as GaufretteFileManager;
use Oro\Bundle\ImportExportBundle\File\FileManager;
use PHPUnit\Framework\TestCase;

use DMKClub\Bundle\BasicsBundle\Entity\TwigTemplate;
use DMKClub\Bundle\BasicsBundle\PDF\GeneratorInterface;
use DMKClub\Bundle\BasicsBundle\PDF\HtmlPdfRenderer;
use DMKClub\Bundle\BasicsBundle\PDF\Manager;

class ManagerTest extends TestCase
{
    public function testGeneratorChoicesUseLabelAsKeyAndNameAsValue(): void
    {
        $manager = new Manager(
            $this->createMock(HtmlPdfRenderer::class),
            $this->createMock(FileManager::class),
            $this->createMock(GaufretteFileManager::class),
            $this->createMock(Logger::class)
        );

        $manager->addGenerator($this->createGenerator('membercard', 'Mitgliedsausweis'));
        $manager->addGenerator($this->createGenerator('generic', 'Allgemein (HTML → PDF)'));

        // Symfony ChoiceType erwartet Label => Wert. Sonst zeigt das Formular
        // den technischen Namen an und erkennt den gespeicherten Wert nicht.
        self::assertSame(
            [
                'Mitgliedsausweis' => 'membercard',
                'Allgemein (HTML → PDF)' => 'generic',
            ],
            $manager->getVisibleGeneratorChoices()
        );
    }

    private function createGenerator(string $name, string $label): GeneratorInterface
    {
        return new class($name, $label) implements GeneratorInterface {
            public function __construct(
                private readonly string $name,
                private readonly string $label
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getLabel(): string
            {
                return $this->label;
            }

            public function execute(TwigTemplate $twigTemplate, $filename, array $context = []): void
            {
            }
        };
    }
}
