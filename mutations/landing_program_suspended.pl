# A locked course also prints the suspension note.
s/'issuspended' => \$relationship === access::RELATIONSHIP_SUSPENDED && !\$programlocked,/'issuspended' => \$relationship === access::RELATIONSHIP_SUSPENDED,/;
