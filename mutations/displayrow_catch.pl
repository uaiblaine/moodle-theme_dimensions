# Catch one kind of exception only: any other a listener throws takes the page down.
s/catch \(\\Throwable \$e\)/catch (\\coding_exception \$e)/;
