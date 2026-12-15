<?php
/*******************************************************************************

    Copyright 2014 Whole Foods Co-op, Duluth, MN

    This file is part of CORE-POS.

    IT CORE is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    IT CORE is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    in the file license.txt along with IT CORE; if not, write to the Free Software
    Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

*********************************************************************************/

namespace COREPOS\Fannie\API\item\signage {
use COREPOS\Fannie\API\lib\Store;

class FancyShelfTags_NarrowShort extends \COREPOS\Fannie\API\item\FannieSignage 
{
    protected $BIG_FONT = 18;
    protected $MED_FONT = 14;
    protected $SMALL_FONT = 10;

    protected $font = 'Arial';
    protected $alt_font = 'Arial';

    protected $width = 52; // tag width in mm
    protected $height = 31; // tag height in mm
    protected $left = 5.5; // left margin
    protected $top = 15; // top margin

    public function drawPDF($sbarcodes=false, $sprices=false, $savefile=false)
    {
        $dbc = \FannieDB::getReadOnly(\FannieConfig::config('OP_DB'));
        $pdf = new \FPDF('L','mm','Letter');
        $pdf->AddPage();
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetTextColor(0, 0, 0);

        $pdf->AddFont('Gill', '', 'GillSansMTPro-Medium.php');
        $pdf->AddFont('Gill', 'B', 'GillSansMTPro-Heavy.php');
        $pdf->SetFont('Gill','B', 16);

        $data = $this->loadItems();
        $showBarcode = \FormLib::get('showBarcode');
        $showPrice = \FormLib::get('showPrice');

        //if ($sbarcodes == true) {
        //    $showBarcode = 1;
        //}
        // As of 2026.03.30, always show barcodes.
        $showBarcode = 1;
        if ($sprices == true) {
            $showPrice = 1;
        }

        $width = 68 * 0.75;
        $height = 34 - 5;
        $left = 12;  
        $top = 5;
        $guide = 0.3;

        $x = $left+$guide; $y = $top+$guide;

        $pdf->SetTopMargin($top); 
        $pdf->SetLeftMargin($left);
        $pdf->SetRightMargin($left);
        $pdf->SetAutoPageBreak(False);

        $mirrorData = $this->arrayMirrorRowsNewDeliRegular_24UP($data, 4);

        $i = 0;
        $page = 0;
        foreach($data as $k => $row){
            $upc = $row['upc'];
            if ($i % 30 == 0 && $i != 0) {

                $start = 30 * $page;
                $tagData = array_slice($mirrorData, $start, 30);
                $this->prepNewDeliRegularMirrorTags($start, $tagData, $pdf, $width, $height, $left, $top, $guide, $dbc);

                $pdf->AddPage('L');
                $x = $left;
                $y = $top;
                $i = 0;
                $page += 1;
            }
            if ($i == 0) {
                $pdf = $this->generateNewDeliRegular_24UPTag($x, $y, $guide, $width, $height, $pdf, $row, $dbc, $showPrice, $showBarcode, $offset=false);
            } else if ($i % 5 == 0 && $i != 0) {
                $x = $left+$guide;
                $y += $height+$guide;
            } else {
                $x += $width+$guide;
            }
            $pdf = $this->generateNewDeliRegular_24UPTag($x, $y, $guide, $width, $height, $pdf, $row, $dbc, $showPrice, $showBarcode, $offset=false);
            $i++;
        }

        $start = 30 * $page;
        $tagData = array_slice($mirrorData, $start, 30);
        $end = count($mirrorData);
        $this->prepNewDeliRegularMirrorTags($start, $tagData, $pdf, $width, $height, $left, $top, $guide, $dbc);

        //$pdf->Output('FancyTags_Narrow-'.uniqid().'.pdf', 'I');

        if ($savefile == false) {
            $pdf->Output('FancyTags_Narrow-'.uniqid().'.pdf', 'I');
        } else {
            $pdf->Output($savefile.'/FancyTags_Narrow-'.uniqid().'.pdf', 'F');
        }

    }

