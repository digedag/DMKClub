<?php
namespace DMKClub\Bundle\BasicsBundle\PDF;

use Monolog\Logger;
use Gaufrette\File;
use Oro\Bundle\ImportExportBundle\File\FileManager;
use Oro\Bundle\GaufretteBundle\FileManager as GaufretteFileManager;

use DMKClub\Bundle\BasicsBundle\Entity\TwigTemplate;

/**
 * Class PDF-Manager
 *
 * @package DMKClub\Bundle\DMKClubBasicsBundle\PDF
 */
class Manager
{
    /**
     *
     * @var array
     */
    protected $generators = [];

    /** @var FileManager */
    protected $fileManager;

    /** @var GaufretteFileManager */
    private $gaufretteFileManager;

    /** @var Logger */
    protected $logger;

    /** @var HtmlPdfRenderer */
    protected $htmlPdfRenderer;

    public function __construct(
        HtmlPdfRenderer $htmlPdfRenderer,
        FileManager $fm,
        GaufretteFileManager $gaufretteFileManager,
        Logger $logger
    ) {
        $this->htmlPdfRenderer = $htmlPdfRenderer;
        $this->fileManager = $fm;
        $this->gaufretteFileManager = $gaufretteFileManager;
        $this->logger = $logger;
    }

    /**
     *
     * @param PdfAwareInterface $entity
     * @throws PdfException
     * @return File
     */
    public function buildPdf(PdfAwareInterface $entity): File
    {
        $twigTemplate = $entity->getTemplate();
        if (! $twigTemplate) {
            throw new PdfException('No template instance found');
        }

        $outputFormat = 'pdf';
        $fileName = $this->fileManager->generateFileName($entity->getFilenamePrefix(), $outputFormat);
        $localFile = $this->fileManager->generateTmpFilePath($fileName);
        try {
            $this->createPdf($twigTemplate, $localFile, [
                'entity' => $entity
            ]);
            $this->fileManager->writeFileToStorage($localFile, $fileName, true);
        } catch (\Exception $e) {
            $this->logger->error('Error generating pdf file', [
                'e' => $e,
                'local file' => $localFile
            ]);
            throw new PdfException('Error generating pdf file', 0, $e);
        }
        finally {
            if (file_exists($localFile)) {
                unlink($localFile);
            }
        }
        return $this->gaufretteFileManager->getFile($fileName);
    }

    public function buildPdfCombined($nextEntity): File
    {
        $twigTemplate = null;
        $pdfGenerator = null;

        $nextEntity(function (PdfAwareInterface $entity) use ($twigTemplate, &$pdfGenerator) {
            if ($twigTemplate === null) {
                $twigTemplate = $entity->getTemplate();
                if (! $twigTemplate) {
                    throw new PdfException('No template instance found');
                }
                if ($pdfGenerator === null) {
                    // Call generator
                    $pdfGenerator = $this->getGeneratorByName($twigTemplate->getGenerator());
                    $pdfGenerator->combinedInit($twigTemplate);
                }
                $pdfGenerator->combinedExecute($twigTemplate, [
                    'entity' => $entity
                ]);
            }
        });
        $outputFormat = 'pdf';
        $fileName = $this->fileManager->generateFileName('pdfFile', $outputFormat);
        $localFile = $this->fileManager->generateTmpFilePath($fileName);
        $pdfGenerator->combinedFinalize($localFile);
        $this->fileManager->writeFileToStorage($localFile, $fileName);

        if (file_exists($localFile)) {
            unlink($localFile);
        }

        return $this->gaufretteFileManager->getFile($fileName);
    }

    /**
     *
     * @param TwigTemplate $twigTemplate
     * @return string filename
     */
    protected function createPdf(TwigTemplate $twigTemplate, $filename, array $context = array())
    {
        if ($generatorName = $twigTemplate->getGenerator()) {
            // Call generator
            $generator = $this->getGeneratorByName($generatorName);
            $generator->execute($twigTemplate, $filename, $context);
        } else {
            $this->generateByTemplate($twigTemplate, $filename, $context);
        }

        return $filename;
    }

    /**
     *
     * @param TwigTemplate $twigTemplate
     * @param string $filename
     * @param array $context
     * @return string filename
     */
    public function generateByTemplate(TwigTemplate $twigTemplate, $filename, array $context = array())
    {
        $this->htmlPdfRenderer->render($twigTemplate, $filename, $context);
    }

    /**
     *
     * @param GeneratorInterface $generator
     */
    public function addGenerator(GeneratorInterface $generator)
    {
        $this->generators[$generator->getName()] = $generator;
    }

    /**
     *
     * @return GeneratorInterface[]
     */
    public function getGenerators()
    {
        return $this->generators;
    }

    /**
     *
     * @param string $name
     * @return GeneratorInterface
     */
    public function getGeneratorByName($name)
    {
        if ($this->hasGenerator($name)) {
            return $this->generators[$name];
        } else {
            throw new \RuntimeException(sprintf('Generator >%s< is unknown', $name));
        }
    }

    /**
     *
     * @param string $name
     * @return bool
     */
    public function hasGenerator($name)
    {
        return isset($this->generators[$name]);
    }

    /**
     * Auswahlliste für Form
     *
     * Liefert die Form von Symfony ChoiceType: Label => technischer Name.
     * Nur so wird der gespeicherte Generatorname (z. B. "membercard")
     * als ausgewählter Eintrag erkannt.
     *
     * @return array
     */
    public function getVisibleGeneratorChoices()
    {
        $choices = [];
        foreach ($this->getGenerators() as $generator) {
            $choices[$generator->getLabel()] = $generator->getName();
        }
        return $choices;
    }
}
