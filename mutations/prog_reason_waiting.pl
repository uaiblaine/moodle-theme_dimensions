# A start passed with nothing before it is waiting for the release.
s/return\ \[\$waits\ \?\ \'after\'\ \:\ \'waiting\'\,\ 0\]\;/return ['after', 0];/;