    private function prepNewDeliRegularMirrorTags($start, $data, $pdf, $width, $height, $left, $top, $guide, $dbc)
    {
        $i = 0;
        $x = $left+$guide; $y = $top+$guide;
        if (count($data) % 5 != 0) {
            for ($j=count($data) % 4; $j<4; $j++) {
                $q = count($data) % 4;
                array_splice($data, -$q, 0, array(''));
            }
        }
        $pdf->AddPage('L');
        foreach($data as $k => $row){
            if ($i % 30 == 0 && $i != 0) {
                return false;
            }
            if ($i == 0) {
                $pdf = $this->generateNewDeliRegularMirrorTag($x, $y, $guide, $width, $height, $pdf, $row, $dbc);
            } else if ($i % 5 == 0 && $i != 0) {
                $x = $left+$guide;
                $y += $height+$guide;
            } else {
                $x += $width+$guide;
            }
            $pdf = $this->generateNewDeliRegularMirrorTag($x, $y, $guide, $width, $height, $pdf, $row, $dbc);
            $i++;
        }
    }

    private function generateNewDeliRegularMirrorTag($x, $y, $guide, $width, $height, $pdf, $row, $dbc)
    {
        $upc = isset($row['upc']) ? $row['upc'] : '';
        $sku = isset($row['sku']) ? $row['sku'] : '';
        if (strlen($sku) < 1)
            $sku = '(no sku in POS)';
        $desc = isset($row['description']) ? $row['description'] : '';
        $brand = isset($row['brand']) ? $row['brand'] : '';
        $price = isset($row['normal_price']) ? $row['normal_price'] : '';
        $vendor = isset($row['vendor']) ? $row['vendor'] : '';
        $size = isset($row['size']) ? $row['size'] : '';
        $storeID = \FormLib::get('store');
        $date = new \DateTime();
        $today = $date->format('Y-m-d');

        $parA = array($storeID, $upc);
        $parP = $dbc->prepare("SELECT ROUND(auto_par,1) AS auto_par FROM products WHERE store_id = ? AND upc = ?");
        $parR = $dbc->execute($parP, $parA);
        $parW = $dbc->fetchRow($parR);
        $par = isset($parW['auto_par']) ? $parW['auto_par']*7 : 'n/a';
        if ($par == 0)
            $par = 'n/a';


        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Gill','', 9);

        // prep tag canvas
        $pdf->SetXY($x,$y);
        $pdf->Cell($width, $height, '', 0, 1, 'C', true); 


        /*
            Add Brand & Description Text
        $pdf->SetXY($x,$y+3);
        $pdf->Cell($width, 5, $brand, 0, 1, 'C', true); 

        $pdf->SetXY($x,$y+9);
        $pdf->Cell($width, 5, $desc, 0, 1, 'C', true); 
        */

        /*
            Add UPC Text
        */
        $pdf->SetXY($x+3,$y+5);
        $pdf->Cell(15, 8, $upc, 0, 1, 'L', true); 

        /*
            Add Date Text 
        */
        $pdf->SetXY($x+35,$y+7);
        $pdf->Cell(10, 4, $today, 0, 1, 'R', true); 

        /*
            Add PAR Text 
        */
        if ($storeID != 0) {
            $pdf->SetXY($x+35,$y+11);
            $pdf->Cell(10, 4, 'PAR '.$par, 0, 1, 'R', true); 
        }

        /*
            Add Vendor SKU 
        */
        $pdf->SetXY($x+3,$y+18);
        $pdf->Cell($width, 5, "SKU ".$sku, 0, 1, 'L', true); 

        /*
            Add Vendor Text
        */
        $pdf->SetXY($x+3,$y+22);
        $pdf->Cell($width, 5, $vendor, 0, 1, 'L', true); 

        /*
            Add Size Text
        */
        if ($size > 0) {
            $pdf->SetXY($x+29,$y+22);
            $pdf->Cell('15', 5, $size, 0, 1, 'R', true); 
        }

        $pdf->SetFillColor(255, 255, 255);

        return $pdf;

    }

