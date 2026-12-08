<?php

namespace DMKClub\Bundle\BasicsBundle\PDF;

use Qipsius\TCPDFBundle\Controller\TCPDFController;
use Twig\Environment;

use DMKClub\Bundle\BasicsBundle\Entity\TwigTemplate;

/**
 * Renders a TwigTemplate as HTML into a TCPDF document.
 */
class HtmlPdfRenderer
{
    public function __construct(
        private readonly TCPDFController $tcpdfController,
        private readonly Environment $twig
    ) {
    }

    public function createPdf(TwigTemplate $twigTemplate): \TCPDF
    {
        $orientation = $twigTemplate->getOrientation() ?: 'P';
        $pageFormat = $twigTemplate->getPageFormat()
            ? $twigTemplate->getPageFormatStructured()
            : 'A4';

        $pdf = $this->tcpdfController->create(
            $orientation,
            PDF_UNIT,
            $pageFormat,
            true,
            'UTF-8',
            false,
            true
        );

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAuthor('dmkclub');
        $pdf->setFontSubsetting(true);
        $pdf->SetFont('helvetica', '', 11, '', true);

        return $pdf;
    }

    public function renderPage(\TCPDF $pdf, TwigTemplate $twigTemplate, array $context = []): void
    {
        $template = $this->twig->createTemplate($twigTemplate->getTemplate());
        $html = $template->render($context);

        $pdf->AddPage();
        $pdf->writeHTML($html);
    }

    public function finalize(\TCPDF $pdf, string $filename): void
    {
        $pdf->lastPage();
        $pdf->Output($filename, 'F');
    }

    public function render(TwigTemplate $twigTemplate, string $filename, array $context = []): void
    {
        $pdf = $this->createPdf($twigTemplate);
        $this->renderPage($pdf, $twigTemplate, $context);
        $this->finalize($pdf, $filename);
    }
}
