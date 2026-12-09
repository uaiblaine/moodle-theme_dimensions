# The first paint hands the client no zoom.
s/            self::mine_from_request\(\),\n            \$view === self::VIEW_GUIDE \? self::guide_zoom_from_request\(\) : self::zoom_from_request\(\),/            self::mine_from_request(),\n            '',/;
