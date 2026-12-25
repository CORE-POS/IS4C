<?php

/**
  Helpers for the Nano tender. Nothing here holds a key: the lane only
  shows a payment request and watches the store's own account, which
  can be done with read-only node calls.

  Amounts are strings of raw units (1 XNO = 10^30 raw) so no big
  number extension is needed.
*/
class NanoLib
{
    const RAW_DECIMALS = 30;
    // the amount shown is rounded to 6 decimals; the 18 raw digits below
    // that are free, the last 6 carry a tag that tells payments apart
    const SHOWN_DECIMALS = 6;

    public static function isAddress($address)
    {
        return preg_match('/^(nano|xrb)_[13][13456789abcdefghijkmnopqrstuwxyz]{59}$/', $address) === 1;
    }

    /**
      Raw amount for a register total.
      @param $total register total in the price currency
      @param $price price of 1 XNO in that currency
      @param $tag 0-999999, makes this request's amount unique
      @return raw amount as a string, or false
    */
    public static function rawAmount($total, $price, $tag)
    {
        if (!is_numeric($total) || !is_numeric($price) || $total <= 0 || $price <= 0) {
            return false;
        }
        $micro = (int)ceil(round($total / $price * 1000000, 4));
        if ($micro < 1) {
            return false;
        }
        $tag = ((int)$tag) % 1000000;

        return $micro . str_repeat('0', self::RAW_DECIMALS - self::SHOWN_DECIMALS - 6) . sprintf('%06d', $tag);
    }

    /**
      Raw amount as XNO text, e.g. "1.25"
    */
    public static function displayAmount($raw)
    {
        $raw = str_pad(ltrim($raw, '0'), self::RAW_DECIMALS + 1, '0', STR_PAD_LEFT);
        $whole = substr($raw, 0, -self::RAW_DECIMALS);
        $frac = rtrim(substr(substr($raw, -self::RAW_DECIMALS), 0, self::SHOWN_DECIMALS), '0');

        return $frac === '' ? $whole : $whole . '.' . $frac;
    }

    public static function paymentUri($address, $raw)
    {
        return 'nano:' . $address . '?amount=' . $raw;
    }

    /**
      Look for a block of exactly $raw sent to the store's account.
      @param $receivable decoded answer to {"action":"receivable","source":"true"}
      @param $history decoded answer to {"action":"account_history"}
      @return block hash or false
    */
    public static function findPayment($raw, $receivable, $history)
    {
        if (is_array($receivable) && isset($receivable['blocks']) && is_array($receivable['blocks'])) {
            foreach ($receivable['blocks'] as $hash => $info) {
                $amount = is_array($info) ? (isset($info['amount']) ? $info['amount'] : null) : $info;
                if ((string)$amount === (string)$raw) {
                    return $hash;
                }
            }
        }
        if (is_array($history) && isset($history['history']) && is_array($history['history'])) {
            foreach ($history['history'] as $block) {
                if (isset($block['type'], $block['amount'], $block['hash'])
                    && $block['type'] === 'receive' && (string)$block['amount'] === (string)$raw) {
                    return $block['hash'];
                }
            }
        }

        return false;
    }
}

