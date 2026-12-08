# Every miss of the lookup reads as the one refusal: without it a missing module answers core's own message.
s/(catch \(\\moodle_exception \$e\) \{\n(?:\s*\/\/[^\n]*\n)*\s*)throw new refusal\(\);/$1throw \$e;/;
