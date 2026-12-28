# With no method left the card still says that registration is open.
s/\$this->state === self::STATE_OPEN \? self::STATE_CLOSED : \$this->state/\$this->state/;
