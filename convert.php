<?php
require 'vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;

$uploadDir = "D:\\website\\pdf-convert\\upload\\";
$outputDir = "D:\\website\\pdf-convert\\output\\";

// Create folders if missing
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
if (!is_dir($outputDir)) mkdir($outputDir, 0777, true);

// Paths
$librePath = '"C:\\Program Files\\LibreOffice\\program\\soffice.exe"';
$tesseractPath = '"C:\\Program Files\\Tesseract-OCR\\tesseract.exe"';
$tessdataPrefix = 'C:\\Program Files\\Tesseract-OCR\\tessdata\\';
$pdftoppmPath = '"C:\\Program Files\\Poppler\\bin\\pdftoppm.exe"';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== 0) {
        die("No PDF uploaded or upload error.");
    }

    $pdfFile = $uploadDir . basename($_FILES['pdf']['name']);
    $pdfName = pathinfo($_FILES['pdf']['name'], PATHINFO_FILENAME);
    move_uploaded_file($_FILES['pdf']['tmp_name'], $pdfFile);

    $docxFile = $outputDir . $pdfName . ".docx";

    // 1️⃣ Try LibreOffice conversion (text PDFs)
    $command = $librePath . " --headless --convert-to docx --outdir " . escapeshellarg($outputDir) . " " . escapeshellarg($pdfFile) . " 2>&1";
    exec($command, $output, $return_var);

    if ($return_var !== 0 || !file_exists($docxFile)) {
        // 2️⃣ Fallback for scanned PDFs using Poppler + Tesseract
        putenv("TESSDATA_PREFIX=$tessdataPrefix");

        // Convert PDF pages to PNG
        $imagePattern = $outputDir . $pdfName . "_page";
        $popplerCommand = $pdftoppmPath . " " . escapeshellarg($pdfFile) . " " . escapeshellarg($imagePattern) . " -png 2>&1";
        exec($popplerCommand, $popplerOutput, $popplerReturn);

        if ($popplerReturn === 0) {
            $allText = '';
            $page = 1;

            while (file_exists($outputDir . $pdfName . "_page-" . $page . ".png")) {
                $imgFile = $outputDir . $pdfName . "_page-" . $page . ".png";
                $txtFile = $outputDir . $pdfName . "_page-" . $page;
                $ocrCommand = $tesseractPath . " " . escapeshellarg($imgFile) . " " . escapeshellarg($txtFile) . " -l khm 2>&1";
                exec($ocrCommand, $ocrOutput, $ocrReturn);

                if ($ocrReturn === 0 && file_exists($txtFile . ".txt")) {
                    $allText .= file_get_contents($txtFile . ".txt") . "\n\n";
                }
                $page++;
            }

            if (!empty($allText)) {
                $phpWord = new PhpWord();
                $section = $phpWord->addSection();
                $section->addText($allText, ['name' => 'Khmer OS', 'size' => 12]);
                $phpWord->save($docxFile, 'Word2007');
            } else {
                $phpWord = new PhpWord();
                $section = $phpWord->addSection();
                $section->addText("Failed to extract text from scanned PDF. Ensure Tesseract OCR with Khmer is installed.", ['name' => 'Khmer OS', 'size' => 12]);
                $phpWord->save($docxFile, 'Word2007');
            }
        } else {
            die("Failed to convert PDF pages to images. Ensure Poppler is installed.");
        }
    }

    // 3️⃣ Auto-download Word file
    if (file_exists($docxFile)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . basename($docxFile) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($docxFile));
        readfile($docxFile);
        exit;
    }
}
