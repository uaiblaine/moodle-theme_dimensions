# A name one character over the limit still sits side by side.
s/\) > self::CHOICE_SHORT_LABEL;/) > self::CHOICE_SHORT_LABEL + 1;/;
