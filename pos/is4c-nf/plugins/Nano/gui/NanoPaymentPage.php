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

use COREPOS\pos\lib\gui\InputCorePage;
use COREPOS\pos\lib\MiscLib;
use COREPOS\pos\lib\TransRecord;
include_once(dirname(__FILE__).'/../../../lib/AutoLoader.php');

/**
  Shows a nano: payment request for the amount due and watches the
  store's account for a block of exactly that amount. The lane never
  holds a key; payments go straight to the configured address.
*/
class NanoPaymentPage extends InputCorePage 
{
    private $amount;
    private $raw;

    private function post($url, $body)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HEADER, false);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-type: application/json'));
        }
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($response === false || $status != 200) {
            return false;
        }

        return json_decode($response, true);
    }

    private function price()
    {
        $cur = strtolower(CoreLocal::get('NanoPriceCurrency'));
        $cur = $cur ? $cur : 'usd';
        $json = $this->post('https://api.coingecko.com/api/v3/simple/price?ids=nano&vs_currencies=' . urlencode($cur), null);
        if (!is_array($json) || !isset($json['nano'][$cur])) {
            return false;
        }

        return $json['nano'][$cur];
    }

    private function checkPayment($raw)
    {
        $node = CoreLocal::get('NanoNodeUrl');
        $account = CoreLocal::get('NanoAddress');
        $receivable = $this->post($node, array('action'=>'receivable', 'account'=>$account,
            'count'=>'50', 'threshold'=>$raw, 'source'=>'true'));
        $history = $this->post($node, array('action'=>'account_history', 'account'=>$account, 'count'=>'50'));

        return NanoLib::findPayment($raw, $receivable, $history);
    }

    function preprocess()
    {
        // payment status, polled by the page
        if (isset($_REQUEST['check'])) {
            $found = NanoLib::isAddress(CoreLocal::get('NanoAddress')) ? $this->checkPayment($_REQUEST['check']) : false;
            echo json_encode(array('paid' => $found !== false, 'block' => $found));
            return false;
        }

        // payment seen: add tender and return to main screen
        if (isset($_REQUEST['finish'])) {
            TransRecord::addtender('NANO', CoreLocal::get('NanoTender'), -1*$_REQUEST['finish']);
            $this->change_page(MiscLib::baseURL()."gui-modules/pos2.php?reginput=TO&repeat=1");
            return false;
        }

        if (isset($_REQUEST['reginput'])) {
            $input = strtoupper(trim($_REQUEST['reginput']));
            // CL always exits
            if ($input == "CL") {
                $this->change_page(MiscLib::baseURL()."gui-modules/pos2.php");
                return false;
            }
        } 

        if (isset($_REQUEST['amount'])) {
            $error = false;
            $price = $this->price();
            if (!NanoLib::isAddress(CoreLocal::get('NanoAddress'))) {
                $error = 'Nano address is not configured';
            } elseif ($_REQUEST['amount'] <= 0) {
                $error = 'Nano refunds must be sent from the store wallet';
            } elseif ($price === false) {
                $error = 'Could not get the Nano price';
            } else {
                $tag = (CoreLocal::get('laneno') * 1000 + CoreLocal::get('trans_no')) % 1000000;
                $this->raw = NanoLib::rawAmount($_REQUEST['amount'], $price, $tag);
                $this->amount = $_REQUEST['amount'];
                $error = $this->raw === false ? 'Invalid amount' : false;
            }
            if ($error) {
                CoreLocal::set('boxMsg', $error);
                $this->change_page(MiscLib::baseURL() . 'gui-modules/boxMsg2.php');
                return false;
            }
        }

        return true;
    }

    function head_content()
    {
        ?>
<script type="text/javascript">
function monitorPaymentStatus(raw, amount)
{
    $.ajax({
        url: 'NanoPaymentPage.php',
        data: { check: raw },
        type: 'GET',
        dataType: 'json'
    }).done(function(resp) {
        if (resp.paid) {
            location = 'NanoPaymentPage.php?finish=' + amount;
        } else {
            setTimeout(function(){ monitorPaymentStatus(raw, amount); }, 2000);
        }
    }).fail(function() {
        setTimeout(function(){ monitorPaymentStatus(raw, amount); }, 2000);
    });
}
</script>
        <?php
    }

    function body_content()
    {
        $uri = NanoLib::paymentUri(CoreLocal::get('NanoAddress'), $this->raw);
        ?>
        <div class="baseHeight">
        <span class="larger">Scan to pay <?php echo NanoLib::displayAmount($this->raw); ?> XNO</span><br />
        <img src="../../StripeDotCom/gui/StripeQrCode.php?data=<?php echo base64_encode($uri); ?>" 
            alt="Scan to make payment" />
        <br />
        <span class="smaller">[clear] to cancel</span>
        </div>
        <?php
        $this->add_onload_command(sprintf("setTimeout(function(){ monitorPaymentStatus('%s', %.2f); }, 2000);\n",
            $this->raw, $this->amount));
    }
}

AutoLoader::dispatch();

