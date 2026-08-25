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

class FancyHybrid extends \COREPOS\Fannie\API\item\FannieSignage 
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

    public function drawPDF($sbarcodes=false, $sprices=false)
    {

        $signs2print = array(
            "regular" => array(),
            "narrow" => array(),
            "short" => array()
        );
        $storeID = \COREPOS\Fannie\API\lib\Store::getIdByIp();
        $dbc = \FannieDB::getReadOnly(\FannieConfig::config('OP_DB'));
        $signProP = $dbc->prepare("SELECT * FROM SignProperties WHERE upc = ? AND storeID = ?");
        $data = $this->loadItems();

        foreach ($data as $k => $row) {
            $upc = $row['upc'];

            $signProR = $dbc->execute($signProP, array($upc, $storeID));
            $signProW = $dbc->fetchRow($signProR);
            $data[$k]['narrow'] = $signProW['narrow'];
            $data[$k]['storeID'] = $signProW['storeID'];
            $data[$k]['fancyType'] = $signProW['fancyType'];
        }

        /* 
            This chunk just for dev 
            view all $data easily

        foreach ($data as $k => $row) {
            $upc = $row['upc'];

            echo "<div>$k $row</div>";
            foreach ($row as $l => $sow) {
                echo "<div>&nbsp;&nbsp;[$l] => $sow</div>";
            }
        }
        */

        foreach ($data as $k => $row) {
            if ($row['narrow'] == 1) {
                $signs2print['narrow'][] = $row;
            } else if ($row['fancyType'] == 1) {
                $signs2print['short'][] = $row;
            } else {
                $signs2print['regular'][] = $row;
            }
        }

        $noauto2 = __DIR__.'/noauto2';
        $contents = scandir($noauto2);
        foreach ($contents as $file) {
            if ($file != "." && $file != "..") 
                unlink(__DIR__."/noauto2/$file");
        }

        foreach ($signs2print as $type => $array) {
            if ($type == "regular") {
                if (count($array) > 0) {
                    $obj = new FancyShelfTags_Short($array, 'provided', 0);
                    $obj->drawPDF(true, true, __DIR__.'/noauto2');
                }
            }
            if ($type == "narrow") {
                if (count($array) > 0) {
                    $obj = new FancyShelfTags_NarrowShort($array, 'provided', 0);
                    $obj->drawPDF(true, true, __DIR__.'/noauto2');
                }
            }
        }

        echo "<a href=\"../../item/images/MultipleFileDl.php\">Your print job is here</a>";

    }


}

}
