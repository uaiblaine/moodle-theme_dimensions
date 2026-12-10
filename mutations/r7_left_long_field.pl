# A program field too long for a chip is not left to muprog's details list.
s/\$fieldsleft \|\| \(bool\)/false || (bool)/;