    private function generateNewDeliRegular_24UPTag($x, $y, $guide, $width, $height, $pdf, $row, $dbc, $showPrice, $showBarcode, $offset=false)
    {
        $upc = $row['upc'];
        $desc = $row['description'];
        $brand = $row['brand'];
        $price = $row['normal_price'];
        $idByIP = Store::getIdByIp();
        $storeID = \FormLib::get('store');
        if ($storeID == 0) {
            $storeID = $idByIP;
        }
        $vendor = isset($row['vendor']) ? $row['vendor'] : '';

        $updateUpcs = \FormLib::get('update_upc');
        $manualDescs = \FormLib::get('update_desc');
        $manualBrand = \FormLib::get('update_brand');

        $mtLength = $store == 1 ? 3 : 7;
        $mtP = $dbc->prepare('SELECT p.auto_par
            FROM MovementTags AS m 
                INNER JOIN products AS p ON m.upc=p.upc AND m.storeID=p.store_id
            WHERE m.upc=? AND m.storeID=?');
        $row['movementTag'] = $dbc->getValue($mtP, array($upc, $storeID));

        $updateMT = $dbc->prepare('
            UPDATE MovementTags
            SET lastPar=?,
                modified=' . $dbc->now() . '
            WHERE upc=?
                AND storeID=?');

        $args = array($row['upc']);
        $prep = $dbc->prepare("
            SELECT pu.description, p.scale, p.numflag
            FROM productUser AS pu
                INNER JOIN products AS p ON pu.upc=p.upc
            WHERE pu.upc = ?");
        $res = $dbc->execute($prep, $args);
        $row = $dbc->fetchRow($res);
        $desc = $row['description'];
        $numflag = $row['numflag'];

        $scaleP = $dbc->prepare("SELECT * FROM scaleItems WHERE plu = ?"); 
        $scaleR = $dbc->execute($scaleP, $args);
        $scaleW = $dbc->fetchRow($scaleR);
        $randoWeight = (is_array($scaleW) && $scaleW['weight'] == 0) ? true : false;
        $lb = ($randoWeight && substr($upc, 0, 3) == '002') ? '/lb' : '';

        $deptP = $dbc->prepare("SELECT * FROM products p INNER JOIN MasterSuperDepts m ON m.dept_ID=p.department WHERE p.upc = ?");
        $deptR = $dbc->execute($deptP, array($upc));
        $deptW = $dbc->fetchRow($deptR);
        $superDept = $deptW['super_name'];
        $dept = $deptW['department'];
        $parMultiplier = 0;
        if ($superDept == "DELI" && substr($upc, 0, 3) == "002") {
            $showPrice = 0;
        }
        if ($superDept == "DELI" && $dept <= 23 && substr($upc, 0, 3) == "002") {
            $showPrice = 0;
        }
        // do not print price on any scale items for Hillside
        if ($superDept == "MEAT" && $storeID == 1 && substr($upc, 0, 3) == '002') {
            $showPrice = 0;
        }
        // auto_par multiplier > Hillside Merch Depts = 3, all others = 7
        if ($superDept == "DELI") {
            $parMultiplier = 7;
        }
        if ($superDept == "MEAT" && $storeID == 2) {
            $parMultiplier = 7;
        }
        if ($superDept == "MEAT" && $storeID == 1) {
            $parMultiplier = 3;
        }

        $parA = array($storeID, $upc);
        $parP = $dbc->prepare("SELECT ROUND(auto_par,1) AS auto_par FROM products WHERE store_id = ? AND upc = ?");
        $parR = $dbc->execute($parP, $parA);
        $parW = $dbc->fetchRow($parR);
        $par = isset($parW['auto_par']) ? $parW['auto_par'] * $parMultiplier : '';
        if ($par == 0)
            $par = '';

        $MdescKey = array_search($upc, $updateUpcs);
        $Mdesc = $manualDescs[$MdescKey];
        $Mbrand = $manualBrand[$MdescKey];
        if (strlen($Mdesc) > 0) {
            $desc = $Mdesc;
        }
        if (strlen($Mbrand) > 0) {
            $brand = $Mbrand;
        }
        $brand = strtoupper($brand);

        // get local info
        $localP = $dbc->prepare("SELECT 'true' FROM products WHERE local > 0 AND upc = ?");
        $item['local'] = $dbc->getValue($localP, $upc);


        // prep tag canvas
        $pdf->SetXY($x,$y);
        $pdf->Cell($width, $height, '', 0, 1, 'C', true); 

        /* UPC / PLU Barcode */
        if ($showBarcode == 1 ) {
            $pdf->SetFillColor(0,0,0);
            $pdf = $this->drawBarcode($upc, $pdf, $x + 9, $y, array());
            $pdf->SetFillColor(255,255,255);

            // Cover up the bottom half of the Barcode
            $pdf->SetFillColor(255,255,255);
            $pdf->Rect($x + 9, $y + 4, 50, 35, 'F');
            // Cover just a little of the top of the barcode to separate from previous tag
            $pdf->Rect($x + 8, $y + 0, 50, 0.5, 'F');
        }

        // use line break to split str if exists; else wordwrap if 2 lines req.
        $lines = array();
        if (strstr($desc, "\r\n")) {
            $lines = explode ("\r\n", $desc);
        } elseif (strlen($desc) > 24) {
            $wrp = wordwrap($desc, strlen($desc)/1.75, "*", false);
            $lines = explode('*', $wrp);
        } else {
            $lines[0] = $desc;
        }


        /*
            Add Brand Text
        */
        $textWidth = \SignsLib::getStrWidthGillSans($brand);
        $tmpFontSize = 14;
        if ($textWidth > 13)
            $tmpFontSize = 13;
        if ($textWidth > 18)
            $tmpFontSize = 12;
        if ($textWidth > 24)
            $tmpFontSize = 11;
        if ($textWidth > 33)
            $tmpFontSize = 9;
        if ($textWidth > 46)
            $tmpFontSize = 8.5;

        $pdf->SetFont('Gill','B', $tmpFontSize);
        $pdf->SetXY($x,$y+5);
        $pdf->Cell($width, 8, $brand, 0, 1, 'C', true); 

        /*
            Add PAR Text (Front of tag)
        */
        $pdf->SetFont('Gill','', 12);
        $dbc->execute($updateMT, array(($row['movementTag']*$mtLength), $upc, $storeID));
        if ($storeID == 1 || $storeID == 2) {
            $pdf->SetXY($x+48,$y+2.2);
            $pdf->Cell(2, 4, $par, 0, 1, 'R', true); 
        }

        /* 
            Print Vegan
        */
        if ($numflag & (1<<2)) {
            $localX = 36;
            $localY = 18.5;
            $pdf->Image(__DIR__ . '/../../../admin/labels/noauto/veganST.jpg', $x+$localX, $y+$localY+1, 14, 8.5); $pdf->SetDrawColor(243, 115, 34);
            $pdf->SetDrawColor(0, 0, 0);
        }


        /* 
            Print Local Star & Text
        */
        if ($item['local']) {
            $localX = 2;
            $localY = 18.5;
            $pdf->Image(__DIR__ . '/../../../admin/labels/noauto/localST.jpg', $x+$localX, $y+$localY+1, 14, 8.5);
            $pdf->SetDrawColor(243, 115, 34);
            //$pdf->Rect($x+$localX, $y+$localY, 15, 9.4, 'D');
            $pdf->SetDrawColor(0, 0, 0);
        }


        /*
            Add Description Text
        */
        $descWidth = \SignsLib::getStrWidthGillSans($lines[0]);
        $descFontSize = 14;
        if (isset($lines[1]) && \SignsLib::getStrWidthGillSans($lines[1]) > $descWidth) {
            $descWidth = \SignsLib::getStrWidthGillSans($lines[1]);
        }
        if ($descWidth > 38) {
            $descFontSize = 13.5;
        }
        if ($descWidth > 44) {
            $descFontSize = 12;
        }
        if ($descWidth > 50) {
            $descFontSize = 11;
        }
        $pdf->SetFont('Gill','', $descFontSize);

        if (count($lines) > 1) {
            $pdf->SetXY($x,$y+11);
            $pdf->Cell($width, 5, $lines[0], 0, 1, 'C', true); 
            $pdf->SetXY($x, $y+16);
            $pdf->Cell($width, 5, $lines[1], 0, 1, 'C', true); 
        } else {
            $pdf->SetXY($x,$y+13);
            $pdf->Cell($width, 5, $lines[0], 0, 1, 'C', true); 
        }

        /*
            Add Price Text
        */
        $pdf->SetFont('Gill','B', 19);  //Set the font 
        $pdf->SetXY($x+20.5,$y+23);
        if ($showPrice == 1 ) 
            $pdf->Cell(10, 5, $price, 0, 1, 'C', true); 


        /*
            Add Dollar Sign using Write() becaus Cell() 
            will cover Local & Vegan bugs with white background 
        */
        if ($showPrice == 1) {
            $pdf->SetFont('Gill','B', 13);  //Set the font 
            $mod = 0;
            $mod += (4 - strlen($price)) * 1;
            if (strlen($price) == 4) {
                $pdf->SetXY($x+14.7+$mod,$y+22.4);
            } else if (strlen($price) == 5) {
                $pdf->SetXY($x+13.7+$mod,$y+22.4);
            } else if (strlen($price) == 6) {
                $pdf->SetXY($x+12.7+$mod,$y+22.4);
            }
            $pdf->Write(5, "$", ''); 
        }
        /*
            Add /lb String
        */
        if ($lb != '' && $showPrice == 1) {
            $pdf->SetFont('Gill','B', 10);  //Set the font 
            $pdf->SetXY($x+31+(($mod*-1)*2),$y+24.8);
            $pdf->Write(5, "/lb", ''); 
            $pdf->SetFont('Gill','B', 19);  //Set the font 
        }


        /*
            Add Vendor Letter (Front of tag)
        */
        if ($storeID == 1 || $storeID == 2) {
            $vendorLetter = ($vendor == "US FOODS") ? "US" : substr($vendor, 0, 1);
            if (in_array($vendorLetter, array('F', 'K', 'U', 'R', 'C', 'A', 'US', 'S'))) {
                $pdf->SetFont('Gill','', 10);

                $pdf->SetXY($x+47,$y+6);
                $pdf->Cell(2, 4, $vendorLetter, 0, 1, 'R', true); 
                $pdf->SetTextColor(0, 0, 0);
            }

        }

        /*
            Create Guide-Lines
        */ 
        $pdf->SetFillColor(155, 155, 155);
        // vertical 
        $pdf->SetXY($width+$x, $y);
        $pdf->Cell($guide, $height+$guide, '', 0, 1, 'C', true);

        $pdf->SetXY($x-$guide, $y-$guide); 
        $pdf->Cell($guide, $height+$guide, '', 0, 1, 'C', true);

        // horizontal
        $pdf->SetXY($x, $y-$guide); 
        $pdf->Cell($width+$guide, $guide, '', 0, 1, 'C', true);

        $pdf->SetXY($x, $y+$height); 
        $pdf->Cell($width+$guide, $guide, '', 0, 1, 'C', true);

        // inset left-hand border
        if ($x < 10) {
            $pdf->SetXY($x+1, $y);
            $pdf->Cell(1, $height+1, '', 0, 1, 'C', true);
        }
        // inset right-hand border
        if ($x > 175) {
            $pdf->SetXY($x+$width-2, $y);
            $pdf->Cell(1, $height, '', 0, 1, 'C', true);
        }

        $pdf->SetFillColor(255, 255, 255);

        return $pdf;
    }

    private function arrayMirrorRowsNewDeliRegular_24UP($array, $cols)
    {
        $newArray = array();
        $chunks = array_chunk($array, $cols);
        foreach ($chunks as $chunk) {
            $chunk = array_reverse($chunk);
            foreach ($chunk as $v) {
                $newArray[] = $v;
            }
        }

        return $newArray;
    }

}

}


