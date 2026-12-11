# Each order puts the free courses where the other one does.
s/\$band = \$low \? 0 : 1;/\$band = \$low ? 1 : 0;/;
