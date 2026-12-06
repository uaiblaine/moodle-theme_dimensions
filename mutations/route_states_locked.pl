# A locked card is no route state: it never asks the batch, so a route in never moves it off the program.
s/public const ROUTE_STATES = \[\n        self::STATE_LOCKED,\n/public const ROUTE_STATES = [\n/;
