# A card counts no item it does not draw: "2 of 2" for a program the page says withholds one.
s/'hidden' => count\(\$structures\[\$programid\]->leaves\) - count\(\$leaves\),/'hidden' => 0,/;
