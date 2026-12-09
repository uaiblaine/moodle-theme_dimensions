# The programs are offered only while the switch is on.
s/self::enabled\(\) && self::available\(\)/self::available()/;
