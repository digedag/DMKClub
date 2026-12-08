<?php

namespace DMKClub\Bundle\BasicsBundle\PDF\Generator;

use DMKClub\Bundle\BasicsBundle\Entity\TwigTemplate;
use DMKClub\Bundle\BasicsBundle\PDF\GeneratorInterface;
use DMKClub\Bundle\BasicsBundle\PDF\HtmlPdfRenderer;

/**
 * Generic HTML-to-PDF generator.
 */
class DefaultPdfGenerator implements GeneratorInterface
{
    private ?\TCPDF $combinedPdf = null;

    public function __construct(private readonly HtmlPdfRenderer $renderer)
    {
    }

    public function getName(): string
    {
        return 'default';
    }

    public function getLabel(): string
    {
        return 'Standard (HTML → PDF)';
    }

    public function execute(TwigTemplate $twigTemplate, $filename, array $context = []): void
    {
        $this->renderer->render($twigTemplate, $filename, $context);
    }

    public function combinedInit(TwigTemplate $twigTemplate): void
    {
        $this->combinedPdf = $this->renderer->createPdf($twigTemplate);
    }

    public function combinedExecute(TwigTemplate $twigTemplate, array $context = []): void
    {
        if (!$this->combinedPdf) {
            throw new \LogicException('combinedInit() must be called before combinedExecute().');
        }

        $this->renderer->renderPage($this->combinedPdf, $twigTemplate, $context);
    }

    public function combinedFinalize($filename): void
    {
        if (!$this->combinedPdf) {
            throw new \LogicException('combinedInit() must be called before combinedFinalize().');
        }

        $this->renderer->finalize($this->combinedPdf, $filename);
        $this->combinedPdf = null;
    }
}
