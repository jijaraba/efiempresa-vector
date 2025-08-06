<?php

namespace App\Services;

use Spatie\PdfToText\Pdf;

class PdfService
{
    public function extractTextFromPdf(string $filePath): array
    {
        $pages = [];

        try {
            // Extract text from PDF
            $text = (new Pdf)
                ->setPdf($filePath)
                ->text();

            // Split by pages (this is a simple approach, might need adjustment)
            $pageTexts = $this->splitIntoPages($text);

            foreach ($pageTexts as $pageNumber => $pageText) {
                $pages[] = [
                    'page_number' => $pageNumber + 1,
                    'content' => trim($pageText),
                ];
            }
        } catch (\Exception $e) {
            // If PDF processing fails, create a single page with error message
            $pages[] = [
                'page_number' => 1,
                'content' => 'Error processing PDF: '.$e->getMessage(),
            ];
        }

        return $pages;
    }

    private function splitIntoPages(string $text): array
    {
        // Simple page splitting - split by multiple newlines
        $pages = preg_split('/\n\s*\n/', $text);

        // Filter out empty pages
        $pages = array_filter($pages, function ($page) {
            return ! empty(trim($page));
        });

        // If no pages found, create a single page
        if (empty($pages)) {
            return [$text];
        }

        return array_values($pages);
    }
}
