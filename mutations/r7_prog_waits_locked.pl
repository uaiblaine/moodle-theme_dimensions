# A step that is not locked also says what it waits on.
s/\$waits = \$state === states::LOCKED && !\$connected;/\$waits = !\$connected;/;
