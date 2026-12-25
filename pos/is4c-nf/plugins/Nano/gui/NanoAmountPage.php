<?php

include_once(dirname(__FILE__).'/../../../lib/AutoLoader.php');

class NanoAmountPage extends StripeAmountPage 
{
    protected $pay_page = 'NanoPaymentPage.php';
}

AutoLoader::dispatch();

