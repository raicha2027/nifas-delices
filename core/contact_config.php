
<?php

// Nifa's Délices official Niger WhatsApp contact.
define('BUSINESS_WHATSAPP_NUMBER', '22789516751');

define('BUSINESS_WHATSAPP_DISPLAY', '+227 89 51 67 51');

function get_business_whatsapp_link($message = '')
{
    $number = BUSINESS_WHATSAPP_NUMBER;
    $url = 'https://wa.me/' . $number;

    if ($message !== '') {
        $url .= '?text=' . urlencode($message);
    }

    return $url;
}
