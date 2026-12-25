<?php

use COREPOS\pos\parser\Parser;

class NanoParser extends Parser
{
    public function check($str)
    {
        return $str == 'NANO' ? true : false;
    }

    public function parse($str)
    {
        $info = new Nano();
        $ret = $this->default_json();
        $ret['main_frame'] = $info->pluginUrl() . '/gui/NanoAmountPage.php';

        return $ret;
    }
}

