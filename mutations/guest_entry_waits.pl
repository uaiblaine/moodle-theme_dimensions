# Submit the guest entry's form on load where the site does not log visitors in as the guest unasked.
s/\$auto = !empty\(\$CFG->autologinguests\);/\$auto = true;/;
