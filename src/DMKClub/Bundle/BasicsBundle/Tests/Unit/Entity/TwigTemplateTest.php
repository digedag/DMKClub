<?php

namespace DMKClub\Bundle\BasicsBundle\Tests\Unit\Entity;

use PHPUnit\Framework\TestCase;

use DMKClub\Bundle\BasicsBundle\Entity\TwigTemplate;

class TwigTemplateTest extends TestCase
{
    public function testStructuredPageFormatIsStoredInline(): void
    {
        $template = new TwigTemplate();
        $template->setPageFormatStructured([86.6, 54.1]);

        // Inline-YAML, damit das Formularfeld lesbar bleibt.
        self::assertSame('[86.6, 54.1]', $template->getPageFormat());
        self::assertSame([86.6, 54.1], $template->getPageFormatStructured());
    }

    public function testBlockStylePageFormatIsStillReadable(): void
    {
        // Bestehende Datensätze wurden als YAML-Blockliste gespeichert.
        $template = new TwigTemplate();
        $template->setPageFormat("- 86.6\n- 54.1");

        self::assertSame([86.6, 54.1], $template->getPageFormatStructured());
    }

    public function testFormatNameIsReturnedAsString(): void
    {
        $template = new TwigTemplate();
        $template->setPageFormat('a4');

        self::assertSame('a4', $template->getPageFormatStructured());
    }

    public function testInvalidYamlFallsBackToRawValue(): void
    {
        $template = new TwigTemplate();
        $template->setPageFormat('[86.6');

        self::assertSame('[86.6', $template->getPageFormatStructured());
    }
}
