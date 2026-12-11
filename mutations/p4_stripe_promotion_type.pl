# The checkout's setting read for an invoice too.
s/\$promotion = \$type === self::TYPE_INVOICE \? 'invoicepromotioncodes' : 'allowpromotioncodes';/\$promotion = 'allowpromotioncodes';/;
