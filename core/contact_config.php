
<?php

/*
AI Declaration:

AI contribution: 20%
Independent contribution: 80%

AI provided limited assistance with reviewing and correcting the
contact configuration code.

I independently provided the contact details and requirements,
reviewed the configuration and checked that the contact information
was correct.
*/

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
