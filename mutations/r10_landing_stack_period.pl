# A chooser holding a subscription's period sits side by side while its names are short.
s/\|\| array_filter\(\$choices, fn\(array \$choice\): bool => !empty\(\$choice\['price'\]\['hasperiod'\]\)\)/|| false/;
