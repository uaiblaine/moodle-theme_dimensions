# The program term reads the resolution again: a held event keeps the program note, button and bar.
s/\$programlocked = \$relationship === access::RELATIONSHIP_SUSPENDED && \$this->resolution->unlocksat !== null;/\$programlocked = \$this->resolution->unlocksat !== null;/;
