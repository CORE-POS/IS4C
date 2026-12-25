<?php

include_once(dirname(__FILE__) . '/../../pos/is4c-nf/plugins/Nano/NanoLib.php');

/**
 * @backupGlobals disabled
 */
class NanoPluginTest extends PHPUnit_Framework_TestCase
{
    private $addr = 'nano_3t6k35gi95xu6tergt6p69ck76ogmitsa8mnijtpxm9fkcm736xtoncuohr3';

    public function testAddress()
    {
        $this->assertEquals(true, NanoLib::isAddress($this->addr));
        $this->assertEquals(true, NanoLib::isAddress('xrb_' . substr($this->addr, 5)));
        $this->assertEquals(false, NanoLib::isAddress(substr($this->addr, 0, -1)));
        $this->assertEquals(false, NanoLib::isAddress(str_replace('3t6', '2t6', $this->addr)));
        $this->assertEquals(false, NanoLib::isAddress('1BoatSLRHtKNngkdXEeobR76b53LETtpyT'));
    }

    public function testRawAmount()
    {
        // $10.00 at $2.00 = 5 XNO, tag in the last six digits
        $this->assertEquals('5' . str_repeat('0', 24) . '000000', NanoLib::rawAmount(10, 2, 0));
        $this->assertEquals('5' . str_repeat('0', 24) . '001234', NanoLib::rawAmount(10, 2, 1234));
        $this->assertEquals(31, strlen(NanoLib::rawAmount(10, 2, 1234)));
        // never short: $1.00 at $3.00 rounds up to 0.333334 XNO
        $this->assertEquals('333334' . str_repeat('0', 18) . '000007', NanoLib::rawAmount(1, 3, 7));
        $this->assertEquals('5', NanoLib::displayAmount(NanoLib::rawAmount(10, 2, 1234)));
        $this->assertEquals('0.333334', NanoLib::displayAmount(NanoLib::rawAmount(1, 3, 7)));
        $this->assertEquals(false, NanoLib::rawAmount(-1, 2, 0));
        $this->assertEquals(false, NanoLib::rawAmount(1, 0, 0));
    }

    public function testUri()
    {
        $raw = NanoLib::rawAmount(10, 2, 0);
        $this->assertEquals('nano:' . $this->addr . '?amount=' . $raw, NanoLib::paymentUri($this->addr, $raw));
    }

    public function testFindPayment()
    {
        $raw = NanoLib::rawAmount(10, 2, 42);
        $other = NanoLib::rawAmount(10, 2, 43);
        $receivable = array('blocks' => array('AA' => array('amount' => $other, 'source' => $this->addr),
            'BB' => array('amount' => $raw, 'source' => $this->addr)));
        $this->assertEquals('BB', NanoLib::findPayment($raw, $receivable, false));
        // already pocketed by the store wallet
        $history = array('history' => array(
            array('type' => 'send', 'amount' => $raw, 'hash' => 'CC'),
            array('type' => 'receive', 'amount' => $raw, 'hash' => 'DD'),
        ));
        $this->assertEquals('DD', NanoLib::findPayment($raw, array('blocks' => ''), $history));
        $this->assertEquals(false, NanoLib::findPayment($raw, array('blocks' => array('AA' => $other)), array('history' => '')));
        $this->assertEquals(false, NanoLib::findPayment($raw, false, false));
    }
}

