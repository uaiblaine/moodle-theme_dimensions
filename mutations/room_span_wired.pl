# The item takes the room's span: without it every room stays a point whatever its window.
s/'timeduration' => \$roomspan > 0 \? \$roomspan : /'timeduration' => /;
