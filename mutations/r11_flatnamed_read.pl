# Never record that the request named the flat organisation (R11-M1).
s/\$this->flatnamed = \(string\) \(\$options\['group'\] \?\? ''\) === self::GROUP_NONE;/\$this->flatnamed = false;/;
