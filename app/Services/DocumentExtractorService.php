<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class DocumentExtractorService
{
    public function extract(string $path, string $extension): string
    {
        return match (strtolower($extension)) {
            'docx' => $this->extractOfficeText($path, ['word/document.xml']),
            'pptx' => $this->extractPresentationText($path),
            'pdf' => $this->extractPdfText($path),
            default => throw new RuntimeException('Upload a PDF, DOCX, or PPTX document.'),
        };
    }

    private function extractOfficeText(string $path, array $members): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Document extraction requires the PHP ZipArchive extension.');
        }

        $archive = new ZipArchive();
        if ($archive->open($path) !== true) {
            throw new RuntimeException('The uploaded document could not be opened.');
        }

        try {
            $parts = [];
            foreach ($members as $member) {
                $xml = $archive->getFromName($member);
                if ($xml !== false) {
                    $parts[] = $this->xmlText($xml);
                }
            }
        } finally {
            $archive->close();
        }

        return $this->requireExtractedText(implode("\n", $parts));
    }

    private function extractPresentationText(string $path): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Document extraction requires the PHP ZipArchive extension.');
        }

        $archive = new ZipArchive();
        if ($archive->open($path) !== true) {
            throw new RuntimeException('The uploaded presentation could not be opened.');
        }

        try {
            $slides = [];
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $name = $archive->getNameIndex($index);
                if (preg_match('#^ppt/slides/slide\d+\.xml$#', $name)) {
                    $slides[] = $name;
                }
            }
            natsort($slides);

            $parts = [];
            foreach ($slides as $slide) {
                $xml = $archive->getFromName($slide);
                if ($xml !== false) {
                    $parts[] = $this->xmlText($xml);
                }
            }
        } finally {
            $archive->close();
        }

        return $this->requireExtractedText(implode("\n", $parts));
    }

    private function extractPdfText(string $path): string
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            throw new RuntimeException('PDF text extraction is unavailable because smalot/pdfparser is not installed. Upload a DOCX/PPTX or install smalot/pdfparser to enable PDF imports.');
        }

        $parser = new \Smalot\PdfParser\Parser();

        try {
            $text = $parser->parseFile($path)->getText();
        } catch (\Exception $exception) {
            throw new RuntimeException('The PDF could not be read. Upload an unencrypted, readable PDF.', 0, $exception);
        }

        return $this->requireExtractedText($text);
    }

    private function xmlText(string $xml): string
    {
        $document = new DOMDocument();
        if (!$document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('The uploaded document contains invalid XML and could not be read.');
        }

        $xpath = new DOMXPath($document);
        $paragraphs = $xpath->query('//*[local-name()="p"]');
        $text = [];
        foreach ($paragraphs as $paragraph) {
            $nodes = $xpath->query('.//*[local-name()="t"]', $paragraph);
            $words = [];
            foreach ($nodes as $node) {
                $value = trim($node->textContent);
                if ($value !== '') {
                    $words[] = $value;
                }
            }
            if ($words) {
                $text[] = implode(' ', $words);
            }
        }

        if (!$text) {
            $nodes = $xpath->query('//*[local-name()="t"]');
            foreach ($nodes as $node) {
                $value = trim($node->textContent);
                if ($value !== '') {
                    $text[] = $value;
                }
            }
        }

        return implode("\n", $text);
    }

    private function requireExtractedText(string $text): string
    {
        $text = trim(preg_replace('/[ \t]+/', ' ', $text));
        if ($text === '') {
            throw new RuntimeException('No readable text was found in the uploaded document.');
        }

        return $text;
    }
    
}
