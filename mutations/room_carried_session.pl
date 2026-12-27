# Only a session is carried: a room open for days stays a point on the day it opens.
s/if \(self::span\(\(int\) \$row->timestart, \(int\) \$row->closing\) > 0\)/if (true)/;
