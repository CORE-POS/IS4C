<?php

/****Credit for the majority of what is below for barcode generation
 has to go to Olivier for posting the script on the FPDF.org scripts
 webpage.****/
if (!class_exists('FpdfWithBarcode', false)) {

class FpdfWithBarcode extends FPDF
{
   function EAN13($x,$y,$barcode,$h=16,$w=.35)
   {
      $numDigits = strlen(ltrim($barcode, '0')) <= 11 ? 12 : 13;
      $this->Barcode($x,$y,$barcode,$h,$w,$numDigits);
   }

   function UPC_A($x,$y,$barcode,$h=16,$w=.35)
   {
      $numDigits = strlen(ltrim($barcode, '0')) <= 11 ? 12 : 13;
      $this->Barcode($x,$y,$barcode,$h,$w,$numDigits);
    }

    function GetCheckDigit($barcode)
    {
      //Compute the check digit
      $sum=0;
      for($i=1;$i<=11;$i+=2)
        $sum+=3*(isset($barcode[$i])?$barcode[$i]:0);
      for($i=0;$i<=10;$i+=2)
        $sum+=(isset($barcode[$i])?$barcode[$i]:0);
      $rem=$sum%10;
      if($rem>0)
        $rem=10-$rem;
      return $rem;
    }

   function TestCheckDigit($barcode)
   {
      //Test validity of check digit
      $sum=0;
      for($i=1;$i<=11;$i+=2)
        $sum+=3*$barcode[$i];
      for($i=0;$i<=10;$i+=2)
        $sum+=$barcode[$i];
      return ($sum+$barcode[12])%10==0;
   }

   function Barcode($x,$y,$barcode,$h,$w,$len)
   {
      //Padding
      $barcode=str_pad($barcode,$len-1,'0',STR_PAD_LEFT);
      if($len==12)
        $barcode='0'.$barcode;
      //Add or control the check digit
      if (strlen($barcode)==12) {
        $barcode.=$this->GetCheckDigit($barcode);
      } elseif (!$this->TestCheckDigit($barcode)) {
        $barcode = substr($barcode, 0, strlen($barcode)-1);
        $barcode .= $this->GetCheckDigit($barcode);
      }
      //Convert digits to bars
      $codes = BarcodeLib::$CODES;
      $parities = BarcodeLib::$PARITIES;
      $code='101';
      $pty=$parities[$barcode[0]];
      for($i=1;$i<=6;$i++)
        $code.=$codes[$pty[$i-1]][$barcode[$i]];
      $code.='01010';
      for($i=7;$i<=12;$i++)
        $code.=$codes['C'][$barcode[$i]];
      $code.='101';
      //Draw bars
      for($i=0;$i<strlen($code);$i++)
      {
        if($code[$i]=='1')
            $this->Rect($x+$i*$w,$y,$w,$h,'F');
      }
      //Print text under barcode
      $this->barcodeText($x, $y, $h, $barcode, $len);
    }

    function barcodeText($x, $y, $h, $barcode, $len)
    {
      $this->SetFont('Arial','',9);
      $this->Text($x,$y+$h+11/$this->k,substr($barcode,-$len));
    }

    function normalize($text)
    {
        $subs = array("@" => "%40", "`" => "%60", "¢" => "%A2", "£" => "%A3", "¥" => "%A5", "|" => "%A6", "«" => "%AB", "¬" => "%AC", "¯" => "%AD", "º" => "%B0", "±" => "%B1", "ª" => "%B2", "µ" => "%B5", "»" => "%BB", "¼" => "%BC", "½" => "%BD", "¿" => "%BF", "À" => "%C0", "Á" => "%C1", "Â" => "%C2", "Ã" => "%C3", "Ä" => "%C4", "Å" => "%C5", "Æ" => "%C6", "Ç" => "%C7", "È" => "%C8", "É" => "%C9", "Ê" => "%CA", "Ë" => "%CB", "Ì" => "%CC", "Í" => "%CD", "Î" => "%CE", "Ï" => "%CF", "Ð" => "%D0", "Ñ" => "%D1", "Ò" => "%D2", "Ó" => "%D3", "Ô" => "%D4", "Õ" => "%D5", "Ö" => "%D6", "Ø" => "%D8", "Ù" => "%D9", "Ú" => "%DA", "Û" => "%DB", "Ü" => "%DC", "Ý" => "%DD", "Þ" => "%DE", "ß" => "%DF", "à" => "%E0", "á" => "%E1", "â" => "%E2", "ã" => "%E3", "ä" => "%E4", "å" => "%E5", "æ" => "%E6", "ç" => "%E7", "è" => "%E8", "é" => "%E9", "ê" => "%EA", "ë" => "%EB", "ì" => "%EC", "í" => "%ED", "î" => "%EE", "ï" => "%EF", "ð" => "%F0", "ñ" => "%F1", "ò" => "%F2", "ó" => "%F3", "ô" => "%F4", "õ" => "%F5", "ö" => "%F6", "÷" => "%F7", "ø" => "%F8", "ù" => "%F9", "ú" => "%FA", "û" => "%FB", "ü" => "%FC", "ý" => "%FD", "þ" => "%FE", "ÿ" => "%FF");

        foreach($subs as $chr => $sub) {
            $newText = str_replace($chr, $sub, $text);
        }

        return urldecode($newText);
    }
    
        /* Start Barcode39 Methods*/
        function Code39($x, $y, $code, $ext = true, $cks = false, $w = 0.4, $h = 20, $wide = true)
        {

            //Display code
            $this->SetFont('Arial', '', 10);
            $this->Text($x, $y+$h+4, $code);

            if($ext) {
                //Extended encoding
                $code = $this->encode_code39_ext($code);
            }
            else {
                //Convert to upper case
                $code = strtoupper($code);
                //Check validity
                if(!preg_match('|^[0-9A-Z. $/+%-]*$|', $code))
                    $this->Error('Invalid barcode value: '.$code);
            }

            //Compute checksum
            if ($cks)
                $code .= $this->checksum_code39($code);

            //Add start and stop characters
            $code = '*'.$code.'*';

            //Conversion tables
            $narrow_encoding = array (
                '0' => '101001101101', '1' => '110100101011', '2' => '101100101011',
                '3' => '110110010101', '4' => '101001101011', '5' => '110100110101',
                '6' => '101100110101', '7' => '101001011011', '8' => '110100101101',
                '9' => '101100101101', 'A' => '110101001011', 'B' => '101101001011',
                'C' => '110110100101', 'D' => '101011001011', 'E' => '110101100101',
                'F' => '101101100101', 'G' => '101010011011', 'H' => '110101001101',
                'I' => '101101001101', 'J' => '101011001101', 'K' => '110101010011',
                'L' => '101101010011', 'M' => '110110101001', 'N' => '101011010011',
                'O' => '110101101001', 'P' => '101101101001', 'Q' => '101010110011',
                'R' => '110101011001', 'S' => '101101011001', 'T' => '101011011001',
                'U' => '110010101011', 'V' => '100110101011', 'W' => '110011010101',
                'X' => '100101101011', 'Y' => '110010110101', 'Z' => '100110110101',
                '-' => '100101011011', '.' => '110010101101', ' ' => '100110101101',
                '*' => '100101101101', '$' => '100100100101', '/' => '100100101001',
                '+' => '100101001001', '%' => '101001001001' );

            $wide_encoding = array (
                '0' => '101000111011101', '1' => '111010001010111', '2' => '101110001010111',
                '3' => '111011100010101', '4' => '101000111010111', '5' => '111010001110101',
                '6' => '101110001110101', '7' => '101000101110111', '8' => '111010001011101',
                '9' => '101110001011101', 'A' => '111010100010111', 'B' => '101110100010111',
                'C' => '111011101000101', 'D' => '101011100010111', 'E' => '111010111000101',
                'F' => '101110111000101', 'G' => '101010001110111', 'H' => '111010100011101',
                'I' => '101110100011101', 'J' => '101011100011101', 'K' => '111010101000111',
                'L' => '101110101000111', 'M' => '111011101010001', 'N' => '101011101000111',
                'O' => '111010111010001', 'P' => '101110111010001', 'Q' => '101010111000111',
                'R' => '111010101110001', 'S' => '101110101110001', 'T' => '101011101110001',
                'U' => '111000101010111', 'V' => '100011101010111', 'W' => '111000111010101',
                'X' => '100010111010111', 'Y' => '111000101110101', 'Z' => '100011101110101',
                '-' => '100010101110111', '.' => '111000101011101', ' ' => '100011101011101',
                '*' => '100010111011101', '$' => '100010001000101', '/' => '100010001010001',
                '+' => '100010100010001', '%' => '101000100010001');

            $encoding = $wide ? $wide_encoding : $narrow_encoding;

            //Inter-character spacing
            $gap = ($w > 0.29) ? '00' : '0';

            //Convert to bars
            $encode = '';
            for ($i = 0; $i< strlen($code); $i++)
                $encode .= $encoding[$code[$i]].$gap;

            //Draw bars
            $this->draw_code39($encode, $x, $y, $w, $h);
        }

        function checksum_code39($code) {

            //Compute the modulo 43 checksum

            $chars = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9',
                                    'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K',
                                    'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V',
                                    'W', 'X', 'Y', 'Z', '-', '.', ' ', '$', '/', '+', '%');
            $sum = 0;
            for ($i=0 ; $i<strlen($code); $i++) {
                $a = array_keys($chars, $code[$i]);
                $sum += $a[0];
            }
            $r = $sum % 43;
            return $chars[$r];
        }

        function encode_code39_ext($code) {

            //Encode characters in extended mode

            $encode = array(
                chr(0) => '%U', chr(1) => '$A', chr(2) => '$B', chr(3) => '$C',
                chr(4) => '$D', chr(5) => '$E', chr(6) => '$F', chr(7) => '$G',
                chr(8) => '$H', chr(9) => '$I', chr(10) => '$J', chr(11) => '£K',
                chr(12) => '$L', chr(13) => '$M', chr(14) => '$N', chr(15) => '$O',
                chr(16) => '$P', chr(17) => '$Q', chr(18) => '$R', chr(19) => '$S',
                chr(20) => '$T', chr(21) => '$U', chr(22) => '$V', chr(23) => '$W',
                chr(24) => '$X', chr(25) => '$Y', chr(26) => '$Z', chr(27) => '%A',
                chr(28) => '%B', chr(29) => '%C', chr(30) => '%D', chr(31) => '%E',
                chr(32) => ' ', chr(33) => '/A', chr(34) => '/B', chr(35) => '/C',
                chr(36) => '/D', chr(37) => '/E', chr(38) => '/F', chr(39) => '/G',
                chr(40) => '/H', chr(41) => '/I', chr(42) => '/J', chr(43) => '/K',
                chr(44) => '/L', chr(45) => '-', chr(46) => '.', chr(47) => '/O',
                chr(48) => '0', chr(49) => '1', chr(50) => '2', chr(51) => '3',
                chr(52) => '4', chr(53) => '5', chr(54) => '6', chr(55) => '7',
                chr(56) => '8', chr(57) => '9', chr(58) => '/Z', chr(59) => '%F',
                chr(60) => '%G', chr(61) => '%H', chr(62) => '%I', chr(63) => '%J',
                chr(64) => '%V', chr(65) => 'A', chr(66) => 'B', chr(67) => 'C',
                chr(68) => 'D', chr(69) => 'E', chr(70) => 'F', chr(71) => 'G',
                chr(72) => 'H', chr(73) => 'I', chr(74) => 'J', chr(75) => 'K',
                chr(76) => 'L', chr(77) => 'M', chr(78) => 'N', chr(79) => 'O',
                chr(80) => 'P', chr(81) => 'Q', chr(82) => 'R', chr(83) => 'S',
                chr(84) => 'T', chr(85) => 'U', chr(86) => 'V', chr(87) => 'W',
                chr(88) => 'X', chr(89) => 'Y', chr(90) => 'Z', chr(91) => '%K',
                chr(92) => '%L', chr(93) => '%M', chr(94) => '%N', chr(95) => '%O',
                chr(96) => '%W', chr(97) => '+A', chr(98) => '+B', chr(99) => '+C',
                chr(100) => '+D', chr(101) => '+E', chr(102) => '+F', chr(103) => '+G',
                chr(104) => '+H', chr(105) => '+I', chr(106) => '+J', chr(107) => '+K',
                chr(108) => '+L', chr(109) => '+M', chr(110) => '+N', chr(111) => '+O',
                chr(112) => '+P', chr(113) => '+Q', chr(114) => '+R', chr(115) => '+S',
                chr(116) => '+T', chr(117) => '+U', chr(118) => '+V', chr(119) => '+W',
                chr(120) => '+X', chr(121) => '+Y', chr(122) => '+Z', chr(123) => '%P',
                chr(124) => '%Q', chr(125) => '%R', chr(126) => '%S', chr(127) => '%T');

            $code_ext = '';
            for ($i = 0 ; $i<strlen($code); $i++) {
                if (ord($code[$i]) > 127)
                    $this->Error('Invalid character: '.$code[$i]);
                $code_ext .= $encode[$code[$i]];
            }
            return $code_ext;
        }

        function draw_code39($code, $x, $y, $w, $h) {

            //Draw bars

            for($i=0; $i<strlen($code); $i++) {
                if($code[$i] == '1')
                    $this->Rect($x+$i*$w, $y, $w, $h, 'F');
            }
        }

}

}

