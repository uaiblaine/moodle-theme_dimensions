# A smart menu item in the user menu links to any scheme a course's name gives it.
s/isset\(\$item->itemdata\) && !addressscheme::linkable\(\$url->out\(false\)\)/false/;
