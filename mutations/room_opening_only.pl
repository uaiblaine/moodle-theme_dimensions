# Only the room's opening takes its window: without the event type BigBlueButton's completion event becomes a bar too.
s/return self::is_room\(\$modname\) && self::MODULES\[\$modname\]\[3\] === \$eventtype;/return self::is_room(\$modname);/;
