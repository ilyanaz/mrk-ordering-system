<?php
/**
 * Simple TCPDF Wrapper for MRK Engineering Order System
 * This is a basic implementation for PDF generation
 */

// Check if TCPDF is available, if not, provide a fallback
if (!class_exists('TCPDF')) {
    // Simple fallback PDF generation using basic HTML to PDF conversion
    class TCPDF {
        private $orientation = 'L';
        private $unit = 'mm';
        private $format = 'A4';
        private $unicode = true;
        private $encoding = 'UTF-8';
        private $diskcache = false;
        private $pdfa = false;
        private $creator = '';
        private $author = '';
        private $title = '';
        private $subject = '';
        private $headerData = array('', 0, '', '');
        private $headerFont = array('helvetica', '', 12);
        private $footerFont = array('helvetica', '', 8);
        private $defaultMonospacedFont = 'courier';
        private $margins = array(15, 15, 15);
        private $headerMargin = 5;
        private $footerMargin = 10;
        private $autoPageBreak = true;
        private $autoPageBreakMargin = 25;
        private $imageScale = 1.25;
        private $font = 'helvetica';
        private $fontSize = 10;
        private $html = '';
        
        public function __construct($orientation = 'P', $unit = 'mm', $format = 'A4', $unicode = true, $encoding = 'UTF-8', $diskcache = false, $pdfa = false) {
            $this->orientation = $orientation;
            $this->unit = $unit;
            $this->format = $format;
            $this->unicode = $unicode;
            $this->encoding = $encoding;
            $this->diskcache = $diskcache;
            $this->pdfa = $pdfa;
        }
        
        public function SetCreator($creator) {
            $this->creator = $creator;
        }
        
        public function SetAuthor($author) {
            $this->author = $author;
        }
        
        public function SetTitle($title) {
            $this->title = $title;
        }
        
        public function SetSubject($subject) {
            $this->subject = $subject;
        }
        
        public function SetHeaderData($logo, $logoWidth, $title, $subtitle) {
            $this->headerData = array($logo, $logoWidth, $title, $subtitle);
        }
        
        public function setHeaderFont($font) {
            $this->headerFont = $font;
        }
        
        public function setFooterFont($font) {
            $this->footerFont = $font;
        }
        
        public function SetDefaultMonospacedFont($font) {
            $this->defaultMonospacedFont = $font;
        }
        
        public function SetMargins($left, $top, $right = -1) {
            $this->margins = array($left, $top, $right);
        }
        
        public function SetHeaderMargin($margin) {
            $this->headerMargin = $margin;
        }
        
        public function SetFooterMargin($margin) {
            $this->footerMargin = $margin;
        }
        
        public function SetAutoPageBreak($auto, $margin = 0) {
            $this->autoPageBreak = $auto;
            if ($margin > 0) {
                $this->autoPageBreakMargin = $margin;
            }
        }
        
        public function setImageScale($scale) {
            $this->imageScale = $scale;
        }
        
        public function SetFont($family, $style = '', $size = 0) {
            $this->font = $family;
            if ($size > 0) {
                $this->fontSize = $size;
            }
        }
        
        public function AddPage() {
            // Start new page
        }
        
        public function writeHTML($html, $ln = true, $fill = false, $reseth = false, $cell = false, $align = '') {
            $this->html .= $html;
        }
        
        public function Output($name = '', $dest = 'I', $utf8 = false) {
            // For now, we'll output as HTML that can be printed to PDF
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . $this->title . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .header { text-align: center; margin-bottom: 20px; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>' . $this->title . '</h1>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    ' . $this->html . '
    
    <div class="footer">
        <p>MRK Engineering - ' . $this->title . '</p>
    </div>
    
    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()">Print Report</button>
        <button onclick="window.close()">Close</button>
    </div>
</body>
</html>';
        }
    }
}
?> 