<?php
/*******************************************************************************

    This file is part of IT CORE.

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

use COREPOS\pos\plugins\Plugin;

class Nano extends Plugin 
{
    public $plugin_settings = array(
    'NanoAddress' => array('default'=>'','label'=>'Nano Address',
            'description'=>'Store account that receives payments (nano_...)'),
    'NanoTender' => array('default'=>'XN','label'=>'Tender Code',
            'description'=>'Two-letter tender code for Nano payments.'),
    'NanoNodeUrl' => array('default'=>'https://rainstorm.city/api','label'=>'Node RPC URL',
            'description'=>'Nano node RPC used to see incoming payments (read-only calls)'),
    'NanoPriceCurrency' => array('default'=>'usd','label'=>'Price Currency',
            'description'=>'Currency the register totals are in, for the CoinGecko price lookup'),
    );

    public $plugin_description = 'Plugin for accepting Nano (XNO) payments sent directly to the store\'s own account';
}

