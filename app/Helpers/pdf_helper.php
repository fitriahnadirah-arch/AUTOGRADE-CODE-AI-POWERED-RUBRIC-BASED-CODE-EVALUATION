<?php

use Smalot\PdfParser\Parser;

if (!function_exists('extractTextFromPdf')) {
    function extractTextFromPdf($filePath)
    {
        if (!file_exists($filePath)) {
            return '';
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        } catch (Exception $e) {
            return '';
        }
    }
}
