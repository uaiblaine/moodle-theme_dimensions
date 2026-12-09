# Go on to the next meeting after a server_not_available_exception instead of stopping the read.
s/(catch \(server_not_available_exception \$e\) \{\s*)break;/${1}continue;/;
